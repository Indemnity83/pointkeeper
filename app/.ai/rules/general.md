---
paths:
  - '**'
  - composer.json
  - CLAUDE.md
---

# General

## One image, two processes: web and listener
The app ships as one Docker image run as two compose services: `web` (FrankenPHP serving the Parent Admin) and `listener` (`php artisan mqtt:listen`: the MQTT subscription, the Rollover tick, the heartbeat and state publishing). There is no queue worker, no `schedule:work` and no supervisord, so work that must happen later or on a timer belongs to the listener's tick, not a queued job or a scheduled command. The web process can't hold an MQTT connection; it publishes through short one-shot connections. The listener reconnects to the broker with backoff itself rather than crashing and relying on a restart, or Rollover stops whenever the broker blips.

## Both processes write SQLite
The database is SQLite in a Docker volume, with WAL mode, `busy_timeout=5000` and `transaction_mode=IMMEDIATE`, because `web` and `listener` both write to it. Keep all three; there is no MySQL connection to fall back on.

## Flux Pro's credentials never land in an image layer
Flux Pro is installed in the Docker build through a BuildKit secret, never copied into a layer, and `auth.json` is never committed or `COPY`ed into the image.

## Any "today" goes through the household clock
The household has its own timezone and Rollover time (household settings), and a household date runs from one Rollover to the next. Anything that asks which day it is goes through the household clock, never `now()->toDateString()` (which in UTC is already tomorrow after 16:00 Pacific). Schedules are evaluated on dates, not instants; wall-clock time enters only when computing a Rollover instant in the household timezone.

## Household values live in the database, not .env
What the household decides (timezone, Rollover time, Conversion Rate, Cash-out minimum, Perfect Day Bonus) is stored in the database and edited on the Parent Admin's Settings screen. `.env` is for secrets and per-environment wiring (the broker, the database path). A setting's default is a plain value, never `env()`.

## A route file's comments are Laravel's config-style blocks
In every file under `routes/` every comment is the block Laravel's config files use: `/*`, a `|---` rule (74 dashes), `| Title`, the rule again, `|`, then exactly three lines of description, the first about 74 characters (72 to 76) and each next one three fewer, then `|` and `*/`, indented with the code it sits in. Never a `//` comment or a free-form `/* */`; a route that needs explaining is said in its section's three lines.
