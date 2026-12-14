<?php
declare(strict_types=1);

namespace Node\Process;

const debugPort = 9229;
const channelRefImpl = null;
const channelUnrefImpl = null;
const disconnectImpl = null;

function exitCodeState(?int $next = null, bool $update = false): ?int
{
    static $exitCode = null;
    if ($update) {
        $exitCode = $next;
    }
    return $exitCode;
}

function exceptionCaptureState(?callable $next = null, bool $update = false): ?callable
{
    static $callback = null;
    if ($update) {
        $callback = $next;
    }
    return $callback;
}

function process(): \stdClass
{
    return new \stdClass();
}

function abortImpl(): \Closure
{
    return static function (): never {
        exit(1);
    };
}

function argv(): array
{
    if (isset($_SERVER['argv']) && \is_array($_SERVER['argv'])) {
        return \array_values($_SERVER['argv']);
    }
    return [];
}

function argv0(): string
{
    $args = argv();
    return isset($args[0]) ? (string) $args[0] : '';
}

function chdirImpl(string $dir): void
{
    if (!@\chdir($dir)) {
        throw new \RuntimeException("ENOENT: no such file or directory, chdir '{$dir}'");
    }
}

function config(): \stdClass
{
    return new \stdClass();
}

function connected(): bool
{
    return false;
}

function cpuUsage(): \stdClass
{
    if (\function_exists('getrusage')) {
        $ru = \getrusage();
        $user = (int) (($ru['ru_utime.tv_sec'] ?? 0) * 1_000_000 + ($ru['ru_utime.tv_usec'] ?? 0));
        $system = (int) (($ru['ru_stime.tv_sec'] ?? 0) * 1_000_000 + ($ru['ru_stime.tv_usec'] ?? 0));
        return (object) ['user' => $user, 'system' => $system];
    }
    return (object) ['user' => 0, 'system' => 0];
}

function cpuUsageDiffImpl(object $prev): \stdClass
{
    $cur = cpuUsage();
    return (object) [
        'user' => $cur->user - (int) ($prev->user ?? 0),
        'system' => $cur->system - (int) ($prev->system ?? 0),
    ];
}

function cwd(): string
{
    return \getcwd() ?: '';
}

function getEnv(): \stdClass
{
    $env = \getenv();
    return (object) (\is_array($env) ? $env : []);
}

function unsafeGetEnv(): \stdClass
{
    $env = \getenv();
    return (object) (\is_array($env) ? $env : []);
}

function setEnvImpl(string $key, string $val): void
{
    \putenv("{$key}={$val}");
}

function unsetEnvImpl(string $key): void
{
    \putenv($key);
}

function execArgv(): array
{
    return [];
}

function execPath(): string
{
    return \PHP_BINARY;
}

#[\PhpursExport('exit')]
function exitProcess(): never
{
    exit(exitCodeState() ?? 0);
}

function exitImpl(int $code): never
{
    exit($code);
}

function setExitCodeImpl(int $code): void
{
    exitCodeState($code, true);
}

function getExitCodeImpl(): ?int
{
    return exitCodeState();
}

function getGidImpl(): ?int
{
    return \function_exists('posix_getgid') ? \posix_getgid() : 0;
}

function getUidImpl(): ?int
{
    return \function_exists('posix_getuid') ? \posix_getuid() : 0;
}

function hasUncaughtExceptionCaptureCallback(): bool
{
    return exceptionCaptureState() !== null;
}

function killImpl(int $pid): void
{
    if (\function_exists('posix_kill')) {
        @\posix_kill($pid, 15);
    }
}

function killStrImpl(int $pid, string $sig): void
{
    if (\function_exists('posix_kill')) {
        $sigNum = \defined($sig) ? (int) \constant($sig) : 15;
        @\posix_kill($pid, $sigNum);
    }
}

function killIntImpl(int $pid, int $sig): void
{
    if (\function_exists('posix_kill')) {
        @\posix_kill($pid, $sig);
    }
}

function memoryUsage(): array
{
    $rss = \memory_get_usage(true);
    $heapUsed = \memory_get_usage(false);
    return [
        'rss' => $rss,
        'heapTotal' => $rss,
        'heapUsed' => $heapUsed,
        'external' => 0,
        'arrayBuffers' => 0,
    ];
}

function memoryUsageRss(): int
{
    return \memory_get_usage(true);
}

function nextTickImpl(callable $cb): void
{
    if (\class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($cb): void {
            $cb();
        });
    } else {
        $cb();
    }
}

function nextTickCbImpl(callable $cb, mixed $args): void
{
    if (\class_exists(\Revolt\EventLoop::class)) {
        \Revolt\EventLoop::queue(static function () use ($cb, $args): void {
            $cb($args);
        });
    } else {
        $cb($args);
    }
}

function pid(): int
{
    $p = \getmypid();
    return $p === false ? 0 : $p;
}

function platformStr(): string
{
    return \strtolower(\PHP_OS_FAMILY === 'Windows' ? 'win32' : \PHP_OS);
}

function ppid(): int
{
    return \function_exists('posix_getppid') ? \posix_getppid() : 0;
}

function resourceUsage(): array
{
    $ru = \function_exists('getrusage') ? \getrusage() : [];
    return [
        'userCPUTime' => (int) (($ru['ru_utime.tv_sec'] ?? 0) * 1_000_000 + ($ru['ru_utime.tv_usec'] ?? 0)),
        'systemCPUTime' => (int) (($ru['ru_stime.tv_sec'] ?? 0) * 1_000_000 + ($ru['ru_stime.tv_usec'] ?? 0)),
        'maxRSS' => (int) ($ru['ru_maxrss'] ?? 0),
        'sharedMemorySize' => (int) ($ru['ru_ixrss'] ?? 0),
        'unsharedDataSize' => (int) ($ru['ru_idrss'] ?? 0),
        'unsharedStackSize' => (int) ($ru['ru_isrss'] ?? 0),
        'minorPageFault' => (int) ($ru['ru_minflt'] ?? 0),
        'majorPageFault' => (int) ($ru['ru_majflt'] ?? 0),
        'swappedOut' => (int) ($ru['ru_nswap'] ?? 0),
        'fsRead' => (int) ($ru['ru_inblock'] ?? 0),
        'fsWrite' => (int) ($ru['ru_oublock'] ?? 0),
        'ipcSent' => (int) ($ru['ru_msgsnd'] ?? 0),
        'ipcReceived' => (int) ($ru['ru_msgrcv'] ?? 0),
        'signalsCount' => (int) ($ru['ru_nsignals'] ?? 0),
        'voluntaryContextSwitches' => (int) ($ru['ru_nvcsw'] ?? 0),
        'involuntaryContextSwitches' => (int) ($ru['ru_nivcsw'] ?? 0),
    ];
}

function sendImpl(object $msg, mixed $handle): bool
{
    return false;
}

function sendOptsImpl(object $msg, mixed $handle, object $opts): bool
{
    return false;
}

function sendCbImpl(object $msg, mixed $handle, callable $cb): bool
{
    return false;
}

function sendOptsCbImpl(object $msg, mixed $handle, object $opts, callable $cb): bool
{
    return false;
}

function setUncaughtExceptionCaptureCallbackImpl(callable $cb): void
{
    exceptionCaptureState($cb, true);
}

function clearUncaughtExceptionCaptureCallback(): void
{
    exceptionCaptureState(null, true);
}

function stdin(): mixed
{
    return \defined('STDIN') ? \STDIN : \fopen('php://stdin', 'r');
}

function stdout(): mixed
{
    if (\function_exists('\Amp\ByteStream\getStdout')) {
        return \Amp\ByteStream\getStdout();
    }
    return \defined('STDOUT') ? \STDOUT : \fopen('php://stdout', 'w');
}

function stderr(): mixed
{
    if (\function_exists('\Amp\ByteStream\getStderr')) {
        return \Amp\ByteStream\getStderr();
    }
    return \defined('STDERR') ? \STDERR : \fopen('php://stderr', 'w');
}

function stdinIsTTY(): bool
{
    return \defined('STDIN') && \function_exists('posix_isatty') ? \posix_isatty(\STDIN) : false;
}

function stdoutIsTTY(): bool
{
    return \defined('STDOUT') && \function_exists('posix_isatty') ? \posix_isatty(\STDOUT) : false;
}

function stderrIsTTY(): bool
{
    return \defined('STDERR') && \function_exists('posix_isatty') ? \posix_isatty(\STDERR) : false;
}

function getTitle(): string
{
    return \function_exists('cli_get_process_title') ? (\cli_get_process_title() ?: '') : '';
}

function setTitleImpl(string $title): void
{
    if (\function_exists('cli_set_process_title')) {
        @\cli_set_process_title($title);
    }
}

function uptime(): float
{
    $start = (float) ($_SERVER['REQUEST_TIME_FLOAT'] ?? $_SERVER['REQUEST_TIME'] ?? \time());
    return \max(0.0, \microtime(true) - $start);
}

function version(): string
{
    return \phpversion() ?: '';
}
