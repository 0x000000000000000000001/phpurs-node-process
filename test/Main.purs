module Test.Main where

import Prelude

import Data.Array as Array
import Data.Maybe (Maybe(..), isJust)
import Effect (Effect)
import Effect.Console (log)
import Foreign.Object as Object
import Node.Platform (Platform(..), fromString, toString)
import Node.Process (argv, cwd, execPath, getEnv, lookupEnv, pid, platform, setEnv, unsetEnv, version)
import Test.Assert (assert, assertEqual)

main :: Effect Unit
main = do
  log "Node.Platform: fromString, toString, Eq, Show"
  assertEqual { expected: Just Darwin, actual: fromString "darwin" }
  assertEqual { expected: Just Linux, actual: fromString "linux" }
  assertEqual { expected: Just Win32, actual: fromString "win32" }
  assertEqual { expected: Nothing, actual: fromString "unknown-os" }
  assertEqual { expected: "darwin", actual: toString Darwin }
  assertEqual { expected: "linux", actual: toString Linux }
  assert $ Darwin == Darwin
  assert $ Darwin /= Linux

  log "Node.Process: pid, cwd, argv, execPath, platform, version"
  assert $ show pid /= ""
  dir <- cwd
  assert $ dir /= ""
  args <- argv
  assert $ Array.length args >= 1
  exe <- execPath
  assert $ exe /= ""
  assert $ version /= ""
  assert $ isJust platform

  log "Node.Process: getEnv, setEnv, lookupEnv, unsetEnv"
  let key = "PHPURS_TEST_PROCESS_ENV_KEY"
  unsetEnv key
  v0 <- lookupEnv key
  assertEqual { expected: Nothing, actual: v0 }

  setEnv key "hello-phpurs"
  v1 <- lookupEnv key
  assertEqual { expected: Just "hello-phpurs", actual: v1 }

  env <- getEnv
  assertEqual { expected: Just "hello-phpurs", actual: Object.lookup key env }

  unsetEnv key
  v2 <- lookupEnv key
  assertEqual { expected: Nothing, actual: v2 }

  log "All Node.Process tests passed."
