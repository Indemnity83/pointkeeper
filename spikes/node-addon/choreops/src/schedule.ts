// RRULE evaluation + Rotation. RRULEs are evaluated in "floating" household dates:
// each household date is represented as UTC midnight, so DST and TZ never touch the rule engine.
import rrulePkg from 'rrule';
import { addDays, daysBetween, weekStart } from './clock.ts';

const { RRule } = rrulePkg;
type RRuleT = InstanceType<typeof RRule>;

const cache = new Map<string, RRuleT>();
const floating = (date: string) => new Date(`${date}T00:00:00Z`);
const toDate = (d: Date) => d.toISOString().slice(0, 10);

export function rule(rrule: string, dtstart: string): RRuleT {
  const key = `${rrule}|${dtstart}`;
  let r = cache.get(key);
  if (!r) {
    r = new RRule({ ...RRule.parseString(rrule.replace(/^RRULE:/, '')), dtstart: floating(dtstart), tzid: undefined });
    cache.set(key, r);
  }
  return r;
}

export function occursOn(rrule: string, dtstart: string, date: string): boolean {
  const d = floating(date);
  return rule(rrule, dtstart).between(d, d, true).length > 0;
}

export function nextOccurrence(rrule: string, dtstart: string, date: string): string | null {
  const n = rule(rrule, dtstart).after(floating(date), false);
  return n ? toDate(n) : null;
}

export interface RotationSpec {
  rrule: string;
  dtstart: string;
  period: 'per_occurrence' | 'per_week';
  anchor: string;
  kidCount: number;
}

/** Index into the Rotation's ordered kid list for `date`. Computed from the anchor, never stored. */
export function rotationIndex(s: RotationSpec, date: string): number {
  let turns: number;
  if (s.period === 'per_week') {
    turns = daysBetween(weekStart(s.anchor), weekStart(date)) / 7;
  } else {
    const r = rule(s.rrule, s.dtstart);
    if (date >= s.anchor) {
      // occurrences in [anchor, date)
      turns = r.between(floating(s.anchor), floating(addDays(date, -1)), true).length;
    } else {
      turns = -r.between(floating(date), floating(addDays(s.anchor, -1)), true).length;
    }
  }
  return ((turns % s.kidCount) + s.kidCount) % s.kidCount;
}

export const PRESETS: Record<string, string> = {
  daily: 'FREQ=DAILY',
  weekdays: 'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR',
};
export const weeklyOn = (days: string[]) => `FREQ=WEEKLY;BYDAY=${days.join(',')}`;
