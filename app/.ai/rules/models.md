---
paths:
  - 'app/Models/**'
  - 'app/Enums/**'
  - 'database/factories/**'
---

# Models

## The Ledger is append-only; a balance is derived, never stored

Ledger Entries are never updated or deleted (spec, "Ledger"). Anything that changes a kid's Points is a new entry, including an un-tap, a Correction, a Cash-out and an opening balance (an `adjustment`). A kid's balance is the sum of their entries, and it may go negative. A Correction posts one compensating entry equal to what the new outcome should total minus what the Ledger already holds for that Task, so repeating a Correction is a no-op. Each entry is written in one place, and nothing edits `points` on an existing row.

## A derived figure has one definition, in SQL as well as PHP

A figure that is derived, such as a balance, has one definition that every list and page shares. Write it as a query (a scope or subselect) so lists can filter and sort by it without loading rows. Never reimplement it with a PHP accessor in a query, and never sum accessors in PHP over a collection. When a model can also answer the figure from a relation that is already loaded, check `relationLoaded()` first and query otherwise. Reading the relation unconditionally caches it, so a page that posts an entry and then reads the balance in the same request would be wrong. A missed preload should be slow, never wrong.

## What a Task was worth is snapshotted; a Chore is archived, never deleted

Tasks copy the Chore's Points and Missed Penalty when they are generated, so editing a Chore affects future Tasks only (spec, "Chores"). Never read a Task's value back through its Chore. A Chore is archived, not deleted, because its Tasks and their Ledger Entries keep pointing at it. Who's up on a Rotation is computed from its anchor date and never stored.

## Generation and Rollover are idempotent by a unique key

A Task is unique by chore, kid and date. A Rollover is keyed by household date and recorded, so running it twice is a no-op. Generating a Task that already exists does nothing. Let the unique index refuse the duplicate, rather than relying only on a check-then-insert.

## A date-cast column is queried with Carbon and whereDate()

Under SQLite, `firstOrCreate()` on a `Y-m-d` string never matches a column with a date cast (spec, lessons from the spikes). Pass a Carbon instance, and query a date column with `whereDate()`.

## Any "today" goes through the household clock

Never write `now()->toDateString()` or `today()` for a household date: in UTC it is already tomorrow after 16:00 PST. A household date runs from one Rollover to the next in the household timezone, and only the household clock (`app/Domain/HouseholdClock.php`) knows which one it is. RRULEs are evaluated on dates, not instants. Wall-clock time enters only when computing a Rollover instant.

## Two processes write to one SQLite file

`web` and `listener` share the database (WAL, `busy_timeout=5000`, `transaction_mode=IMMEDIATE`), so a transaction takes the write lock when it begins. Keep transactions short, because the other process waits on the lock for up to five seconds.

## Factories set what a created model can't read back

A model created through Eloquent never reads database defaults back. A factory therefore sets explicitly every column a test or a later read relies on, such as a status or a default count, rather than trusting the migration's default.
