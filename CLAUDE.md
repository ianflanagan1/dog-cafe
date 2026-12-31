# Dog Cafe

The PHP app runs in the dev stack's php container (`devbox run -- task up:detach`). The checks don't need it: they run on the host, with the PHP, tools, settings and tasks of php-preset-ianf-strict-2 (`~/projects/php/presets/php-preset-ianf-strict-2`). Change a check there, not here: `lint` refuses settings of the project's own.

## Checks

The git pre-commit hook, `.githooks/pre-commit`, which `task setup` turns on, runs `task pre-commit`. That task refuses to run while the working tree has unstaged changes or untracked files, so commit with `git add -A && git commit -m "…"`. No Claude Code hook checks this project.

Run each as `devbox run -- task <name>`:

| Task | Runs |
|---|---|
| `fix` | Every fixer, fixes applied: `composer install`, then Rector and PHP-CS-Fixer |
| `fix:check` | The same without fixing; fails if either would change a file |
| `lint` | `composer validate`, the pinned PHP, no comment that turns a check off, no tool settings of the project's own, and `coupled` |
| `analyze` | PHPStan and `composer audit` |
| `test:unit` | PHPUnit, every test not in the `integration` group |
| `test:all` (alias `test`) | PHPUnit, every test. Those in the `integration` group are in `app/tests/Integration`: the SQL, the cache, the sessions and the requests to other sites, with the Postgres, Redis and web servers that `app/tests/with-postgres.sh`, `with-redis.sh` and `with-web-server.sh` start for them and delete afterwards. They are not the dev stack's |
| `test:mutation` | Infection over `app/src`, at 100% MSI and 100% covered MSI, with the same servers |
| `pre-commit` | Refuses unless everything is staged, then `fix`, `lint`, `analyze`, `test:unit`, then `git add -A`; the hook and `task pool:land` run it |
| `check` | `fix:check`, `lint`, `analyze`, `test:all`, `test:mutation`; for CI |

Infection runs the tests in several processes at once, on the same servers: a test of the SQL gets its process's own database from `TestDatabase`, and one of the cache its own keys from `TestRedis`.

Parallel agent sessions each work in a pool worktree (see `~/projects/go/pool-worktrees/README.md`), so a path to anything outside the repository must not be relative. Acquiring a pool worktree installs its packages and nothing else: it has no stack, hostname or `app/.env`, and its checks, the integration tests included, run on the host without them. To test in the running app, land first.

@~/projects/go/pool-worktrees/AGENT.md
