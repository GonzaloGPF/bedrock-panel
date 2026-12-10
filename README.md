# Bedrock Panel

A small web panel for a [Minecraft Bedrock dedicated server](https://www.minecraft.net/download/server/bedrock), made with Laravel, Inertia, Vue and PrimeVue. It is the example of a two-part tutorial (in Spanish):

1. [A panel for your Minecraft server with Laravel: the server and its status](https://zalospace.com/tutorials/es/minecraft_panel)
2. [A panel for your Minecraft server with Laravel: backups and upgrades](https://zalospace.com/tutorials/es/minecraft_backups)

Each step of the tutorials is a commit of this repository, with its tests. It starts from the [laravel-inertia-ssr-primevue](https://github.com/GonzaloGPF/laravel-inertia-ssr-primevue) template, whose README explains the rest of the project (the Filter System, the users, the theme...).

For a complete panel (worlds, addons, players, statistics, logs...), see [RedstonePanel](https://github.com/GonzaloGPF/redstone-panel).

## What it does

The Bedrock server has no API: the panel reads what it says in its log, and writes to its console.

- **Status**: whether the server is online, its version and who is playing, polled every 10 seconds.
- **Messages**: writes to the players through the console of the server.
- **Backups**: copies the world the server plays every day (and when an admin asks), without stopping it: `save hold`, `save query` and `save resume`. The last 7 are kept.
- **Upgrades**: installs the latest release of minecraft.net, keeping the settings, the allowlist, the permissions and the worlds. If something goes wrong, the previous installation is put back.

The backups and the upgrades run in the queue, one at a time, with each of their steps in a log that the page shows.

## The server

The panel runs in the same Linux machine as the Bedrock server, as its user, so it reads the log, writes to the console and touches the worlds directly. The two tutorials (in Spanish) have every command and why it is there. In short, the machine needs:

1. A `minecraft` user with no password, and `unzip`, `curl` and `libcurl4`. [Paso 1](https://zalospace.com/tutorials/es/minecraft_panel#user)
2. `~/bedrock-server`, `~/backups` and `~/logs/bedrock.log`, the log created beforehand so that `minecraft` owns it, and the server from [minecraft.net](https://www.minecraft.net/download/server/bedrock). [Paso 1](https://zalospace.com/tutorials/es/minecraft_panel#folders)
3. UDP 19132 open, in `ufw` and in the firewall of the VPS provider. [Paso 1](https://zalospace.com/tutorials/es/minecraft_panel#port)
4. A systemd service, `bedrock`, that appends its output to the log and reads its console from a FIFO (`bedrock.socket`), and a sudoers rule that only lets `minecraft` start and stop it. [Paso 2](https://zalospace.com/tutorials/es/minecraft_panel#systemd)
5. PHP-FPM running the panel as `minecraft`. [El panel en el servidor](https://zalospace.com/tutorials/es/minecraft_panel#vps)
6. A queue worker and the scheduler, also as `minecraft`, for the backups and the upgrades. [Parte 2](https://zalospace.com/tutorials/es/minecraft_backups#worker)

Then, in the `.env` of the panel:

```dotenv
MINECRAFT_DRIVER=bedrock
MINECRAFT_SERVER_PATH=/home/minecraft/bedrock-server
MINECRAFT_LOG_PATH=/home/minecraft/logs/bedrock.log
MINECRAFT_BACKUPS_PATH=/home/minecraft/backups
```

The rest of the settings, with their defaults, are in `config/minecraft.php`.

## Getting started

Docker is the only requirement. With `MINECRAFT_DRIVER=fake` (the default) the panel works without any Minecraft server, with believable data.

```bash
# 1. Environment. .env.example defaults to SQLite: with Sail, use the MySQL service
cp .env.example .env
#    DB_CONNECTION=mysql  DB_HOST=mysql  DB_PORT=3306
#    DB_DATABASE=...  DB_USERNAME=...  DB_PASSWORD=...

# 2. PHP dependencies, without PHP installed on your machine
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/var/www/html" -w /var/www/html \
    laravelsail/php84-composer:latest composer install --ignore-platform-reqs

# 3. Services (app, MySQL, Redis, Mailpit and Meilisearch, which the app doesn't use yet)
vendor/bin/sail up -d

# 4. Application key, link to the files disk (the avatars are served from it), database and demo data
vendor/bin/sail composer setup

# 5. Frontend dependencies and dev server
vendor/bin/sail yarn install
vendor/bin/sail yarn dev
```

Every command runs through Sail, as the app lives in the containers. The seeders create an admin (`admin@mail.com`), a regular user (`test@mail.com`) and 30 random ones, all with the password `Secret123**`. Most of them get an avatar, picked from the 10 images of `public/images/avatar`; the regular user and about a quarter of the random ones have none, to see how that looks.

> `composer setup` runs `key:generate`, `storage:link` and `migrate --seed`, so run it once: it replaces the application key and `migrate --seed` truncates every table before seeding, and deletes the avatars of the previous seed from the files disk. Don't run it against data you want to keep.

### Dev server or build?

Laravel serves the assets from the Vite dev server when `public/hot` exists, and from `public/build` when it doesn't. The build is a snapshot: it doesn't know about your edits until you run `vendor/bin/sail yarn build` again. If you don't see a change in the browser, check that `yarn dev` is running, and that you are not looking at an old build.

## Commands

| | |
| --- | --- |
| `vendor/bin/sail artisan test --compact` | Whole suite: unit, feature and browser tests |
| `vendor/bin/sail bin pint` | PHP code style |
| `vendor/bin/sail composer analyse` | Static analysis of the PHP code (Larastan, level 7: `phpstan.neon`) |
| `vendor/bin/sail yarn eslint resources/js` | JS / TS / Vue lint |
| `vendor/bin/sail yarn prettier --check resources/js` | Frontend formatting |
| `vendor/bin/sail yarn stylelint 'resources/css/**/*'` | CSS lint |
| `vendor/bin/sail yarn vue-tsc --noEmit` | Type check |
| `vendor/bin/sail yarn build` | Type check, and client and SSR production builds |

The architecture tests (`tests/Unit/ArchTest.php`, plus `tests/Feature/ModelConventionsTest.php`, which looks at the schema) keep the conventions of the project: the Pest presets for PHP, security and Laravel, the models with a ulid and `created_by` only with `HasCreatedBy`, the enums backed by strings, the filters and services named as such... A new class that breaks one of them fails there.

The browser tests drive a headless Chromium from PHP and run inside Sail, which already has what Chromium needs. Run them against the production build too (move `public/hot` away and run `yarn build`) when you change frontend code: some failures only show there.

The dev server (`sail yarn dev`) writes `public/hot` and removes it when it stops. If it dies without stopping cleanly (the computer was turned off), the file stays behind, and the pages would ask for their assets to a server that is not there: the application ignores a hot file when nobody answers at its address, so the pages and the tests use the production build (run `yarn build` once to have it).

A Husky pre-commit hook runs lint-staged (Pint, ESLint and Stylelint on the staged files). GitHub Actions run the same checks, the tests with MySQL, and a production build smoke check on every push to `master` and every pull request.

## Conventions

- Forms use the components of `Components/Inputs` and `AppForm`.
- Texts are translated: add them to `lang/en` and `lang/es`.
- Use named routes (`route('users.index')`).
- Add tests with every change, and verify the frontend with browser tests.

## AI assistants

The project is prepared for AI coding assistants with [Laravel Boost](https://laravel.com/docs/boost):

- `CLAUDE.md` and `AGENTS.md` hold the Boost guidelines. They are generated: `composer dump-autoload` refreshes them.
- `.ai/rules/index.md` maps file globs to the project rules (the Filter System, the Vue pitfalls, how to verify the UI with browser tests...). Assistants read it before planning or editing. Rules are recorded with Boost's `record-rule` tool, and they are committed.
- `.mcp.json` starts the Boost MCP server through Sail.

## License

The project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
