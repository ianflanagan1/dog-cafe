# Dog Cafe

The PHP app runs in the dev stack's php container (`devbox run -- task up:detach`). The checks don't need it: they run on the host, with the PHP that `devbox.json` pins, the tools in `app/vendor` and the php.ini layers in `deploy/php/` (see `PHP_INI_DIRECTORY` in `Taskfile.yml`).

## Checks

The git pre-commit hook, `.githooks/pre-commit`, which `task setup` turns on, runs `task pre-commit`. That task refuses to run while the working tree has unstaged changes or untracked files, so commit with `git add -A && git commit -m "…"`. No Claude Code hook checks this project.

Run each as `devbox run -- task <name>`:

| Task | Runs |
|---|---|
| `fix` | Rector's refactorings, then PHP-CS-Fixer's fixes (`app/php-cs-fixer.php`, and `app/php-cs-fixer-test.php` for `tests/`) |
| `fix:check` | PHP-CS-Fixer and Rector without changing anything; fails where either would change a file |
| `lint` | `coupled`, the COUPLED markers |
| `analyze` | PHPStan |
| `test:unit` | PHPUnit, or just the test files given after `--` |
| `test:all` (alias `test`) | `test:unit`; PHPUnit's one suite is all there is |
| `pre-commit` | Refuses unless everything is staged, then `fix`, `lint`, `analyze`, `test:unit`, then `git add -A`; the hook and `task agent:land` run it |
| `check` | `fix:check`, `lint`, `analyze`, `test:all`; for CI |

Parallel agent sessions each work in a slot of the agent worktree pool (`task agent:start`; see `~/projects/go/agent-worktrees/README.md`), configured by `.agent-worktrees.toml`. A slot is at `~/agent-worktrees/dog-cafe/slot-NN`, so a path to anything outside the repository must not be relative. Slot `slot-NN` is worktree-env's slot `wtN`: acquiring it copies the main checkout's `app/.env`, sets the slot's hostname `https://wtN.dogcafe.<domain>` and compose project `dog-cafe-wtN` in it, and starts the slot's own stack, so its checks run in its own php container.

@~/projects/go/agent-worktrees/AGENT.md
