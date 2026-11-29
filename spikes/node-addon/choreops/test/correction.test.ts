import { test } from 'node:test';
import assert from 'node:assert/strict';
import { makeApp, tasksOn, at } from './helpers.ts';

test('Correction posts compensating entries and never edits old ones', () => {
  const app = makeApp('2026-11-01');
  app.catchUp(at('2026-11-01T10:00'));
  const dogs = tasksOn(app, '2026-11-01').find((t) => t.chore === 'Feed the dogs'); // 5 pts, penalty 2
  const kid = dogs.kid_id;
  app.complete(dogs.id, at('2026-11-01T12:00'));
  assert.equal(app.balance(kid), 5);
  const snapshot = app.db.prepare('SELECT * FROM ledger_entries ORDER BY id').all();

  app.correct(dogs.id, 'missed');           // didn't actually feed them
  assert.equal(app.balance(kid), -2);       // as if it had been missed
  app.correct(dogs.id, 'completed');        // oops, they did
  assert.equal(app.balance(kid), 5);
  assert.equal(app.correct(dogs.id, 'completed'), null); // no-op

  const rows = app.db.prepare('SELECT * FROM ledger_entries ORDER BY id').all() as any[];
  assert.deepEqual(rows.slice(0, snapshot.length), snapshot);
  assert.deepEqual(rows.slice(snapshot.length).map((r) => [r.points, r.reason]), [[-7, 'correction'], [7, 'correction']]);
});

test('Correction of a task Missed at Rollover reverses the Missed Penalty', () => {
  const app = makeApp('2026-11-01');
  app.catchUp(at('2026-11-01T10:00'));
  app.catchUp(at('2026-11-02T10:00'));
  const dogs = tasksOn(app, '2026-11-01').find((t) => t.chore === 'Feed the dogs');
  assert.equal(dogs.status, 'missed');
  assert.equal(app.balance(dogs.kid_id), -2);
  assert.equal(app.complete(dogs.id, at('2026-11-02T10:00')), null); // kid can't complete after the window
  app.correct(dogs.id, 'completed');
  assert.equal(app.balance(dogs.kid_id), 5);
});
