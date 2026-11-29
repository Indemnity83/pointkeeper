// Chores, Tasks, Rollover, Ledger. All the rules live here; MQTT and HTTP are thin adapters.
import { type DB, tx } from './db.ts';
import { type Household, addDays, householdDate, rolloverInstant } from './clock.ts';
import { nextOccurrence, occursOn, rotationIndex } from './schedule.ts';

export type TaskStatus = 'open' | 'completed' | 'missed';

export interface Kid { id: number; slug: string; name: string }
export interface Chore {
  id: number; name: string; points: number; missed_penalty: number; rrule: string; dtstart: string;
  due_window: 'same_day' | 'until_next'; assignment: 'each' | 'rotation';
  rotation_period: 'per_occurrence' | 'per_week' | null; rotation_anchor: string | null; active: number;
}
export interface Task {
  id: number; chore_id: number; kid_id: number; date: string; points: number; missed_penalty: number;
  due_at: string; due_ts: number; status: TaskStatus;
}
export interface ChoreInput {
  name: string; points: number; missed_penalty: number; rrule: string; due_window: Chore['due_window'];
  assignment: Chore['assignment']; rotation_period: Chore['rotation_period']; rotation_anchor: string | null;
  kid_ids: number[];
}

/** Kid ids whose published state changed. */
export type Changed = Set<number>;

export class ChoreOps {
  readonly db: DB;
  readonly household: Household;
  constructor(db: DB, household: Household) { this.db = db; this.household = household; }

  today(now = new Date()): string {
    return householdDate(this.household, now);
  }

  kids(): Kid[] {
    return this.db.prepare('SELECT * FROM kids ORDER BY id').all() as unknown as Kid[];
  }
  kid(slug: string): Kid | undefined {
    return this.db.prepare('SELECT * FROM kids WHERE slug = ?').get(slug) as unknown as Kid | undefined;
  }
  chores(): Chore[] {
    return this.db.prepare('SELECT * FROM chores ORDER BY id').all() as unknown as Chore[];
  }
  chore(id: number): Chore | undefined {
    return this.db.prepare('SELECT * FROM chores WHERE id = ?').get(id) as unknown as Chore | undefined;
  }
  choreKidIds(choreId: number): number[] {
    return (this.db.prepare('SELECT kid_id FROM chore_kids WHERE chore_id = ? ORDER BY position').all(choreId) as { kid_id: number }[])
      .map((r) => r.kid_id);
  }
  task(id: number): Task | undefined {
    return this.db.prepare('SELECT * FROM tasks WHERE id = ?').get(id) as unknown as Task | undefined;
  }

  saveChore(input: ChoreInput, id?: number): number {
    return tx(this.db, () => {
      const today = this.today();
      const cols = [input.name, input.points, input.missed_penalty, input.rrule, input.due_window, input.assignment,
        input.assignment === 'rotation' ? input.rotation_period : null,
        input.assignment === 'rotation' ? (input.rotation_anchor || today) : null];
      if (id) {
        this.db.prepare(`UPDATE chores SET name=?, points=?, missed_penalty=?, rrule=?, due_window=?, assignment=?,
          rotation_period=?, rotation_anchor=? WHERE id=?`).run(...cols, id);
        this.db.prepare('DELETE FROM chore_kids WHERE chore_id = ?').run(id);
      } else {
        id = Number(this.db.prepare(`INSERT INTO chores (name, points, missed_penalty, rrule, due_window, assignment,
          rotation_period, rotation_anchor, dtstart) VALUES (?,?,?,?,?,?,?,?,?)`).run(...cols, today).lastInsertRowid);
      }
      const ins = this.db.prepare('INSERT INTO chore_kids (chore_id, kid_id, position) VALUES (?, ?, ?)');
      input.kid_ids.forEach((k, i) => ins.run(id!, k, i));
      return id;
    });
  }

  /** Materialise Tasks for household `date`. Idempotent (UNIQUE + INSERT OR IGNORE). */
  generateTasks(date: string, changed: Changed = new Set()): Changed {
    const ins = this.db.prepare(`INSERT OR IGNORE INTO tasks (chore_id, kid_id, date, points, missed_penalty, due_at, due_ts)
      VALUES (?, ?, ?, ?, ?, ?, ?)`);
    for (const c of this.chores()) {
      if (!c.active || date < c.dtstart || !occursOn(c.rrule, c.dtstart, date)) continue;
      const kidIds = this.choreKidIds(c.id);
      if (kidIds.length === 0) continue;
      const owners = c.assignment === 'each' ? kidIds : [kidIds[rotationIndex({
        rrule: c.rrule, dtstart: c.dtstart, period: c.rotation_period ?? 'per_occurrence',
        anchor: c.rotation_anchor ?? c.dtstart, kidCount: kidIds.length,
      }, date)]];
      const closesOn = c.due_window === 'until_next' ? (nextOccurrence(c.rrule, c.dtstart, date) ?? addDays(date, 1)) : addDays(date, 1);
      const due = rolloverInstant(this.household, closesOn);
      for (const k of owners) {
        const r = ins.run(c.id, k, date, c.points, c.missed_penalty, due.toISO({ suppressMilliseconds: true })!, due.toMillis());
        if (r.changes) changed.add(k);
      }
    }
    return changed;
  }

  /** The Rollover that opens household `date`: miss expired Tasks, post penalties, generate the day. Keyed by date. */
  rollover(date: string, changed: Changed = new Set()): Changed {
    return tx(this.db, () => {
      if (this.db.prepare('SELECT 1 FROM rollovers WHERE date = ?').get(date)) return changed;
      const at = rolloverInstant(this.household, date);
      const expired = this.db.prepare("SELECT * FROM tasks WHERE status = 'open' AND due_ts <= ?").all(at.toMillis()) as unknown as Task[];
      for (const t of expired) {
        this.db.prepare("UPDATE tasks SET status = 'missed' WHERE id = ?").run(t.id);
        if (t.missed_penalty) this.post(t.kid_id, t.id, -t.missed_penalty, 'missed_penalty', at.toISO()!);
        changed.add(t.kid_id);
      }
      this.generateTasks(date, changed);
      this.db.prepare('INSERT INTO rollovers (date, processed_at) VALUES (?, ?)').run(date, new Date().toISOString());
      return changed;
    });
  }

  /** Process every Rollover not yet processed, in date order, up to the current household date. */
  catchUp(now = new Date()): Changed {
    const today = this.today(now);
    const last = (this.db.prepare('SELECT MAX(date) AS d FROM rollovers').get() as { d: string | null }).d;
    const changed: Changed = new Set();
    for (let d = last ? addDays(last, 1) : today; d <= today; d = addDays(d, 1)) this.rollover(d, changed);
    return changed;
  }

  private post(kidId: number, taskId: number | null, points: number, reason: string, at = new Date().toISOString()) {
    this.db.prepare('INSERT INTO ledger_entries (kid_id, task_id, points, reason, created_at) VALUES (?, ?, ?, ?, ?)')
      .run(kidId, taskId, points, reason, at);
  }

  /** Honor-system completion (from the card via MQTT). Only while the Task's Due Window is open. */
  complete(taskId: number, now = new Date()): number | null {
    return tx(this.db, () => {
      const t = this.task(taskId);
      if (!t || t.status !== 'open' || t.due_ts <= now.getTime()) return null;
      this.db.prepare("UPDATE tasks SET status = 'completed' WHERE id = ?").run(t.id);
      this.post(t.kid_id, t.id, t.points, 'task_earned');
      return t.kid_id;
    });
  }

  /** Same-day undo by the kid. Appends a reversing entry. */
  uncomplete(taskId: number, now = new Date()): number | null {
    return tx(this.db, () => {
      const t = this.task(taskId);
      if (!t || t.status !== 'completed' || t.due_ts <= now.getTime()) return null;
      this.db.prepare("UPDATE tasks SET status = 'open' WHERE id = ?").run(t.id);
      this.post(t.kid_id, t.id, -t.points, 'task_uncompleted');
      return t.kid_id;
    });
  }

  /**
   * Correction: parent sets a Task's outcome after the fact. Posts one compensating entry so the
   * Task's ledger sum equals what the target outcome would have produced. Never edits old entries.
   */
  correct(taskId: number, to: 'completed' | 'missed'): number | null {
    return tx(this.db, () => {
      const t = this.task(taskId);
      if (!t || t.status === to) return null;
      const target = to === 'completed' ? t.points : -t.missed_penalty;
      const { s } = this.db.prepare('SELECT COALESCE(SUM(points), 0) AS s FROM ledger_entries WHERE task_id = ?').get(t.id) as { s: number };
      this.db.prepare('UPDATE tasks SET status = ? WHERE id = ?').run(to, t.id);
      if (target - s !== 0) this.post(t.kid_id, t.id, target - s, 'correction');
      return t.kid_id;
    });
  }

  balance(kidId: number): number {
    return (this.db.prepare('SELECT COALESCE(SUM(points), 0) AS b FROM ledger_entries WHERE kid_id = ?').get(kidId) as { b: number }).b;
  }

  ledger(kidId: number) {
    return this.db.prepare(`SELECT l.*, c.name AS chore, t.date FROM ledger_entries l
      LEFT JOIN tasks t ON t.id = l.task_id LEFT JOIN chores c ON c.id = t.chore_id
      WHERE l.kid_id = ? ORDER BY l.id DESC`).all(kidId) as unknown as
      { id: number; points: number; reason: string; created_at: string; chore: string | null; date: string | null }[];
  }

  /** Today's list for a kid: today's open+completed Tasks, plus still-open until_next Tasks carried over. */
  todaysTasks(kidId: number | null, now = new Date()) {
    const today = this.today(now);
    return this.db.prepare(`SELECT t.*, c.name AS chore, k.slug AS kid_slug, k.name AS kid_name FROM tasks t
      JOIN chores c ON c.id = t.chore_id JOIN kids k ON k.id = t.kid_id
      WHERE (? IS NULL OR t.kid_id = ?) AND ((t.date = ? AND t.status IN ('open','completed')) OR (t.date < ? AND t.status = 'open'))
      ORDER BY k.id, t.status DESC, t.id`).all(kidId, kidId, today, today) as unknown as
      (Task & { chore: string; kid_slug: string; kid_name: string })[];
  }

  /** Recent Tasks of any status for the admin (Corrections). */
  recentTasks(days = 7, now = new Date()) {
    return this.db.prepare(`SELECT t.*, c.name AS chore, k.name AS kid_name FROM tasks t
      JOIN chores c ON c.id = t.chore_id JOIN kids k ON k.id = t.kid_id WHERE t.date >= ? ORDER BY t.date DESC, k.id, t.id`)
      .all(addDays(this.today(now), -days)) as unknown as (Task & { chore: string; kid_name: string })[];
  }

  /** The MQTT attributes payload (contract in SPEC.md). */
  attributes(kid: Kid, now = new Date()) {
    return {
      kid: kid.slug, name: kid.name, points: this.balance(kid.id), date: this.today(now),
      tasks: this.todaysTasks(kid.id, now).map((t) => ({ id: t.id, chore: t.chore, points: t.points, status: t.status, due: t.due_at })),
    };
  }
}
