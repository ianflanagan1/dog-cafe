#!/bin/sh
# Runs a command with an empty Redis server of its own:
#
#     sh tests/with-redis.sh <command> [<argument>...]
#
# The server listens only on this machine, on a free port and with a password made for this run, and
# keeps nothing on disk. The tests find it by TEST_REDIS_PORT and TEST_REDIS_PASSWORD alone, so they
# can't reach the dev stack's servers. It stops when the command ends.
set -eu

directory=$(mktemp -d /tmp/dog-cafe-redis.XXXXXX)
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

# -n: without the app's ini files, which disable the socket functions
port=$(php -n -r '$socket = stream_socket_server("tcp://127.0.0.1:0"); echo explode(":", stream_socket_get_name($socket, false))[1];')
password=$(php -n -r 'echo bin2hex(random_bytes(16));')

redis-server --bind 127.0.0.1 --port "$port" --requirepass "$password" --dir "$directory" --save '' --appendonly no \
  >"$directory/log" 2>&1 &
server=$!

# Only this server knows the password, so another program on the port can't pass for it
tries=0
until [ "$(REDISCLI_AUTH=$password redis-cli -h 127.0.0.1 -p "$port" ping 2>/dev/null)" = PONG ]; do
  tries=$((tries + 1))
  if [ "$tries" -ge 100 ] || ! kill -0 "$server" 2>/dev/null; then
    echo "Redis didn't start. Its log:" >&2
    cat "$directory/log" >&2
    exit 1
  fi
  sleep 0.1
done

TEST_REDIS_PORT=$port
TEST_REDIS_PASSWORD=$password
export TEST_REDIS_PORT TEST_REDIS_PASSWORD
"$@"
