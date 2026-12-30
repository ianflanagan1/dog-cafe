#!/bin/sh
# Runs a command with a Postgres server of its own, where each new database has the app's empty tables:
#
#     sh tests/with-postgres.sh <command> [<argument>...]
#
# The server's files are in a temporary directory, deleted with it when the command ends. It listens
# only on a socket there and on no port, so nothing else can reach it by mistake, and the tests find
# it by TEST_POSTGRES_DIRECTORY alone, so they can't reach the dev stack's database.
set -eu

# A socket's whole path has to fit in about 100 bytes, which macOS's own TMPDIR leaves little of
directory=$(mktemp -d /tmp/dog-cafe-postgres.XXXXXX)
cleanup() {
  pg_ctl --pgdata="$directory/data" --mode=immediate --silent stop >/dev/null 2>&1 || true
  rm -rf "$directory"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

# The locale is for the English messages php-database reads a broken constraint's name from
initdb --pgdata="$directory/data" --username=postgres --auth=trust --encoding=UTF8 --locale=C --no-sync >"$directory/log"

if ! pg_ctl --pgdata="$directory/data" --log="$directory/log" --wait --silent \
  --options="-c listen_addresses='' -c unix_socket_directories=$directory -c fsync=off" start; then
  echo "Postgres didn't start. Its log:" >&2
  cat "$directory/log" >&2
  exit 1
fi

# A new database starts as a copy of template1, so each that the tests create has the tables
psql --host="$directory" --username=postgres --dbname=template1 --no-psqlrc --quiet --set=ON_ERROR_STOP=1 \
  --file="$(dirname "$0")/../database/01-schema.sql"

TEST_POSTGRES_DIRECTORY=$directory
export TEST_POSTGRES_DIRECTORY
"$@"
