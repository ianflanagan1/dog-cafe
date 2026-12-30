#!/bin/sh
# Runs a command with a web server of its own, which stands for the sites that the app asks:
#
#     sh tests/with-web-server.sh <command> [<argument>...]
#
# The server listens only on this machine, on a port that the system picks, and answers as
# tests/server/answer.php says. The tests find it by TEST_WEB_SERVER_PORT, and each request it got as a
# line of the file TEST_WEB_SERVER_REQUESTS. It stops when the command ends.
set -eu

directory=$(mktemp -d /tmp/dog-cafe-web-server.XXXXXX)
server=
cleanup() {
  if [ -n "$server" ]; then
    kill "$server" 2>/dev/null || true
    wait "$server" 2>/dev/null || true
  fi
  rm -rf "$directory"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

: >"$directory/log"

TEST_WEB_SERVER_REQUESTS=$directory/requests
export TEST_WEB_SERVER_REQUESTS
: >"$TEST_WEB_SERVER_REQUESTS"

# -n: without the app's ini files, which are for the app
php -n -S 127.0.0.1:0 "$(dirname "$0")/server/answer.php" >>"$directory/log" 2>&1 &
server=$!

# It says which port it is on once it listens
port=
tries=0
while [ -z "$port" ]; do
  port=$(sed -n 's/.*(http:\/\/127\.0\.0\.1:\([0-9]*\)) started.*/\1/p' "$directory/log")
  tries=$((tries + 1))
  if [ "$tries" -ge 100 ] || ! kill -0 "$server" 2>/dev/null; then
    echo "The web server didn't start. Its log:" >&2
    cat "$directory/log" >&2
    exit 1
  fi
  [ -n "$port" ] || sleep 0.1
done

TEST_WEB_SERVER_PORT=$port
export TEST_WEB_SERVER_PORT
"$@"
