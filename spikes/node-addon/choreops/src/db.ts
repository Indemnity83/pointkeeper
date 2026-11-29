import { DatabaseSync } from 'node:sqlite';

export type DB = DatabaseSync;

export function openDb(path: string): DB {
  const db = new DatabaseSync(path);
  db.exec(`
    PRAGMA journal_mode = WAL;
    PRAGMA foreign_keys = ON;
    CREATE TABLE IF NOT EXISTS kids (
      id INTEGER PRIMARY KEY, slug TEXT NOT NULL UNIQUE, name TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS chores (
      id INTEGER PRIMARY KEY, name TEXT NOT NULL, points INTEGER NOT NULL,
      missed_penalty INTEGER NOT NULL DEFAULT 0, rrule TEXT NOT NULL, dtstart TEXT NOT NULL,
      due_window TEXT NOT NULL CHECK (due_window IN ('same_day','until_next')),
      assignment TEXT NOT NULL CHECK (assignment IN ('each','rotation')),
      rotation_period TEXT CHECK (rotation_period IN ('per_occurrence','per_week')),
      rotation_anchor TEXT, active INTEGER NOT NULL DEFAULT 1);
    CREATE TABLE IF NOT EXISTS chore_kids (
      chore_id INTEGER NOT NULL REFERENCES chores(id) ON DELETE CASCADE,
      kid_id INTEGER NOT NULL REFERENCES kids(id), position INTEGER NOT NULL,
      PRIMARY KEY (chore_id, kid_id));
    CREATE TABLE IF NOT EXISTS tasks (
      id INTEGER PRIMARY KEY, chore_id INTEGER NOT NULL REFERENCES chores(id),
      kid_id INTEGER NOT NULL REFERENCES kids(id), date TEXT NOT NULL,
      points INTEGER NOT NULL, missed_penalty INTEGER NOT NULL,
      due_at TEXT NOT NULL, due_ts INTEGER NOT NULL,
      status TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open','completed','missed')),
      UNIQUE (chore_id, kid_id, date));
    CREATE INDEX IF NOT EXISTS tasks_open ON tasks(status, due_ts);
    CREATE TABLE IF NOT EXISTS ledger_entries (
      id INTEGER PRIMARY KEY, kid_id INTEGER NOT NULL REFERENCES kids(id),
      task_id INTEGER REFERENCES tasks(id), points INTEGER NOT NULL,
      reason TEXT NOT NULL, created_at TEXT NOT NULL);
    CREATE TABLE IF NOT EXISTS rollovers (date TEXT PRIMARY KEY, processed_at TEXT NOT NULL);
  `);
  return db;
}

export function tx<T>(db: DB, fn: () => T): T {
  db.exec('BEGIN IMMEDIATE');
  try {
    const r = fn();
    db.exec('COMMIT');
    return r;
  } catch (e) {
    db.exec('ROLLBACK');
    throw e;
  }
}

export function seed(db: DB, startDate: string): void {
  const has = db.prepare('SELECT COUNT(*) AS n FROM kids').get() as { n: number };
  if (has.n > 0) return;
  tx(db, () => {
    const kid = db.prepare('INSERT INTO kids (slug, name) VALUES (?, ?)');
    const ava = Number(kid.run('ava', 'Ava').lastInsertRowid);
    const ben = Number(kid.run('ben', 'Ben').lastInsertRowid);
    const chore = db.prepare(`INSERT INTO chores (name, points, missed_penalty, rrule, dtstart, due_window, assignment, rotation_period, rotation_anchor)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)`);
    const ck = db.prepare('INSERT INTO chore_kids (chore_id, kid_id, position) VALUES (?, ?, ?)');
    const add = (args: [string, number, number, string, string, string, string | null], kids = [ava, ben]) => {
      const [name, pts, pen, rr, win, mode, period] = args;
      const id = Number(chore.run(name, pts, pen, rr, startDate, win, mode, period, period ? startDate : null).lastInsertRowid);
      kids.forEach((k, i) => ck.run(id, k, i));
    };
    add(['Make bed', 2, 0, 'FREQ=DAILY', 'same_day', 'each', null]);
    add(['Hang up backpack', 1, 0, 'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR', 'same_day', 'each', null]);
    add(['Feed the dogs', 5, 2, 'FREQ=DAILY', 'same_day', 'rotation', 'per_week']);
    add(['Take out trash', 3, 0, 'FREQ=WEEKLY;BYDAY=TU', 'until_next', 'rotation', 'per_occurrence']);
  });
}
