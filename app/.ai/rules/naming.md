---
paths:
  - 'app/**'
  - 'resources/**'
  - 'routes/**'
  - 'database/**'
  - 'tests/**'
---

# Naming

## A glossary term is the code name
Every concept in `GLOSSARY.md` (at the repo root, beside `app/`) is named in code by its glossary term, PascalCased or snake_cased, in the copy, the code, the routes and URLs, the MQTT wire, the stored data and the tests: `Chore`, `Task`, `Rotation`, `DayOff`, `Rollover`, `LedgerEntry`, `Bounty`, `CashOut`, `PerfectDay`, `Correction`. A glossary entry's _Avoid_ words are never used for it, in code or copy: a Task is never an assignment or occurrence, Missed is never overdue or expired, a Cash-out is never a redemption or payout, a Ledger Entry is never a transaction.

Chore and Task are distinct in code (a Chore is the standing definition, a Task one kid's instance of it on a day), but the interface says "chore" for both. "Chore Ops" always means the old Home Assistant integration Pointkeeper replaces, never this app.

**Third-party vocabulary** keeps its own names: Home Assistant's (sensor, entity, attributes, dashboard, Lovelace card), MQTT's (topic, payload, retained, QoS, LWT), RRULE's, Laravel's, and DOM, Alpine and Livewire events.

The spec fixes these wire and stored values:

| Glossary term | Code name |
| --- | --- |
| Due Window | `same_day`, `until_next` |
| Assignment Mode | Each, Rotation |
| Rotation period | `per_occurrence`, `per_week` (weeks start Sunday) |
| Task status on the wire | `open`, `completed` (`carried: true` for an earlier `until_next` Task still open) |
| Ledger Entry reason | `task_earned`, `task_uncompleted`, `missed_penalty`, `correction`, `perfect_day`, `bonus`, `bounty`, `cash_out`, `adjustment` (an opening balance is an `adjustment`) |

## The Board and the Parent Admin are never called something else
The **Board** is the kid-facing card on the fridge iPad, never the kiosk, the dashboard or the fridge screen ("dashboard" is Home Assistant's own word for the page the Board sits on). The **Parent Admin** is where parents manage everything, never the backend; its Settings screen holds the household settings.

## The pointkeeper name is part of the contract
`pointkeeper` is baked into the MQTT topics (`pointkeeper/...`), the entity ids (`sensor.pointkeeper_*`, `unique_id` `pointkeeper_<kid_slug>`) and the card element (`custom:pointkeeper-card`). Renaming any of them after the first deploy means re-creating every Home Assistant entity and dashboard reference, so they change only with the MQTT contract in the spec.
