---
paths:
  - 'app/Support/**'
  - 'app/Domain/**'
  - 'database/migrations/**'
  - config/database.php
---

# Support

## A value with a stored form and a shown form has one class that does both

When a value is stored one way and shown another, a single support class is the only place that converts it, in both directions. Every write goes through that class's storage method, and that includes query-builder updates and bulk writes, which skip model setters and must call it themselves. Every place the value is printed or shown goes through its display method. A form pre-fills from the class's form method, never from the raw stored value. One class pins every format, and its test pins each format in one place.

## Any "today" goes through the household clock

`app/Domain/HouseholdClock.php` is the only source of the household date. A household date runs from one Rollover to the next in the household timezone, and `now()->toDateString()` is already tomorrow after 16:00 PST in UTC (spec, lessons from the spikes). RRULEs are evaluated on dates, not instants; wall-clock time enters only when computing a Rollover instant. The Rollover time can't be set earlier than 03:00, so DST never shifts it.

## SQLite runs WAL with a busy timeout and IMMEDIATE transactions

`web` and `listener` both write to one SQLite file, so the connection runs with `journal_mode` WAL, `busy_timeout` 5000 and `transaction_mode` IMMEDIATE (spec, "Storage"). These live in `config/database.php`'s `sqlite` connection. Don't change them per process, and don't open a second connection that skips them.

## Migrations are append-only once they have run in production

After a migration has run in production, it is never edited: a schema change is a new migration. Keep no schema dump; the PHP migration history is the one source of the schema.

## Framework tables keep Laravel's column names

Glossary renames apply to our own domain only. Laravel's own tables (`jobs`, `job_batches`, `failed_jobs`, `cache`, `sessions`) keep the framework's column names, because the drivers hardcode them.
