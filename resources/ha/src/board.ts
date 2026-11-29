// Maps what HA hands the card (`hass` + card config) to a view-model the element renders.
import {
  ENTITY_PREFIX, HOUSEHOLD_ENTITY,
  type BountyAttributes, type CardConfig, type Hass, type HassEntity, type HouseholdAttributes, type KidAttributes,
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
  const kids = kidEntities(hass);
  const names = new Map(kids.map(({ slug, entity }) => [slug, entity.attributes.name]));
  const kidName = (slug: string | null): string | null => {
    if (slug === null) return null;
    const name = names.get(slug);
    return typeof name === 'string' ? name : slug;
  };
  return {
    kids: chooseKids(kids, config).map((k) => toKid(k, tapped)),
    bounties: (household.bounties ?? []).map(({ id, name, points, expires }) => ({ id, name, points, expires })),
    rotations: (household.rotations ?? []).map((r) => ({
      chore: r.chore,
      period: r.period,
      current: kidName(r.current),
      next: kidName(r.next),
    })),
  };
}

interface KidEntity {
  entityId: string;
  /** The Kid's slug, as the listener knows it. */
  slug: string;
  /** The household's kid order; a sensor without attributes sorts last. */
  order: number;
  entity: HassEntity;
}

/**
 * Every kid sensor, in the household's order (then by entity id). Its slug is the attributes' `kid`; the entity id is only a
 * fallback while the sensor is unavailable and has no attributes, because a
 * parent can rename the entity in Home Assistant.
 */
function kidEntities(hass: Hass): KidEntity[] {
  return Object.keys(hass.states)
    .filter((id) => id.startsWith(ENTITY_PREFIX) && id !== HOUSEHOLD_ENTITY)
    .sort()
    .map((entityId) => {
      const entity = hass.states[entityId]!;
      const { kid, order } = entity.attributes;
      return {
        entityId,
        entity,
        slug: typeof kid === 'string' ? kid : entityId.slice(ENTITY_PREFIX.length),
        order: typeof order === 'number' ? order : Number.POSITIVE_INFINITY,
      };
    })
    .sort((a, b) => a.order - b.order);
}

function chooseKids(kids: KidEntity[], config: CardConfig): KidEntity[] {
  if (config.kids?.length) {
    return config.kids.flatMap((slug) => kids.filter((k) => k.slug === slug));
  }
  return kids;
}

function toKid({ entityId, slug, entity }: KidEntity, tapped: Tapped): KidColumn {
  const a = entity.attributes as Partial<KidAttributes>;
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
