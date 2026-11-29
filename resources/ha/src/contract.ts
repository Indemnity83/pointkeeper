// The MQTT contract as the card sees it, through Home Assistant: the single source of truth on the card side.
// Mirrors the spec's "MQTT contract" section; the listener publishes these as retained JSON attributes,
// and HA exposes them on sensor.pointkeeper_* entities.

export const ENTITY_PREFIX = 'sensor.pointkeeper_';
export const HOUSEHOLD_ENTITY = 'sensor.pointkeeper_household';
export const BASE_TOPIC = 'pointkeeper';

/** A Task on a kid's attributes: today's (open or completed) or an earlier `until_next` one still open. */
export interface TaskAttributes {
  id: number;
  chore: string;
  points: number;
  status: 'open' | 'completed';
  /** ISO 8601 instant the Task's Due Window ends. */
  due: string;
  /** True for an earlier day's `until_next` Task still open. */
  carried: boolean;
}

/** Attributes of `sensor.pointkeeper_<kid_slug>` (topic `pointkeeper/kid/<kid_slug>/attributes`). State = Points balance. */
export interface KidAttributes {
  kid: string;
  name: string;
  color: string;
  avatar: string;
  /** The household's kid order, from 0: the Board's column order. */
  order: number;
  points: number;
  /** Household date, `YYYY-MM-DD`. */
  date: string;
  day_off: boolean;
  tasks: TaskAttributes[];
}

export interface BountyAttributes {
  id: number;
  name: string;
  points: number;
  /** `YYYY-MM-DD`, or null when the Bounty never expires. */
  expires: string | null;
}

export interface RotationAttributes {
  chore: string;
  period: 'per_occurrence' | 'per_week';
  /** Kid slug currently up, or null when everyone is on a Day Off. */
  current: string | null;
  next: string | null;
}

/** Attributes of `sensor.pointkeeper_household` (topic `pointkeeper/household/attributes`). State = open Task count. */
export interface HouseholdAttributes {
  date: string;
  perfect_day_bonus: number;
  bounties: BountyAttributes[];
  rotations: RotationAttributes[];
}

/** The slice of Home Assistant's `hass` object the card uses. */
export interface HassEntity {
  entity_id?: string;
  state: string;
  attributes: Record<string, unknown>;
}

export interface Hass {
  states: Record<string, HassEntity>;
  callService(domain: string, service: string, data: Record<string, unknown>): Promise<unknown>;
}

export interface CardConfig {
  type?: string;
  /** Explicit kid slugs, in column order. Omit to auto-discover every kid sensor, in the household's order. */
  kids?: string[];
  title?: string;
}

/** An `mqtt.publish` service call: commands go out at QoS 1, never retained. */
export interface MqttCommand {
  topic: string;
  payload: string;
  qos: 1;
  retain: false;
}
