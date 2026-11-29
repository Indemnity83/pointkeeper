# Pointkeeper

A gamified household chore system: kids complete chores on a fridge iPad running a Home Assistant dashboard, earn Points, and cash them out; parents manage everything from their phones. It replaces the Chore Ops Home Assistant integration.

## Layout

| Path | What it is |
| --- | --- |
| the root | The Laravel application (Laravel 13, PHP 8.5, Livewire 4, Flux Pro, Pest, SQLite): `app/`, `config/`, `resources/`, `routes/`, `tests/` and the rest. It serves the Parent Admin and runs the MQTT listener (`php artisan mqtt:listen`). |
| `resources/ha/` | The Lovelace card (`custom:pointkeeper-card`): its own npm package in TypeScript, bundled to one JS file with esbuild, released via HACS. Laravel neither builds nor serves it. |
| `docs/ui/` | The Parent Admin's UI reference. |
| `.ai/rules/` | The code conventions; `.ai/rules/index.md` maps paths to rules. |
| `GLOSSARY.md` | The domain language. Every term used in code and docs is defined here. |
| `docs/adr/` | Architecture decisions. |

## The app

```sh
composer install   # Flux Pro needs credentials: ./auth.json (gitignored) or your global auth.json
npm install && npm run build
php artisan migrate
php artisan test
```

### CI

`.github/workflows/app.yml` runs `php artisan test` and `vendor/bin/pint --test` on every push. It installs Flux Pro with two repository secrets (Settings → Secrets and variables → Actions):

| Secret | Value |
| --- | --- |
| `FLUX_USERNAME` | The Flux Pro account email (the username in `auth.json`) |
| `FLUX_LICENSE_KEY` | The Flux Pro license key (the password in `auth.json`) |

Without them (a fork, say) the job is skipped with a notice rather than failing. The card has its own workflow, `.github/workflows/card.yml`.

## Running it

One image (`Dockerfile`), two compose services: `web` (FrankenPHP, behind Traefik + Authentik forward-auth, no published port) and `listener` (`php artisan mqtt:listen`). The `/data` volume holds `pointkeeper.sqlite` and the `APP_KEY` generated on first start.

```sh
docker compose build    # Flux Pro credentials come from ./auth.json as a BuildKit secret
docker compose up -d    # needs Traefik's external network (TRAEFIK_NETWORK, default `proxy`)
```

Wiring comes from the environment: `POINTKEEPER_HOST`, `TZ`, `MQTT_HOST`, `MQTT_PORT`, `MQTT_USERNAME`, `MQTT_PASSWORD`, `AUTHENTIK_OUTPOST_URL`. `TZ` is only the containers' clock; the household's timezone, Rollover time and the rest are set on the Parent Admin's Settings screen (the timezone starts as America/Los_Angeles).

For a local run with its own Mosquitto and `web` on http://localhost:8080:

```sh
cp compose.override.example.yml docker-compose.override.yml
docker compose up --build
```

## Install the Board card

The Board is a Lovelace card released through HACS (add this repository as a custom repository of type **Dashboard**). See [`resources/ha/README.md`](resources/ha/README.md) for install steps, configuration and releasing.
