# Pointkeeper

A gamified household chore system: kids complete chores on a fridge iPad running a Home Assistant dashboard, earn Points, and cash them out; parents manage everything from their phones. It replaces the Chore Ops Home Assistant integration.

## Layout

| Path | What it is |
| --- | --- |
| `app/` | The Laravel application (Laravel 13, PHP 8.5, Livewire 4, Flux Pro, Pest, SQLite). It serves the Parent Admin and runs the MQTT listener (`php artisan mqtt:listen`). Its UI reference is `app/docs/ui/`; its conventions are in `app/.ai/rules/`. |
| `card/` | The Lovelace card (`custom:pointkeeper-card`): TypeScript, bundled to one JS file with esbuild, released via HACS. |
| `spikes/` | Throwaway spikes that proved the stack (`laravel/`, `node-addon/`). Reference only; nothing ships from here. |
| `GLOSSARY.md` | The domain language. Every term used in code and docs is defined here. |
| `docs/adr/` | Architecture decisions. |

## The app

```sh
cd app
composer install   # Flux Pro needs credentials: app/auth.json (gitignored) or your global auth.json
npm install && npm run build
php artisan migrate
php artisan test
```

## Running it

One image (`app/Dockerfile`), two compose services: `web` (FrankenPHP, behind Traefik + Authentik forward-auth, no published port) and `listener` (`php artisan mqtt:listen`). The `/data` volume holds `pointkeeper.sqlite` and the `APP_KEY` generated on first start.

```sh
docker compose build    # Flux Pro credentials come from app/auth.json as a BuildKit secret
docker compose up -d    # needs Traefik's external network (TRAEFIK_NETWORK, default `proxy`)
```

Settings come from the environment: `POINTKEEPER_HOST`, `TZ`, `MQTT_HOST`, `MQTT_PORT`, `MQTT_USERNAME`, `MQTT_PASSWORD`, `AUTHENTIK_OUTPOST_URL`.

For a local run with its own Mosquitto and `web` on http://localhost:8080:

```sh
cp compose.override.example.yml docker-compose.override.yml
docker compose up --build
```

## Install the Board card

The Board is a Lovelace card released through HACS (add this repository as a custom repository of type **Dashboard**). See [`card/README.md`](card/README.md) for install steps, configuration and releasing.
