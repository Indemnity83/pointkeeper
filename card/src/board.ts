// Maps what HA hands the card (`hass` + card config) to a view-model the element renders.
import {
  ENTITY_PREFIX, HOUSEHOLD_ENTITY,
  type BountyAttributes, type CardConfig, type Hass, type HouseholdAttributes, type KidAttributes,
  type RotationAttributes, type TaskAttributes,
} from './contract';

/** Task id → the status it had when tapped. A tap stays pending until the attributes show a different status. */
export type Tapped = ReadonlyMap<number, TaskAttributes['status']>;

export interface TaskTile {
  id: number;
  chore: string;
  points: number;
  completed: boolean;
  carried: boolean;
  pending: boolean;
}

export interface KidColumn {
  entityId: string;
  slug: string;
  name: string;
  color: string;
  avatar: string;
  balance: number | null;
  available: boolean;
  dayOff: boolean;
  tasks: TaskTile[];
  /** Has Tasks and every one is Completed: time to celebrate. */
  allDone: boolean;
}

export type BountyChip = BountyAttributes;

/** A Rotation with kids shown by name. */
export interface RotationChip {
  chore: string;
  period: RotationAttributes['period'];
  current: string | null;
  next: string | null;
}

export interface Board {
  kids: KidColumn[];
  bounties: BountyChip[];
  rotations: RotationChip[];
}

export function toBoard(hass: Hass, config: CardConfig, tapped: Tapped = new Map()): Board {
  const household = (hass.states[HOUSEHOLD_ENTITY]?.attributes ?? {}) as Partial<HouseholdAttributes>;
  return {
    kids: kidEntityIds(hass, config).map((id) => toKid(hass, id, tapped)),
    bounties: (household.bounties ?? []).map(({ id, name, points, expires }) => ({ id, name, points, expires })),
    rotations: (household.rotations ?? []).map((r) => ({
      chore: r.chore,
      period: r.period,
      current: kidName(hass, r.current),
      next: kidName(hass, r.next),
    })),
  };
}

function kidName(hass: Hass, slug: string | null): string | null {
  if (slug === null) return null;
  const name = hass.states[ENTITY_PREFIX + slug]?.attributes.name;
  return typeof name === 'string' ? name : slug;
}

function kidEntityIds(hass: Hass, config: CardConfig): string[] {
  if (config.kids?.length) {
    return config.kids.map((slug) => ENTITY_PREFIX + slug).filter((id) => id in hass.states);
  }
  return Object.keys(hass.states)
    .filter((id) => id.startsWith(ENTITY_PREFIX) && id !== HOUSEHOLD_ENTITY)
    .sort();
}

function toKid(hass: Hass, entityId: string, tapped: Tapped): KidColumn {
  const entity = hass.states[entityId]!;
  const a = entity.attributes as Partial<KidAttributes>;
  const slug = entityId.slice(ENTITY_PREFIX.length);
  const balance = Number.parseInt(entity.state, 10);
  const available = !Number.isNaN(balance);
  const dayOff = available && a.day_off === true;
  const tasks = available && !dayOff ? (a.tasks ?? []).map((t) => toTile(t, tapped)) : [];
  return {
    entityId,
    slug,
    name: a.name ?? slug,
    color: a.color ?? '',
    avatar: a.avatar ?? '',
    balance: available ? balance : null,
    available,
    dayOff,
    tasks,
    allDone: tasks.length > 0 && tasks.every((t) => t.completed),
  };
}

function toTile(t: TaskAttributes, tapped: Tapped): TaskTile {
  return {
    id: t.id,
    chore: t.chore,
    points: t.points,
    completed: t.status === 'completed',
    carried: t.carried === true,
    pending: tapped.get(t.id) === t.status,
  };
}
