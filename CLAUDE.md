# Dog Cafe

The PHP app runs in the dev stack's php container, and so do the checks, so start it first (`devbox run -- task up:detach`).

## Checks

The git pre-commit hook, `.githooks/pre-commit`, which `task setup` turns on, runs `task pre-commit`. That task refuses to run while the working tree has unstaged changes or untracked files, so commit with `git add -A && git commit -m "…"`, and while the php container isn't running. No Claude Code hook checks this project: static-checks leaves alone a project with a `pre-commit` task.

Run each as `devbox run -- task <name>`:

| Task | Runs |
|---|---|
| `fix` | Rector's refactorings, then PHP-CS-Fixer's fixes (`app/php-cs-fixer.php`, and `app/php-cs-fixer-test.php` for `tests/`) |
| `fix:check` | PHP-CS-Fixer and Rector without changing anything; fails where either would change a file |
| `lint` | `coupled`, the COUPLED markers |
| `analyze` | PHPStan |
| `test:unit` | PHPUnit, or just the test files given after `--` |
| `test:all` (alias `test`) | `test:unit`; PHPUnit's one suite is all there is |
| `pre-commit` | Refuses unless everything is staged and the php container is running, then `fix`, `lint`, `analyze`, `test:unit`, then `git add -A`; the hook and `task agent:land` run it |
| `check` | `fix:check`, `lint`, `analyze`, `test:all`; for CI |

Parallel agent sessions each work in a slot of the agent worktree pool (`task agent:start`; see `~/projects/agent-worktrees/README.md`), configured by `.agent-worktrees.toml`. A slot is at `~/agent-worktrees/dog-cafe/slot-NN`, so a path to anything outside the repository must not be relative. Slot `slot-NN` is worktree-env's slot `wtN`: acquiring it copies the main checkout's `app/.env`, sets the slot's hostname `https://wtN.dogcafe.<domain>` and compose project `dog-cafe-wtN` in it, and starts the slot's own stack, so its checks run in its own php container.

@~/projects/agent-worktrees/AGENT.md
