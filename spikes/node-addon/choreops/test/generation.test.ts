import { test } from 'node:test';
import assert from 'node:assert/strict';
import { makeApp, tasksOn, owner } from './helpers.ts';
import { householdDate } from '../src/clock.ts';
import { TZ, at } from './helpers.ts';

// 2026-11-01 is a Sunday (and US DST ends that morning).
test('each-chores follow their RRULE', () => {
  const app = makeApp('2026-11-01');
  app.generateTasks('2026-11-06'); // Friday
  app.generateTasks('2026-11-07'); // Saturday
  assert.deepEqual(owner(app, '2026-11-06', 'Hang up backpack'), ['ava', 'ben']);
  assert.deepEqual(owner(app, '2026-11-07', 'Hang up backpack'), []);
  assert.deepEqual(owner(app, '2026-11-07', 'Make bed'), ['ava', 'ben']);
});

test('rotation per_week flips on Sunday', () => {
  const app = makeApp('2026-11-01');
  for (const d of ['2026-11-01', '2026-11-07', '2026-11-08', '2026-11-14', '2026-11-15']) app.generateTasks(d);
  assert.deepEqual(owner(app, '2026-11-01', 'Feed the dogs'), ['ava']);
  assert.deepEqual(owner(app, '2026-11-07', 'Feed the dogs'), ['ava']);
  assert.deepEqual(owner(app, '2026-11-08', 'Feed the dogs'), ['ben']);
  assert.deepEqual(owner(app, '2026-11-14', 'Feed the dogs'), ['ben']);
  assert.deepEqual(owner(app, '2026-11-15', 'Feed the dogs'), ['ava']);
});

test('rotation per_occurrence advances each Tuesday; until_next due window', () => {
  const app = makeApp('2026-11-01');
  for (const d of ['2026-11-03', '2026-11-04', '2026-11-10', '2026-11-17']) app.generateTasks(d);
  assert.deepEqual(owner(app, '2026-11-03', 'Take out trash'), ['ava']);
  assert.deepEqual(owner(app, '2026-11-04', 'Take out trash'), []);
  assert.deepEqual(owner(app, '2026-11-10', 'Take out trash'), ['ben']);
  assert.deepEqual(owner(app, '2026-11-17', 'Take out trash'), ['ava']);
  const trash = tasksOn(app, '2026-11-03').find((t) => t.chore === 'Take out trash');
  assert.equal(trash.due_at, '2026-11-10T03:00:00-08:00');
});

test('generation is idempotent', () => {
  const app = makeApp('2026-11-01');
  app.generateTasks('2026-11-03');
  const n = tasksOn(app, '2026-11-03').length;
  app.generateTasks('2026-11-03');
  assert.equal(tasksOn(app, '2026-11-03').length, n);
  assert.equal(n, 6); // bed x2, backpack x2, dogs x1, trash x1
});

test('household date and DST: Oct 31 household day is 25h and ends 03:00 PST', () => {
  const app = makeApp('2026-10-31');
  app.generateTasks('2026-10-31');
  assert.equal(tasksOn(app, '2026-10-31')[0].due_at, '2026-11-01T03:00:00-08:00');
  const h = { tz: TZ, rolloverTime: '03:00' };
  assert.equal(householdDate(h, at('2026-11-01T02:59')), '2026-10-31');
  assert.equal(householdDate(h, at('2026-11-01T03:00')), '2026-11-01');
  // spring-forward: 02:30 doesn't exist on 2027-03-14; luxon shifts it to 03:30 and householdDate agrees.
  const h2 = { tz: TZ, rolloverTime: '02:30' };
  assert.equal(householdDate(h2, at('2027-03-14T03:15')), '2027-03-13');
  assert.equal(householdDate(h2, at('2027-03-14T03:31')), '2027-03-14');
});
