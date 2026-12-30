# Dog Cafe

The PHP app runs in the dev stack's php container (`devbox run -- task up:detach`). The checks don't need it: they run on the host, with the PHP that `devbox.json` pins, the tools in `app/vendor` and the php.ini layers in `deploy/php/` (see `PHP_INI_DIRECTORY` in `Taskfile.yml`).

## Checks

The git pre-commit hook, `.githooks/pre-commit`, which `task setup` turns on, runs `task pre-commit`. That task refuses to run while the working tree has unstaged changes or untracked files, so commit with `git add -A && git commit -m "…"`. No Claude Code hook checks this project.

Run each as `devbox run -- task <name>`:

| Task | Runs |
|---|---|
| `fix` | Rector's refactorings, then PHP-CS-Fixer's fixes, and both again, with `php-preset-ianf-strict-2`'s configs |
| `fix:check` | PHP-CS-Fixer and Rector without changing anything; fails where either would change a file |
| `lint` | `coupled`, the COUPLED markers |
| `analyze` | PHPStan |
| `test:unit` | PHPUnit, or just the test files given after `--` |
| `test:integration` | The tests of the SQL, the cache, the sessions and the requests to other sites, in `app/tests/Integration`, with the Postgres, Redis and web servers that `app/tests/with-postgres.sh`, `with-redis.sh` and `with-web-server.sh` start for them and delete afterwards. They are not the dev stack's |
| `test:all` (alias `test`) | `test:unit` and `test:integration` |
| `pre-commit` | Refuses unless everything is staged, then `fix`, `lint`, `analyze`, `test:unit`, then `git add -A`; the hook and `task pool:land` run it |
| `check` | `fix:check`, `lint`, `analyze`, `test:all`; for CI |

Parallel agent sessions each work in a pool worktree (see `~/projects/go/pool-worktrees/README.md`), so a path to anything outside the repository must not be relative. Acquiring a pool worktree installs its packages and nothing else: it has no stack, hostname or `app/.env`, and its checks, `test:integration` included, run on the host without them. To test in the running app, land first.

@~/projects/go/pool-worktrees/AGENT.md
