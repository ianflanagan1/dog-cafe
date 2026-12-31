# Dog Cafe

A platform that lists 10,000+ dog-friendly cafes, restaurants and bars.

A personal challenge to build framework components from scratch:
- CSRF tokens
- Views as classes, whose values are escaped and type-checked

Access at: [https://dogcafeuk.com](https://dogcafeuk.com)

## Prerequisites

- [Docker](https://docs.docker.com/get-docker/) (latest stable version), for the dev stack
- [Docker Compose](https://docs.docker.com/compose/install/) (if not included with Docker)
- Git
- [Task](https://taskfile.dev/installation/), PHP 8.5 with the redis extension and [Composer](https://getcomposer.org/), or [Devbox](https://www.jetify.com/devbox), which provides them (`devbox shell`)

## Unpublished packages

`app/composer.json` takes my own packages from their local clones, as none is published yet: `php-clock`, `php-console`, `php-database`, `php-environment`, `php-escaped-html-templates`, `php-files`, `php-http-client`, `php-http-messages`, `php-http-server`, `php-log`, `php-randomness`, `php-redis`, `php-result-type`, `php-sessions`, `php-test-only`, `php-value-collections` and `php-value-equality`, each in `~/projects/php/`. Without them, `composer install` fails. The development tools come the same way, from the clones of `php-preset-ianf-strict-2` (in `~/projects/php/presets/`) and of the PHPStan and Rector rules it requires; a production install leaves them out. Composer links them into `app/vendor/`, so a change in a clone takes effect here at once, and `compose.yaml` mounts them in the php container, apart from the development tools,, at the paths the links name. `composer.lock` records those paths, home directory included, so another machine needs the same ones.

`task build:php-prod` copies them into the image as they are on disk, and refuses while any has uncommitted changes. The image therefore holds the commits checked out when it was built, not ones that `composer.lock` pins.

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
`task setup` creates `app/.env` from `app/.env.example`, installs the git hooks and runs `composer install` on the host. Each step is skipped if it's already done, so it's safe to re-run. Then start the dev stack:

```
task up:detach
```

Access in a browser at `http://localhost:8080`.

If your user is added to the `docker` group, `sudo` is not required for `task` commands.

If another application is using port 8080, set `HTTP_PORT` in `app/.env` to a free port number `X`, and access `http://localhost:X` instead. To run several copies side by side (e.g. one per git worktree), give each its own `COMPOSE_PROJECT_NAME` and `HTTP_PORT`, or use HTTPS hostnames per worktree (below).

The login function requires Google and/or Discord developer ID and Secret configured in `.env`, so will not work out-of-the-box in the local environment.

Execute `task down:delete` to stop and remove all containers, named volumes and networks.

## HTTPS hostnames per worktree (optional)

Instead of `http://localhost:8080`, each worktree can have its own HTTPS hostname on port 443, with a publicly trusted certificate, so dev runs on an origin shaped like production's: secure cookies, `SESSION_DOMAIN` and OAuth redirects behave as they do there. The main worktree is `https://main.dog-cafe.<domain>`; git worktrees that stack-worktrees makes take `stack-worktree-1` to `stack-worktree-9`, each with its own stack, which stack-worktrees sets up with `task setup:stack-worktree up:detach`: a copy of the main worktree's `app/.env`, with its own hostname and compose project set.

It needs two tools of mine, set up once per machine:
- [local-https-proxy](https://github.com/ianflanagan1/local-https-proxy): one Caddy for every project, serving `*.<domain>` on 127.0.0.1:443. Its README covers the DNS record and Cloudflare token.
- [stack-worktrees](https://github.com/ianflanagan1/stack-worktrees): sets each worktree's `app/.env` for its name. `.config/stack-worktrees.toml` holds this project's settings for it.

Then, in the main worktree:

```
stack-worktrees configure   # sets APP_URL, COMPOSE_FILE and the session cookie in app/.env
task down && task up:detach
```

`stack-worktrees new <branch>` opens a worktree for a branch. After commits land on it, `stack-worktrees refresh` there installs the dependencies and rebuilds the stack, keeping its data.

Login works in a worktree once its hostname is registered with Google and Discord: see [docs/external](docs/external/).

The worktree pool is separate: run `task pool:start` for a session in the next free pool worktree, which needs the pool-worktrees repository cloned at `~/projects/go/pool-worktrees`. A pool worktree, at `~/pool-worktrees/dog-cafe/pool-worktree-NN`, runs only the checks, which need no stack: acquiring it installs its packages, and it has no hostname, stack or `app/.env` of its own. `task pool:status` lists the pool worktrees.

## Checks

```
task setup   # once after cloning: also turns on the git pre-commit hook
task check   # every check below, changing nothing
```

The checks are those of [php-preset-ianf-strict-2](https://github.com/ianflanagan1/php-preset-ianf-strict-2): `app/composer.json` requires it, `devbox.json` includes its PHP and tools, and each task here runs its task of the same name in `app/`. The project has no settings of its own for PHPStan, PHPUnit, Rector, PHP-CS-Fixer or Infection, and `task lint` refuses them.

Every check runs on the host, so none needs the stack. Before each commit the hook runs `task pre-commit`: it applies the fixers' changes, then runs `lint`, `analyze` and `test:unit`. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked.

| | |
|---|---|
| `task fix` | Applies Rector's refactorings and PHP-CS-Fixer's fixes. `task fix:check` shows them and changes nothing |
| `task lint` | `composer.json`, its lock, the pinned PHP, the COUPLED markers, and that nothing turns a check off |
| `task analyze` | PHPStan, and known vulnerabilities in the packages |
| `task test:unit` | The tests that need no server |
| `task test:all` | Every test. The SQL, cache, session and network code runs on Postgres, Redis and web servers of the tests' own, started for them and then deleted |
| `task test:mutation` | Infection changes the code in small ways, and each change must fail a test |

To run one test file, run `task test:unit` once to write PHPUnit's settings, then `devbox run -- sh -c 'cd app && vendor/bin/phpunit --configuration cache/phpunit/phpunit.xml tests/Unit/AppTest.php'`.

The `psql` and `redis-cli` that `devbox.json` adds are only for the tests' servers. For the dev stack's database, use `task postgres:exec -- psql -U admin`, and for its Redis servers `task redis:exec -- redis-cli` or `task redis-sessions:exec -- redis-cli`.


## Project Structure

```
app/            PHP application (Docker build context for the PHP image)
  src/
    Framework/  Hand-built framework: views, sessions, console
    Views/      The site's layout, and one class per page
    ...         Dog Cafe domain: controllers, models, repositories, services
  database/     01-schema.sql (tables), 02-seed.sql (dev data); run in order on first Postgres start
  public/       PHP entry point
  storage/      Logs, and media in dev (profile pictures)
frontend/       CSS and JS sources, built by Vite into static/build/
  css/pages/    One stylesheet entry per page: @imports in cascade order
  js/pages/     One script entry per page
static/         Images and fixed-URL files, served directly by nginx; build/ is generated
deploy/         Dockerfiles and runtime config, one folder per tool
                (base config plus *.dev.* overrides for local development)
```

## Views

Each page is a class in `app/src/Views/` that implements `Page`: its constructor takes the page's data, and `head()` and `body()` return its HTML. A controller passes one to `ViewRenderer::render()`, which puts it inside the layout, `DogCafeSite`. No view is loaded with `include`, so PHPStan checks every value a page is given.

HTML is a `SafeHtml` object, not a string, from my package php-escaped-html-templates, and is built by filling a template:

```php
SafeHtml::fill('<a href="/venue/{id}">{name}</a>', ['id' => $id, 'name' => $name]);
```

- Every value is escaped, unless it is already `SafeHtml`. `SafeHtml::concat()` joins several.
- The template must be written out in the code: PHPStan reports one with a variable in it, and `Response` only sends HTML from a `SafeHtml`, so a forgotten escape fails `task analyze`. So does a template or an array of values that PHPStan can't read from the call.
- A placeholder with no value, or a value with no placeholder, also fails `task analyze`. Nothing checks them when a page renders.
- Put a text value only in text or in a quoted attribute. Escaping doesn't make it safe in a script, a style, an event handler, an unquoted attribute or elsewhere in a tag. A number is safe anywhere, and `SafeHtmlAttributes` or null can stand for a whole attribute, as in `<input {checked}/>`.
- Give a whole address, such as `href="{url}"`, as a `SafeUrl`, which holds only an http(s) address or a path on this site: escaping doesn't stop a `javascript:` one. `SafeUrl::parseWebAddress()` parses one from outside, and is a `Failure` when the text isn't one. `SafeUrl::fromLiteral()` takes one written in the code, and `BuiltUrl::of()` one the code puts together from parts.
- End a template where it begins, not inside a tag, a comment or a script.

PHPStan's own `literal-string` type refuses a template with a variable in it. The package's own rules, which `task analyze` finds in it, check the rest.

PHP drops the newline after `?>`, and the pages keep the exact HTML of the PHP templates they came from, which is why some placeholders share a line with the next element.


## Frontend

Each page has a stylesheet entry, `frontend/css/pages/<page>.css`, and a script entry, `frontend/js/pages/<page>.js`, where `<page>` is what the page class's `assetName()` returns. Vite builds them into `static/build/` with a content hash in each file name, and writes a manifest that maps each entry to its files. `ViewRenderer` reads the manifest to link the page's files, so nginx can serve `/build/` with a one-year `immutable` cache: a changed file gets a new URL.

In the dev stack, the `assets` service runs `npm install` and then `vite build --watch`, so a saved change is rebuilt for the next page load. There's no hot reload. Node runs only in containers:

| | |
|---|---|
| `task assets:logs` | Follows the build's output, including errors |
| `task npm -- <args>` | Runs npm in the `assets` container, e.g. `task npm -- install --save-dev typescript` |

The prod images each build the frontend in an `assets` stage: nginx serves the built files, and php reads the manifest.

## Production

Production runs the prod images (`task build:php-prod`, `task build:nginx-prod`). `build:php-prod` needs Docker's buildx plugin, for its build contexts. The images hold the code and the built frontend. What production has to provide around them:

| | |
|---|---|
| Environment | The variables in `app/.env.example`, with `APP_URL` set to the public URL |
| Database | Postgres with the production schema and data, on a private network, since php connects to it without TLS. Its `lc_messages` must be English, such as `C` or `en_US.UTF-8`: php reads the name of a broken constraint from the message |
| Map cache | The pre-built map cache, read-only at `/app/shared-backend/cache` in php |
| Venue images | `small/` and `mid/` at `/static/images/small` and `/static/images/mid` in nginx |
| Media | An S3 bucket (or S3-compatible store) that php can write and browsers can read, set by the `MEDIA_*` variables. Add the bucket's host to `img-src` in nginx.conf's Content-Security-Policy |
| Redis for the cache | Set by the `REDIS_*` variables. It may delete any key when it is full (`deploy/redis/redis.conf`) |
| Redis for sessions | A server of its own, set by the `SESSION_REDIS_*` variables, with `deploy/redis/redis.sessions.conf`: it must never delete a session to make room, which would log someone out |
| TLS | HTTPS for the public domain, redirecting `www.`, in front of nginx on port 80 |
