// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import '../src/pointkeeper-card';
import type { Hass, HouseholdAttributes, KidAttributes, TaskAttributes } from '../src/contract';

const due = '2026-11-29T03:00:00-08:00';
const task = (id: number, chore: string, status: TaskAttributes['status'] = 'open', carried = false): TaskAttributes =>
  ({ id, chore, points: 2, status, due, carried });

const kid = (slug: string, name: string, tasks: TaskAttributes[], extra: Partial<KidAttributes> = {}): KidAttributes =>
  ({ kid: slug, name, color: '#123456', avatar: '🦄', order: 0, points: 10, date: '2026-11-28', day_off: false, tasks, ...extra });

const household: HouseholdAttributes = {
  date: '2026-11-28', perfect_day_bonus: 5,
  bounties: [{ id: 3, name: 'Wash the car', points: 50, expires: '2026-12-01' }],
  rotations: [{ chore: 'Dogs', period: 'per_week', current: 'ava', next: 'ben' }],
};

type Card = HTMLElement & { hass: Hass; setConfig(c: object): void };

let card: Card;
let calls: Array<{ domain: string; service: string; data: Record<string, unknown> }>;

function hassOf(kids: KidAttributes[], hh: HouseholdAttributes = household): Hass {
  const states: Hass['states'] = { 'sensor.pointkeeper_household': { state: '0', attributes: { ...hh } } };
  for (const k of kids) states[`sensor.pointkeeper_${k.kid}`] = { state: String(k.points), attributes: structuredClone(k) as never };
  return { states, callService: async (domain, service, data) => { calls.push({ domain, service, data }); } };
}

const $ = (sel: string) => card.shadowRoot!.querySelector<HTMLElement>(sel);
const $$ = (sel: string) => [...card.shadowRoot!.querySelectorAll<HTMLElement>(sel)];
const taskButton = (chore: string) => $$('button.task').find((b) => b.textContent!.includes(chore))!;

beforeEach(() => {
  calls = [];
  card = document.createElement('pointkeeper-card') as Card;
  document.body.append(card);
  card.setConfig({});
});
afterEach(() => { card.remove(); vi.useRealTimers(); });

describe('the Board', () => {
  it('heads each kid column with avatar, name in their color, and balance', () => {
    card.hass = hassOf([kid('ava', 'Ava', [task(1, 'Make bed')]), kid('ben', 'Ben', [], { points: -2, color: '#4f46e5' })]);

    const cols = $$('.kid');
    expect(cols).toHaveLength(2);
    expect(cols[1]!.querySelector('.name')!.textContent).toBe('Ben');
    expect(cols[1]!.querySelector<HTMLElement>('.name')!.style.color).toBe('#4f46e5');
    expect(cols[1]!.querySelector('.bal')!.textContent).toContain('-2');
    expect(cols[0]!.querySelector('.avatar')!.textContent).toBe('🦄');
  });

  it('marks a below-zero balance with a warning-colored (orange) hook, never red', () => {
    card.hass = hassOf([kid('ava', 'Ava', [], { points: 4 }), kid('ben', 'Ben', [], { points: -2 })]);

    const [ava, ben] = $$('.kid .bal');
    expect(ava!.classList.contains('neg')).toBe(false);
    expect(ben!.classList.contains('neg')).toBe(true);
    const css = card.shadowRoot!.querySelector('style')!.textContent!;
    expect(css).toMatch(/\.bal\.neg\s*\{[^}]*var\(--warning-color, #[0-9a-f]{6}\)/i);
    expect(css).not.toMatch(/error-color|#db4437/i);
  });

  it('publishes a complete command when an open Task is tapped, and an uncomplete for a completed one', () => {
    card.hass = hassOf([kid('ava', 'Ava', [task(1, 'Make bed'), task(4, 'Brush teeth', 'completed')])]);

    taskButton('Make bed').click();
    taskButton('Brush teeth').click();

    expect(calls).toEqual([
      { domain: 'mqtt', service: 'publish', data: { topic: 'pointkeeper/task/1/complete', payload: '{}', qos: 1, retain: false } },
      { domain: 'mqtt', service: 'publish', data: { topic: 'pointkeeper/task/4/uncomplete', payload: '{}', qos: 1, retain: false } },
    ]);
  });

  it('shows a tapped Task as pending until the attributes confirm, or 5 s pass', () => {
    vi.useFakeTimers();
    card.hass = hassOf([kid('ava', 'Ava', [task(1, 'Make bed'), task(2, 'Dishes')])]);

    taskButton('Make bed').click();
    taskButton('Dishes').click();
    expect(taskButton('Make bed').classList).toContain('pending');

    card.hass = hassOf([kid('ava', 'Ava', [task(1, 'Make bed', 'completed'), task(2, 'Dishes')])]);
    expect(taskButton('Make bed').classList).not.toContain('pending');
    expect(taskButton('Make bed').classList).toContain('completed');
    expect(taskButton('Dishes').classList).toContain('pending');

    vi.advanceTimersByTime(5000);
    expect(taskButton('Dishes').classList).not.toContain('pending');
  });

  it("keeps a second tap on the same Task pending for its own 5 s, not the first tap's", () => {
    vi.useFakeTimers();
    card.hass = hassOf([kid('ava', 'Ava', [task(1, 'Make bed')])]);

    taskButton('Make bed').click();
    vi.advanceTimersByTime(1000);
    card.hass = hassOf([kid('ava', 'Ava', [task(1, 'Make bed', 'completed')])]);
    vi.advanceTimersByTime(2000);
    taskButton('Make bed').click(); // un-tap at 3 s

    vi.advanceTimersByTime(2500); // the first tap's 5 s are up
    expect(taskButton('Make bed').classList).toContain('pending');

    vi.advanceTimersByTime(2500); // the second tap's 5 s are up
    expect(taskButton('Make bed').classList).not.toContain('pending');
  });

  it('labels carried Tasks as from an earlier day', () => {
    card.hass = hassOf([kid('ava', 'Ava', [task(1, 'Make bed'), task(9, 'Trash', 'open', true)])]);

    expect(taskButton('Trash').textContent).toContain('from an earlier day');
    expect(taskButton('Make bed').textContent).not.toContain('earlier day');
  });

  it("celebrates when a kid's last open Task is completed, then lets it go", () => {
    vi.useFakeTimers();
    const ben = kid('ben', 'Ben', [task(5, 'Feed cat')]);
    card.hass = hassOf([kid('ava', 'Ava', [task(1, 'Make bed', 'completed'), task(2, 'Dishes')]), ben]);
    expect($('.celebration')).toBeNull();

    card.hass = hassOf([kid('ava', 'Ava', [task(1, 'Make bed', 'completed'), task(2, 'Dishes', 'completed')]), ben]);

    expect($('.celebration')!.textContent).toContain('Ava');
    vi.advanceTimersByTime(10000);
    expect($('.celebration')).toBeNull();
  });

  it('does not celebrate a kid who was already all done when the Board loaded', () => {
    card.hass = hassOf([kid('ava', 'Ava', [task(1, 'Make bed', 'completed')])]);
    card.hass = hassOf([kid('ava', 'Ava', [task(1, 'Make bed', 'completed')], { points: 11 })]);

    expect($('.celebration')).toBeNull();
  });

  it('shows each open Bounty with its Points', () => {
    card.hass = hassOf([kid('ava', 'Ava', [])]);

    expect($$('button.bounty').map((b) => b.textContent)).toEqual([expect.stringMatching(/Wash the car.*50/)]);
  });

  it('asks which kid did a tapped Bounty, then publishes the claim for that kid', () => {
    card.hass = hassOf([kid('ava', 'Ava', []), kid('ben', 'Ben', [])]);

    $('button.bounty')!.click();
    expect(calls).toEqual([]);
    const pick = $$('.claim button.who');
    expect(pick.map((b) => b.textContent)).toEqual([expect.stringContaining('Ava'), expect.stringContaining('Ben')]);

    pick[1]!.click();

    expect(calls).toEqual([{ domain: 'mqtt', service: 'publish',
      data: { topic: 'pointkeeper/bounty/3/complete', payload: '{"kid":"ben"}', qos: 1, retain: false } }]);
    expect($('.claim')).toBeNull();
  });

  it('lets the kid picker be cancelled without claiming', () => {
    card.hass = hassOf([kid('ava', 'Ava', [])]);

    $('button.bounty')!.click();
    $('.claim button.cancel')!.click();

    expect($('.claim')).toBeNull();
    expect(calls).toEqual([]);
  });

  it('keeps the kid picker open across hass updates', () => {
    card.hass = hassOf([kid('ava', 'Ava', [])]);
    $('button.bounty')!.click();

    card.hass = hassOf([kid('ava', 'Ava', [], { points: 99 })]);

    expect($('.claim')).not.toBeNull();
  });

  it('shows who is on each Rotation now and next', () => {
    card.hass = hassOf([kid('ava', 'Ava', []), kid('ben', 'Ben', [])], {
      ...household,
      rotations: [
        { chore: 'Dogs', period: 'per_week', current: 'ava', next: 'ben' },
        { chore: 'Dishes', period: 'per_occurrence', current: 'ben', next: null },
        { chore: 'Trash', period: 'per_week', current: null, next: null },
      ],
    });

    expect($$('.rotation').map((r) => r.textContent)).toEqual([
      'Dogs: Ava this week · Ben next',
      'Dishes: Ben now',
      'Trash: nobody this week',
    ]);
  });

  it('shows a kid on a Day Off instead of Tasks', () => {
    card.hass = hassOf([kid('cam', 'Cam', [], { day_off: true })]);

    expect($('.kid')!.textContent).toContain('Day off');
    expect($$('button.task')).toHaveLength(0);
  });
});
