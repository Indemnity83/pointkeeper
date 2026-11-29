import { test } from 'node:test';
import assert from 'node:assert/strict';
import { makeApp, tasksOn, at } from './helpers.ts';

const ledgerRows = (app: any) => app.db.prepare('SELECT * FROM ledger_entries ORDER BY id').all();

test('catch-up after 3 days of downtime processes each Rollover in order, idempotently', () => {
  const app = makeApp('2026-11-01');
  app.catchUp(at('2026-11-01T10:00')); // first boot: only today's rollover
  assert.deepEqual(app.db.prepare('SELECT date FROM rollovers').all().map((r: any) => r.date), ['2026-11-01']);

  // Kid completes one task on day 1, then the box is off until Nov 4 10:00.
  const avaDogs = tasksOn(app, '2026-11-01').find((t) => t.chore === 'Feed the dogs' && t.slug === 'ava');
  const avaBed = tasksOn(app, '2026-11-01').find((t) => t.chore === 'Make bed' && t.slug === 'ava');
  assert.equal(app.complete(avaBed.id, at('2026-11-01T18:00')), avaBed.kid_id);

  // Still before the Nov 5 rollover at 02:59
  app.catchUp(at('2026-11-05T02:59'));
  assert.deepEqual(app.db.prepare('SELECT date FROM rollovers ORDER BY date').all().map((r: any) => r.date),
    ['2026-11-01', '2026-11-02', '2026-11-03', '2026-11-04']);

  // Nov 1–3 open tasks are missed; Nov 4's are still open.
  assert.equal(tasksOn(app, '2026-11-01').find((t) => t.id === avaBed.id).status, 'completed');
  assert.equal(tasksOn(app, '2026-11-01').find((t) => t.id === avaDogs.id).status, 'missed');
  for (const d of ['2026-11-02', '2026-11-03'])
    assert.ok(tasksOn(app, d).filter((t) => t.chore !== 'Take out trash').every((t) => t.status === 'missed'), d);
  assert.ok(tasksOn(app, '2026-11-04').every((t) => t.status === 'open'));
  // until_next: Tuesday trash stays open until next Tuesday's rollover.
  assert.equal(tasksOn(app, '2026-11-03').find((t) => t.chore === 'Take out trash').status, 'open');

  // Ava owns Feed the dogs all week: 3 missed × -2, plus +2 for the bed.
  const ava = app.kid('ava')!;
  assert.equal(app.balance(ava.id), 2 - 6);
  assert.equal(app.balance(app.kid('ben')!.id), 0);

  const before = { ledger: ledgerRows(app).length, tasks: app.db.prepare('SELECT COUNT(*) n FROM tasks').get() };
  app.catchUp(at('2026-11-05T02:59'));
  app.rollover('2026-11-02'); // replaying a processed date is a no-op
  assert.equal(ledgerRows(app).length, before.ledger);
  assert.deepEqual(app.db.prepare('SELECT COUNT(*) n FROM tasks').get(), before.tasks);
});
