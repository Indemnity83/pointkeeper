// Parent admin UI. Server-rendered HTML, no framework. Served through HA ingress.
import { Hono, type Context } from 'hono';
import { html } from 'hono/html';
import { getConnInfo } from '@hono/node-server/conninfo';
import { readFileSync, existsSync } from 'node:fs';
import type { ChoreOps, ChoreInput } from './domain.ts';
import { PRESETS, weeklyOn } from './schedule.ts';

const DAYS = ['SU', 'MO', 'TU', 'WE', 'TH', 'FR', 'SA'];

/** Ingress serves us under /api/hassio_ingress/<token>/; the Supervisor tells us via X-Ingress-Path. */
const base = (c: Context) => (c.req.header('X-Ingress-Path') ?? '').replace(/\/$/, '');

export function createHttp(app: ChoreOps, opts: { ingressOnly: boolean; onChange: (kidIds: Iterable<number>) => void; cardPath: string }) {
  const http = new Hono();

  if (opts.ingressOnly) {
    http.use('*', async (c, next) => {
      const ip = getConnInfo(c).remote.address?.replace(/^::ffff:/, '');
      if (ip !== '172.30.32.2') return c.text('Forbidden', 403);
      await next();
    });
  }

  const page = (c: Context, title: string, body: unknown) => c.html(html`<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>ChoreOps · ${title}</title>
<style>
body{font:15px system-ui,sans-serif;margin:0;padding:16px;max-width:900px;color:#222;background:#fafafa}
nav a{margin-right:12px} table{border-collapse:collapse;width:100%;margin:8px 0}
td,th{border-bottom:1px solid #ddd;padding:6px;text-align:left} .missed{color:#b00}.completed{color:#070}
form.inline{display:inline} label{display:block;margin:8px 0} input,select{font:inherit;padding:4px}
.who{font-size:12px;color:#666}
</style></head><body>
<nav><a href="${base(c)}/">Today</a><a href="${base(c)}/chores">Chores</a>
${app.kids().map((k) => html`<a href="${base(c)}/kids/${k.slug}">${k.name} ledger</a>`)}</nav>
<h1>${title}</h1>${body}
${c.req.header('X-Remote-User-Display-Name') ? html`<p class="who">Signed in via Home Assistant as ${c.req.header('X-Remote-User-Display-Name')}</p>` : ''}
</body></html>`);

  const redirect = (c: Context, path: string) => c.redirect(`${base(c)}${path}`, 303);

  http.get('/', (c) => {
    const tasks = app.recentTasks(3);
    return page(c, `Today (${app.today()})`, html`
      <p>${app.kids().map((k) => html`<strong>${k.name}</strong>: ${app.balance(k.id)} pts &nbsp; `)}</p>
      <table><tr><th>Date</th><th>Kid</th><th>Chore</th><th>Pts</th><th>Status</th><th>Correction</th></tr>
      ${tasks.map((t) => html`<tr><td>${t.date}</td><td>${t.kid_name}</td><td>${t.chore}</td><td>${t.points}</td>
        <td class="${t.status}">${t.status}</td><td>
        ${(['completed', 'missed'] as const).filter((s) => s !== t.status && !(s === 'missed' && t.status === 'open')).map((s) => html`
          <form class="inline" method="post" action="${base(c)}/tasks/${t.id}/correct"><input type="hidden" name="to" value="${s}">
          <button>Mark ${s}</button></form>`)}</td></tr>`)}
      </table>`);
  });

  http.post('/tasks/:id/correct', async (c) => {
    const to = (await c.req.parseBody()).to;
    if (to !== 'completed' && to !== 'missed') return c.text('bad outcome', 400);
    const kid = app.correct(Number(c.req.param('id')), to);
    if (kid !== null) opts.onChange([kid]);
    return redirect(c, '/');
  });

  http.get('/chores', (c) => page(c, 'Chores', html`
    <p><a href="${base(c)}/chores/new">+ New chore</a></p>
    <table><tr><th>Name</th><th>Pts</th><th>Penalty</th><th>Schedule</th><th>Window</th><th>Assignment</th></tr>
    ${app.chores().map((ch) => html`<tr><td><a href="${base(c)}/chores/${ch.id}">${ch.name}</a></td><td>${ch.points}</td>
      <td>${ch.missed_penalty}</td><td><code>${ch.rrule}</code></td><td>${ch.due_window}</td>
      <td>${ch.assignment}${ch.rotation_period ? ` (${ch.rotation_period}, anchor ${ch.rotation_anchor})` : ''}</td></tr>`)}
    </table>`));

  const choreForm = (c: Context, id?: number) => {
    const ch = id ? app.chore(id) : undefined;
    const kidIds = id ? app.choreKidIds(id) : app.kids().map((k) => k.id);
    const rr = ch?.rrule ?? PRESETS.daily;
    const preset = rr === PRESETS.daily ? 'daily' : rr === PRESETS.weekdays ? 'weekdays' : /^FREQ=WEEKLY;BYDAY=[A-Z,]+$/.test(rr) ? 'weekly' : 'custom';
    const sel = (a: unknown, b: unknown) => (a === b ? 'selected' : '');
    return page(c, ch ? `Edit ${ch.name}` : 'New chore', html`
    <form method="post" action="${base(c)}/chores${id ? `/${id}` : ''}">
      <label>Name <input name="name" required value="${ch?.name ?? ''}"></label>
      <label>Points <input name="points" type="number" required value="${ch?.points ?? 1}"></label>
      <label>Missed penalty <input name="missed_penalty" type="number" min="0" value="${ch?.missed_penalty ?? 0}"></label>
      <label>Schedule <select name="preset">
        <option value="daily" ${sel(preset, 'daily')}>Every day</option>
        <option value="weekdays" ${sel(preset, 'weekdays')}>Weekdays</option>
        <option value="weekly" ${sel(preset, 'weekly')}>Weekly on…</option>
        <option value="custom" ${sel(preset, 'custom')}>Custom RRULE</option></select></label>
      <div>Weekly on: ${DAYS.map((d) => html`<label style="display:inline"><input type="checkbox" name="days" value="${d}"
        ${preset === 'weekly' && rr.includes(d) ? 'checked' : ''}>${d}</label> `)}</div>
      <label>Custom RRULE <input name="rrule" size="50" value="${preset === 'custom' ? rr : ''}"></label>
      <label>Due window <select name="due_window"><option value="same_day" ${sel(ch?.due_window, 'same_day')}>Same day</option>
        <option value="until_next" ${sel(ch?.due_window, 'until_next')}>Until next occurrence</option></select></label>
      <label>Assignment <select name="assignment"><option value="each" ${sel(ch?.assignment, 'each')}>Each listed kid</option>
        <option value="rotation" ${sel(ch?.assignment, 'rotation')}>Rotation (in order below)</option></select></label>
      <label>Rotation period <select name="rotation_period"><option value="per_occurrence" ${sel(ch?.rotation_period, 'per_occurrence')}>Per occurrence</option>
        <option value="per_week" ${sel(ch?.rotation_period, 'per_week')}>Per week (Sun–Sat)</option></select></label>
      <label>Rotation anchor <input type="date" name="rotation_anchor" value="${ch?.rotation_anchor ?? ''}"></label>
      <div>Kids (order = rotation order): ${app.kids().map((k) => html`<label style="display:inline"><input type="checkbox" name="kid_ids"
        value="${k.id}" ${kidIds.includes(k.id) ? 'checked' : ''}>${k.name}</label> `)}</div>
      <p><button>Save</button></p>
    </form>`);
  };

  const parseChore = async (c: Context): Promise<ChoreInput> => {
    const b = await c.req.parseBody({ all: true });
    const arr = (v: unknown) => (v === undefined ? [] : Array.isArray(v) ? v : [v]).map(String);
    const preset = String(b.preset);
    const rrule = preset === 'weekly' ? weeklyOn(arr(b.days)) : preset === 'custom' ? String(b.rrule) : PRESETS[preset];
    return {
      name: String(b.name), points: Number(b.points), missed_penalty: Number(b.missed_penalty || 0), rrule,
      due_window: b.due_window === 'until_next' ? 'until_next' : 'same_day',
      assignment: b.assignment === 'rotation' ? 'rotation' : 'each',
      rotation_period: b.rotation_period === 'per_week' ? 'per_week' : 'per_occurrence',
      rotation_anchor: b.rotation_anchor ? String(b.rotation_anchor) : null,
      kid_ids: arr(b.kid_ids).map(Number),
    };
  };

  http.get('/chores/new', (c) => choreForm(c));
  http.get('/chores/:id', (c) => choreForm(c, Number(c.req.param('id'))));
  http.post('/chores', async (c) => { app.saveChore(await parseChore(c)); return redirect(c, '/chores'); });
  http.post('/chores/:id', async (c) => { app.saveChore(await parseChore(c), Number(c.req.param('id'))); return redirect(c, '/chores'); });

  http.get('/kids/:slug', (c) => {
    const kid = app.kid(c.req.param('slug'));
    if (!kid) return c.notFound();
    return page(c, `${kid.name}'s ledger — ${app.balance(kid.id)} pts`, html`
      <table><tr><th>When</th><th>Points</th><th>Reason</th><th>Task</th></tr>
      ${app.ledger(kid.id).map((l) => html`<tr><td>${l.created_at.slice(0, 16).replace('T', ' ')}</td><td>${l.points > 0 ? '+' : ''}${l.points}</td>
        <td>${l.reason}</td><td>${l.chore ? `${l.chore} (${l.date})` : ''}</td></tr>`)}</table>`);
  });

  // The Lovelace card bundle (see README for why this is only one distribution option).
  http.get('/choreops-card.js', (c) => existsSync(opts.cardPath)
    ? c.body(readFileSync(opts.cardPath), 200, { 'Content-Type': 'text/javascript' })
    : c.notFound());

  return http;
}
