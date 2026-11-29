import { describe, expect, it } from 'vitest';
import { toBoard } from '../src/board';
import type { Hass, HassEntity, HouseholdAttributes, KidAttributes } from '../src/contract';

const ava: KidAttributes = {
  kid: 'ava', name: 'Ava', color: '#db2777', avatar: '🦄', order: 0, points: 12, date: '2026-11-28', day_off: false,
  tasks: [
    { id: 1, chore: 'Make bed', points: 2, status: 'completed', due: '2026-11-29T03:00:00-08:00', carried: false },
    { id: 3, chore: 'Feed the dogs', points: 5, status: 'open', due: '2026-11-29T03:00:00-08:00', carried: false },
  ],
};
const ben: KidAttributes = {
  kid: 'ben', name: 'Ben', color: '#4f46e5', avatar: '🦖', order: 1, points: -2, date: '2026-11-28', day_off: false,
  tasks: [
    { id: 9, chore: 'Take out trash', points: 3, status: 'open', due: '2026-11-28T03:00:00-08:00', carried: true },
  ],
};
const household: HouseholdAttributes = {
  date: '2026-11-28', perfect_day_bonus: 5,
  bounties: [{ id: 3, name: 'Wash the car', points: 50, expires: '2026-12-01' }],
  rotations: [{ chore: 'Feed the dogs', period: 'per_week', current: 'ava', next: 'ben' }],
};

function kidEntity(a: KidAttributes): HassEntity {
  return { state: String(a.points), attributes: { ...a } };
}

function hassWith(states: Record<string, HassEntity>): Hass {
  return { states, callService: async () => undefined };
}

const fullHass = () => hassWith({
  'sensor.pointkeeper_household': { state: '2', attributes: { ...household } },
  'sensor.pointkeeper_ben': kidEntity(ben),
  'light.kitchen': { state: 'on', attributes: {} },
  'sensor.pointkeeper_ava': kidEntity(ava),
});

describe('toBoard', () => {
  it("auto-discovers kid sensors as columns in the household's order, skipping the household sensor", () => {
    const hass = fullHass();
    hass.states['sensor.pointkeeper_ava'] = kidEntity({ ...ava, order: 2 });

    const board = toBoard(hass, {});

    expect(board.kids.map((k) => k.slug)).toEqual(['ben', 'ava']);
    expect(board.kids[1]).toMatchObject({
      entityId: 'sensor.pointkeeper_ava', name: 'Ava', color: '#db2777', avatar: '🦄', balance: 12, available: true,
    });
    expect(board.kids[0]!.balance).toBe(-2);
  });

  it('puts a kid sensor without an order (unavailable) after the ordered ones, by entity id', () => {
    const hass = fullHass();
    hass.states['sensor.pointkeeper_cam'] = { state: 'unavailable', attributes: {} };
    hass.states['sensor.pointkeeper_abe'] = { state: 'unavailable', attributes: {} };

    expect(toBoard(hass, {}).kids.map((k) => k.slug)).toEqual(['ava', 'ben', 'abe', 'cam']);
  });

  it('takes an explicit kid list from config, in that order, skipping kids HA does not know', () => {
    const board = toBoard(fullHass(), { kids: ['ben', 'zed', 'ava'] });

    expect(board.kids.map((k) => k.slug)).toEqual(['ben', 'ava']);
  });

  it("takes a kid's slug from the attributes' kid, not the entity id, so a Bounty claim names the Kid the listener knows", () => {
    const hass = fullHass();
    const maryJane = { ...ava, kid: 'mary_jane', name: 'Mary Jane' };
    delete hass.states['sensor.pointkeeper_ava'];
    hass.states['sensor.pointkeeper_mary_jane_points'] = kidEntity(maryJane);
    hass.states['sensor.pointkeeper_household']!.attributes.rotations = [
      { chore: 'Feed the dogs', period: 'per_week', current: 'mary_jane', next: 'ben' },
    ];

    const board = toBoard(hass, {});

    expect(board.kids.map((k) => k.slug)).toEqual(['mary_jane', 'ben']);
    expect(toBoard(hass, { kids: ['mary_jane'] }).kids.map((k) => k.slug)).toEqual(['mary_jane']);
    expect(board.rotations[0]).toMatchObject({ current: 'Mary Jane', next: 'Ben' });
  });

  it('shows a kid whose sensor is unavailable without a balance or Tasks', () => {
    const hass = fullHass();
    hass.states['sensor.pointkeeper_ben'] = { state: 'unavailable', attributes: { friendly_name: 'Pointkeeper ben' } };

    const ben = toBoard(hass, {}).kids[1]!;

    expect(ben).toMatchObject({ slug: 'ben', name: 'ben', available: false, balance: null, tasks: [] });
  });

  it("turns a kid's Tasks into tiles, marking completed and carried ones", () => {
    const [ava, ben] = toBoard(fullHass(), {}).kids;

    expect(ava!.tasks).toEqual([
      { id: 1, chore: 'Make bed', points: 2, completed: true, carried: false, pending: false },
      { id: 3, chore: 'Feed the dogs', points: 5, completed: false, carried: false, pending: false },
    ]);
    expect(ben!.tasks).toEqual([
      { id: 9, chore: 'Take out trash', points: 3, completed: false, carried: true, pending: false },
    ]);
  });

  it('shows a tapped Task as pending until its status changes in the attributes', () => {
    const tapped = new Map([[3, 'open' as const], [1, 'open' as const]]);

    const ava = toBoard(fullHass(), {}, tapped).kids[0]!;

    // Task 3 is still open as it was when tapped: waiting on the listener.
    expect(ava.tasks.find((t) => t.id === 3)!.pending).toBe(true);
    // Task 1 was tapped while open and is now completed: confirmed.
    expect(ava.tasks.find((t) => t.id === 1)!.pending).toBe(false);
  });

  it('shows a kid on a Day Off as off, with no Tasks', () => {
    const hass = fullHass();
    hass.states['sensor.pointkeeper_ben'] = kidEntity({ ...ben, day_off: true, tasks: [] });

    const [ava, offBen] = toBoard(hass, {}).kids;

    expect(offBen).toMatchObject({ dayOff: true, tasks: [], allDone: false });
    expect(ava!.dayOff).toBe(false);
  });

  it('marks a kid all done only when they have Tasks and every one is Completed', () => {
    const hass = fullHass();
    hass.states['sensor.pointkeeper_ava'] = kidEntity({
      ...ava, tasks: ava.tasks.map((t) => ({ ...t, status: 'completed' as const })),
    });
    hass.states['sensor.pointkeeper_ben'] = kidEntity({ ...ben, tasks: [] });

    const [doneAva, emptyBen] = toBoard(hass, {}).kids;

    expect(doneAva!.allDone).toBe(true);
    expect(emptyBen!.allDone).toBe(false);
    expect(toBoard(fullHass(), {}).kids[0]!.allDone).toBe(false);
  });

  it("lists the household's open Bounties", () => {
    expect(toBoard(fullHass(), {}).bounties).toEqual([
      { id: 3, name: 'Wash the car', points: 50, expires: '2026-12-01' },
    ]);
  });

  it("shows each Rotation's current and next kid by name, falling back to the slug", () => {
    const hass = fullHass();
    hass.states['sensor.pointkeeper_household']!.attributes.rotations = [
      { chore: 'Feed the dogs', period: 'per_week', current: 'ava', next: 'ben' },
      { chore: 'Dishes', period: 'per_occurrence', current: 'cam', next: null },
    ];

    expect(toBoard(hass, {}).rotations).toEqual([
      { chore: 'Feed the dogs', period: 'per_week', current: 'Ava', next: 'Ben' },
      { chore: 'Dishes', period: 'per_occurrence', current: 'cam', next: null },
    ]);
  });

  it('has no Bounties or Rotations without the household sensor', () => {
    const hass = fullHass();
    delete hass.states['sensor.pointkeeper_household'];

    expect(toBoard(hass, {})).toMatchObject({ bounties: [], rotations: [] });
  });

  it('is empty when HA has no Pointkeeper sensors', () => {
    const board = toBoard(hassWith({ 'light.kitchen': { state: 'on', attributes: {} } }), {});

    expect(board).toEqual({ kids: [], bounties: [], rotations: [] });
  });
});
