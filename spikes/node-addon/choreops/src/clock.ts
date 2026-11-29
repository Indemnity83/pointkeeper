// Household day: runs from Rollover to Rollover in the household timezone.
import { DateTime } from 'luxon';

export interface Household {
  tz: string;
  rolloverTime: string; // "HH:MM"
}

/** Instant at which household date `date` begins (the Rollover that opens it). */
export function rolloverInstant(h: Household, date: string): DateTime {
  const [hour, minute] = h.rolloverTime.split(':').map(Number);
  // If the wall time doesn't exist (DST spring-forward gap) luxon shifts it forward.
  return DateTime.fromISO(date, { zone: h.tz }).set({ hour, minute, second: 0, millisecond: 0 });
}

/** The household date containing instant `now`. Defined via rolloverInstant so DST gaps stay consistent. */
export function householdDate(h: Household, now: Date): string {
  const candidate = DateTime.fromJSDate(now, { zone: h.tz }).toISODate()!;
  return now.getTime() < rolloverInstant(h, candidate).toMillis() ? addDays(candidate, -1) : candidate;
}

export function addDays(date: string, n: number): string {
  return DateTime.fromISO(date, { zone: 'UTC' }).plus({ days: n }).toISODate()!;
}

export function daysBetween(a: string, b: string): number {
  return Math.round(DateTime.fromISO(b, { zone: 'UTC' }).diff(DateTime.fromISO(a, { zone: 'UTC' }), 'days').days);
}

/** Sunday on or before `date` (weeks start Sunday). */
export function weekStart(date: string): string {
  const d = DateTime.fromISO(date, { zone: 'UTC' });
  return d.minus({ days: d.weekday % 7 }).toISODate()!; // luxon: Mon=1..Sun=7
}
