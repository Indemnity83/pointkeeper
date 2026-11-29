# Spike spec — shared by both spikes

Two throwaway spikes answering one question: **which stack should ChoreOps be built on?**

- `spikes/laravel/` — Laravel app, standalone (docker-compose), multiple processes, HA integration via MQTT Discovery.
- `spikes/node-addon/` — Node + TypeScript single process, packaged as a Home Assistant add-on first, plus the Lovelace card.

Read `../GLOSSARY.md` for domain language and use those terms in code (Chore, Task, Rotation, Rollover, Due Window, Ledger, Ledger Entry, Missed Penalty, Correction).

Spikes are throwaway. Optimise for *learning something decision-relevant*, not polish. Stop when the slice below works end-to-end and the report is written.

## Vertical slice (both spikes, same behaviour)

1. **Storage:** SQLite. Tables roughly: kids, chores, tasks, ledger_entries, rollovers (processed dates).
2. **Chore:** name, points, missed_penalty (default 0), schedule as RRULE string, due_window (`same_day` | `until_next`), assignment mode (`each` | `rotation`). Each = listed kids each get a Task. Rotation = ordered kid list + period (`per_occurrence` | `per_week`, week starts Sunday) + anchor date; who's up is **computed** from the anchor, never stored as a counter.
3. **Household day:** configurable timezone (env `TZ`) and Rollover time (default `03:00`). A household date runs from Rollover to Rollover.
4. **Task generation:** for a household date, materialise Tasks from every Chore whose RRULE has an occurrence that date. Idempotent.
5. **Rollover:** close every open Task whose Due Window has ended as `missed`, post a Missed Penalty Ledger Entry if non-zero, then generate the new day's Tasks. **Catch-up:** on startup, process every missed Rollover in date order; keyed by date so re-running is a no-op. Must be covered by a test (e.g. "app was down for 3 days").
6. **Completion (honor system):** a Task can be marked completed → Ledger Entry for its points. Arrives via MQTT (contract below).
7. **Correction:** parent can flip a Task completed↔missed after the fact; posts compensating Ledger Entries, never edits old ones.
8. **Balance:** sum of a kid's Ledger Entries (may be negative).
9. **Parent admin UI (minimal):** list/create/edit Chores (with RRULE presets: every day / weekdays / weekly on ___), view today's Tasks, apply a Correction, view a kid's Ledger. Gauge how much effort a full admin would be.
10. **Seed data:** kids Ava and Ben. Chores: "Make bed" (each, daily, 2 pts), "Hang up backpack" (each, weekdays, 1 pt), "Feed the dogs" (rotation per_week, daily, 5 pts, penalty 2), "Take out trash" (rotation per_occurrence, weekly on Tuesday, 3 pts, due_window until_next).

## MQTT contract (identical in both spikes)

Base topic `choreops`. Discovery prefix `homeassistant`.

- Availability: `choreops/status` → `online` / `offline` (retained, offline as LWT).
- Per kid, discovery config retained at `homeassistant/sensor/choreops_<kid_slug>/config`:
  - `state_topic`: `choreops/kid/<kid_slug>/state` — state = points balance (integer)
  - `json_attributes_topic`: `choreops/kid/<kid_slug>/attributes`
  - `unique_id` `choreops_<kid_slug>`, `availability_topic` `choreops/status`, a shared `device` block "ChoreOps".
- Attributes payload (retained JSON):
  ```json
  {"kid":"ben","name":"Ben","points":42,"date":"2026-11-28",
   "tasks":[{"id":17,"chore":"Feed the dogs","points":5,"status":"open","due":"2026-11-29T03:00:00-08:00"}]}
  ```
  `status` ∈ `open` | `completed` | `missed`. Include today's tasks (open + completed) only.
- Commands (from the card via HA's `mqtt.publish` service), not retained:
  - `choreops/task/<task_id>/complete` payload `{}`
  - `choreops/task/<task_id>/uncomplete` payload `{}` (same-day undo)
- After any change, republish affected kids' state + attributes.

## Testing without Docker / a real broker

Docker may not be running and there is no local mosquitto. Use an in-process broker for tests (e.g. npm `aedes`); the Laravel spike may start a tiny node aedes script as a test fixture. If `docker info` succeeds, also build the image and measure it.

## REPORT.md (each spike writes `spikes/<name>/REPORT.md`)

Concrete, comparable answers — numbers where possible:

- **Processes:** how many long-running processes, what supervises them, what happens if one dies.
- **Footprint:** image size, idle RSS (if Docker available; else say so and estimate from local `ps`).
- **Code size:** LOC of app code (excluding vendor/node_modules/generated), LOC of tests.
- **Admin UI:** what was built, how much code, honest estimate for the full admin (chores, rotations, bounties, days off, corrections, cash-outs, ledger).
- **HA packaging:** what it takes to run alongside HA (add-on config / compose), how MQTT credentials are obtained, how parents reach the admin remotely.
- **Rollover/scheduling:** how the clock tick and catch-up are implemented; any timezone/DST gotchas found.
- **Friction log:** things that were harder than expected, with specifics.
- **Risks / unknowns** remaining.
- **Verdict from this side:** what this stack is good and bad at for this project.
