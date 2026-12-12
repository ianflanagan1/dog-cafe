# Dog Cafe

The PHP app runs in the dev stack's php container, so start it first (`devbox run -- task up:detach`).

- `devbox run -- task check` runs PHP-CS-Fixer, Rector, PHPStan and PHPUnit without changing anything, and fails on any problem.
- `devbox run -- task lint-file -- <files>` applies Rector and PHP-CS-Fixer to the given PHP files, then runs PHPStan on them.
