import { DateTime } from 'luxon';
import { openDb, seed } from '../src/db.ts';
import { ChoreOps } from '../src/domain.ts';

export const TZ = 'America/Los_Angeles';
export const at = (local: string) => DateTime.fromISO(local, { zone: TZ }).toJSDate();

export function makeApp(startDate: string) {
  const app = new ChoreOps(openDb(':memory:'), { tz: TZ, rolloverTime: '03:00' });
  seed(app.db, startDate);
  return app;
}

export function tasksOn(app: ChoreOps, date: string) {
  return app.db.prepare(`SELECT t.*, c.name AS chore, k.slug FROM tasks t JOIN chores c ON c.id=t.chore_id
    JOIN kids k ON k.id=t.kid_id WHERE t.date = ? ORDER BY t.id`).all(date) as any[];
}
export const owner = (app: ChoreOps, date: string, chore: string) =>
  tasksOn(app, date).filter((t) => t.chore === chore).map((t) => t.slug);
