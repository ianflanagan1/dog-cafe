# Dog Cafe

A platform that lists 10,000+ dog-friendly cafes, restaurants and bars.

A personal challenge to build framework components from scratch:
- URI router
- Dependency injection container with autowiring
- CSRF tokens
- Input validator and rules
- View generation from templates

Access at: [https://dogcafeuk.com](https://dogcafeuk.com)

## Prerequisites

- [Docker](https://docs.docker.com/get-docker/) (latest stable version), for the dev stack
- [Docker Compose](https://docs.docker.com/compose/install/) (if not included with Docker)
- Git
- [Task](https://taskfile.dev/installation/), PHP 8.5 with the redis extension and [Composer](https://getcomposer.org/), or [Devbox](https://www.jetify.com/devbox), which provides them (`devbox shell`)

## Local Installation

Ensure your user is added to the `docker` group:

```
sudo usermod --append --groups docker $USER
```

Install:

```
git clone git@github.com:ianflanagan1/dog-cafe.git
cd dog-cafe
task setup
```
`task setup` creates `app/.env` from `app/.env.example`, installs the git hooks, runs `composer install` on the host and starts the dev stack. Each step is skipped if it's already done, so it's safe to re-run.

Access in a browser at `http://localhost:8080`.

If your user is added to the `docker` group, `sudo` is not required for `task` commands.

If another application is using port 8080, set `HTTP_PORT` in `app/.env` to a free port number `X`, and access `http://localhost:X` instead. To run several copies side by side (e.g. one per git worktree), give each its own `COMPOSE_PROJECT_NAME` and `HTTP_PORT`, or use HTTPS hostnames per checkout (below).

The login function requires Google and/or Discord developer ID and Secret configured in `.env`, so will not work out-of-the-box in the local environment.

Execute `task down:delete` to stop and remove all containers, named volumes and networks.

## HTTPS hostnames per checkout (optional)

Instead of `http://localhost:8080`, each checkout can have its own HTTPS hostname on port 443, with a publicly trusted certificate, so dev runs on an origin shaped like production's: secure cookies, `SESSION_DOMAIN` and OAuth redirects behave as they do there. The main checkout is `https://main.dogcafe.<domain>`; git worktrees take `wt1` to `wt9`, each with its own stack.

It needs two tools of mine, set up once per machine:
- [local-https-proxy](https://github.com/ianflanagan1/local-https-proxy): one Caddy for every project, serving `*.<domain>` on 127.0.0.1:443. Its README covers the DNS record and Cloudflare token.
- [worktree-env](https://github.com/ianflanagan1/worktree-env): sets each checkout's `app/.env` for its slot. `.config/ianf-worktree-env.toml` holds this project's settings for it.

Then, in the main checkout:

```
worktree-env configure   # sets APP_URL, COMPOSE_FILE and the session cookie in app/.env
task down && task up:detach
```

The other slots, `wt1` to `wt9`, are the agent worktree pool's: run `task agent:start` for a session in the next free one, which needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`. Pool slot `slot-NN`, at `~/agent-worktrees/dog-cafe/slot-NN`, is worktree-env's `wtN`: acquiring it copies this checkout's `app/.env`, runs `worktree-env configure` to set the slot's hostname and compose project (`dog-cafe-wtN`) in it, and starts its stack with `task setup`. `task agent:status` lists the slots.

Login works in a slot once its hostname is registered with Google and Discord: see [docs/external](docs/external/).

## Checks

```
task setup   # once after cloning: also turns on the git pre-commit hook
task check   # PHP-CS-Fixer and Rector without changing anything, coupled, PHPStan and PHPUnit
```

Every check runs on the host, with the PHP that `devbox.json` pins and the tools in `app/vendor`, so none needs the stack. Each loads the same php.ini layers as the php container, from `deploy/php/`: `php.ini`, `dev/`, then `phpunit/` for PHPUnit or `tooling/` for PHPStan, Rector and PHP-CS-Fixer. Before each commit the hook runs `task pre-commit`: it applies Rector's and PHP-CS-Fixer's fixes, then runs coupled, PHPStan and PHPUnit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked. The sections below run each tool on its own.

## Static Analysis

```
task phpstan
```

## Refactoring

```
task rector:check
task rector
```

`rector:check` shows what Rector would change and fails if anything would. `rector` applies the changes; run `task cs-fixer` afterwards, because PHP-CS-Fixer owns the formatting.

## Unit Tests

```
task test:unit
task test:unit -- tests/Unit/ContainerTest.php
```

## Code Style

```
task cs-fixer:check
task cs-fixer
```

`cs-fixer:check` shows what PHP-CS-Fixer would change and fails if anything would. `cs-fixer` applies the changes. `app/php-cs-fixer.php` holds the rules; `app/php-cs-fixer-test.php` relaxes a few of them for `tests/`.


## Project Structure

```
app/            PHP application (Docker build context for the PHP image)
  src/
    Framework/  Hand-built framework: container, routing, HTTP, views, validation, sessions, database
    ...         Dog Cafe domain: controllers, models, repositories, services
  config/       Application config (routes, container bindings)
  database/     01-schema.sql (tables), 02-seed.sql (dev data); run in order on first Postgres start
  resources/views/
    layouts/    Page layouts
    pages/      One folder per page: head.php, body.php
  public/       PHP entry point
  storage/      Logs, and media in dev (profile pictures)
frontend/       CSS and JS sources, built by Vite into static/build/
  css/pages/    One stylesheet entry per page: @imports in cascade order
  js/pages/     One script entry per page
static/         Images and fixed-URL files, served directly by nginx; build/ is generated
deploy/         Dockerfiles and runtime config, one folder per tool
                (base config plus *.dev.* overrides for local development)
```

## Frontend

Each page in `app/resources/views/pages/<page>/` has a stylesheet entry, `frontend/css/pages/<page>.css`, and a script entry, `frontend/js/pages/<page>.js`. Vite builds them into `static/build/` with a content hash in each file name, and writes a manifest that maps each entry to its files. `ViewRenderer` reads the manifest to link the page's files, so nginx can serve `/build/` with a one-year `immutable` cache: a changed file gets a new URL.

In the dev stack, the `assets` service runs `npm install` and then `vite build --watch`, so a saved change is rebuilt for the next page load. There's no hot reload. Node runs only in containers:

| | |
|---|---|
| `task assets:logs` | Follows the build's output, including errors |
| `task npm -- <args>` | Runs npm in the `assets` container, e.g. `task npm -- install --save-dev typescript` |

The prod images each build the frontend in an `assets` stage: nginx serves the built files, and php reads the manifest.

## Production

Production runs the prod images (`task build:php-prod`, `task build:nginx-prod`). The images hold the code and the built frontend. What production has to provide around them:

| | |
|---|---|
| Environment | The variables in `app/.env.example`, with `APP_URL` set to the public URL |
| Database | Postgres with the production schema and data |
| Map cache | The pre-built map cache, read-only at `/app/shared-backend/cache` in php |
| Venue images | `small/` and `mid/` at `/static/images/small` and `/static/images/mid` in nginx |
| Media | An S3 bucket (or S3-compatible store) that php can write and browsers can read, set by the `MEDIA_*` variables. Add the bucket's host to `img-src` in nginx.conf's Content-Security-Policy |
| Redis | For sessions and the cache |
| TLS | HTTPS for the public domain, redirecting `www.`, in front of nginx on port 80 |
