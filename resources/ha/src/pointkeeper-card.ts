// custom:pointkeeper-card — the Board on the fridge iPad. Vanilla custom element, bundled by esbuild.
// Reads sensor.pointkeeper_* attributes from `hass`; taps publish MQTT commands via HA's mqtt.publish service.
import { toBoard, type Board, type BountyChip, type KidColumn, type RotationChip, type TaskTile } from './board';
import { bountyClaim, taskTap } from './commands';
import { ENTITY_PREFIX, HOUSEHOLD_ENTITY, type CardConfig, type Hass, type TaskAttributes } from './contract';

const PENDING_FALLBACK_MS = 5000;
const CELEBRATION_MS = 6000;

const CSS = `
  :host { display: block; --pk-gap: 16px; --pk-radius: var(--ha-card-border-radius, 16px);
    --pk-text: var(--primary-text-color, #212121); --pk-muted: var(--secondary-text-color, #616161);
    --pk-surface: var(--card-background-color, var(--ha-card-background, #fff));
    --pk-tile: var(--secondary-background-color, #f3f4f6); --pk-line: var(--divider-color, rgba(0,0,0,.12));
    --pk-done: var(--success-color, #43a047); --pk-accent: var(--primary-color, #03a9f4);
    --pk-on-accent: var(--text-primary-color, #fff); }
  ha-card, .card { display: block; padding: var(--pk-gap); position: relative; overflow: hidden;
    color: var(--pk-text); font-family: var(--paper-font-body1_-_font-family, inherit); }
  .kids { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: var(--pk-gap); }
  .kid { min-width: 0; }
  .kid h2 { margin: 0 0 8px; font-size: 34px; line-height: 1.15; display: flex; align-items: center; gap: 10px; }
  .kid h2 .avatar { font-size: 48px; line-height: 1; }
  .kid h2 .name { font-weight: 800; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .kid h2 .bal { margin-left: auto; font-variant-numeric: tabular-nums; font-weight: 700; white-space: nowrap; }
  .kid h2 .bal small { font-size: 20px; font-weight: 500; color: var(--pk-muted); }
  .kid h2 .bal.neg { color: var(--warning-color, #f59e0b); }
  button { font: inherit; color: inherit; cursor: pointer; touch-action: manipulation;
    -webkit-tap-highlight-color: transparent; user-select: none; -webkit-user-select: none; }
  button:active { transform: scale(.98); }
  button.task { display: flex; align-items: center; gap: 12px; width: 100%; min-height: 80px; margin: 10px 0;
    padding: 12px 16px; font-size: 26px; font-weight: 600; line-height: 1.2; border-radius: var(--pk-radius);
    border: 3px solid var(--pk-line); background: var(--pk-tile); text-align: left; transition: background .2s, opacity .2s; }
  button.task .check { font-size: 36px; width: 44px; flex: none; text-align: center; }
  button.task .chore { min-width: 0; }
  button.task .carried { display: block; font-size: 17px; font-weight: 500; color: var(--pk-muted); }
  button.task .p { margin-left: auto; flex: none; font-size: 22px; font-weight: 700; color: var(--pk-muted); }
  button.task.completed { background: var(--pk-done); color: #fff; border-color: transparent; }
  button.task.completed .p, button.task.completed .carried { color: inherit; opacity: .85; }
  button.task.pending { opacity: .55; }
  button.task.pending .check { animation: pk-spin 1s linear infinite; }
  .note { color: var(--pk-muted); font-size: 24px; padding: 20px 4px; }
  .dayoff { font-size: 28px; font-weight: 600; text-align: center; padding: 28px 12px; margin: 10px 0;
    border-radius: var(--pk-radius); background: var(--pk-tile); }
  .unavailable { opacity: .6; }
  .strip { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 20px; padding-top: 16px;
    border-top: 1px solid var(--pk-line); }
  .strip h3 { margin: 0 4px 0 0; font-size: 22px; font-weight: 700; color: var(--pk-muted); }
  button.bounty { min-height: 72px; padding: 10px 20px; font-size: 24px; font-weight: 600; border-radius: 999px;
    border: 3px solid var(--pk-accent); background: var(--pk-surface); }
  button.bounty .p { font-weight: 800; color: var(--pk-accent); margin-left: 8px; }
  .rotation { font-size: 24px; padding: 10px 18px; border-radius: 999px; background: var(--pk-tile); }
  .overlay { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center;
    justify-content: center; gap: 12px; padding: var(--pk-gap); text-align: center; z-index: 1;
    background: color-mix(in srgb, var(--pk-surface) 92%, transparent); animation: pk-pop .3s ease-out; }
  .celebration { cursor: pointer; }
  .celebration .burst { font-size: 110px; animation: pk-bounce .8s ease-in-out infinite alternate; }
  .celebration .msg { font-size: 48px; font-weight: 800; }
  .claim .msg { font-size: 34px; font-weight: 700; }
  .claim .whos { display: flex; flex-wrap: wrap; justify-content: center; gap: var(--pk-gap); }
  .claim button { min-height: 88px; min-width: 160px; padding: 12px 24px; font-size: 30px; font-weight: 700;
    border-radius: var(--pk-radius); border: 3px solid var(--pk-line); background: var(--pk-tile); }
  .claim button.who .avatar { font-size: 40px; margin-right: 8px; vertical-align: middle; }
  .claim button.cancel { min-width: 0; font-size: 24px; font-weight: 500; background: none; border-color: transparent;
    color: var(--pk-muted); }
  @keyframes pk-pop { from { transform: scale(.9); opacity: 0; } to { transform: scale(1); opacity: 1; } }
  @keyframes pk-bounce { from { transform: translateY(0) rotate(-8deg); } to { transform: translateY(-18px) rotate(8deg); } }
  @keyframes pk-spin { to { transform: rotate(360deg); } }
  @media (prefers-reduced-motion: reduce) { .overlay, .celebration .burst, button.task.pending .check { animation: none; } }
`;

class PointkeeperCard extends HTMLElement {
  private _hass?: Hass;
  private config: CardConfig = {};
  /** Optimistic taps waiting for the retained attributes to confirm: Task id → status when tapped. */
  private tapped = new Map<number, TaskAttributes['status']>();
  /** Task id → its latest tap, so an earlier tap's fallback timer can't clear a later one. */
  private tapTokens = new Map<number, object>();
  private lastKey = '';
  /** Kid slug → whether they were all done at the last render; kids not yet seen can't be celebrated. */
  private wasAllDone = new Map<string, boolean>();
  /** Names of kids being celebrated right now. */
  private celebrating: string[] = [];
  private celebrationTimer?: ReturnType<typeof setTimeout>;
  /** The Bounty whose kid picker is open. */
  private claiming: BountyChip | null = null;

  static getStubConfig(): CardConfig { return {}; }

  setConfig(config: CardConfig) {
    this.config = config ?? {};
    this.lastKey = '';
    this.render();
  }

  getCardSize() { return 6; }

  set hass(hass: Hass) {
    this._hass = hass;
    // HA reassigns hass on every state change anywhere; only re-render when our entities changed.
    const key = Object.keys(hass.states)
      .filter((id) => id.startsWith(ENTITY_PREFIX) || id === HOUSEHOLD_ENTITY)
      .sort()
      .map((id) => `${id}=${JSON.stringify(hass.states[id])}`)
      .join('|');
    if (key !== this.lastKey) {
      this.lastKey = key;
      this.render();
    }
  }

  private async tap(task: TaskTile) {
    if (!this._hass || task.pending) return;
    const status = task.completed ? 'completed' : 'open';
    const token = {};
    this.tapped.set(task.id, status);
    this.tapTokens.set(task.id, token);
    this.render();
    // Fallback: if the listener refuses or never answers, stop showing pending.
    setTimeout(() => this.forgetTap(task.id, token), PENDING_FALLBACK_MS);
    try {
      await this._hass.callService('mqtt', 'publish', { ...taskTap(task) });
    } catch (e) {
      this.forgetTap(task.id, token);
      console.error('pointkeeper-card', e);
    }
  }

  /** Stops showing this tap as pending, unless the Task has been tapped again since. */
  private forgetTap(taskId: number, token: object) {
    if (this.tapTokens.get(taskId) !== token) return;
    this.tapTokens.delete(taskId);
    if (this.tapped.delete(taskId)) this.render();
  }

  private render() {
    const root = this.shadowRoot ?? this.attachShadow({ mode: 'open' });
    const board = this._hass ? toBoard(this._hass, this.config, this.tapped) : emptyBoard();
    this.forgetConfirmedTaps(board);
    this.noticeFinishedKids(board);

    const card = document.createElement(customElements.get('ha-card') ? 'ha-card' : 'div');
    card.className = 'card';
    if (this.config.title) card.setAttribute('header', this.config.title);

    const grid = el('div', 'kids');
    for (const kid of board.kids) grid.append(this.renderKid(kid));
    if (!board.kids.length) {
      grid.append(el('div', 'note', 'No sensor.pointkeeper_* entities found. Is Pointkeeper running?'));
    }
    card.append(grid);

    if (board.bounties.length) {
      const st = strip('Bounties');
      for (const b of board.bounties) {
        const btn = el('button', 'bounty');
        btn.append(el('span', 'name', `💰 ${b.name}`), el('span', 'p', `+${b.points}`));
        btn.addEventListener('click', () => { this.claiming = b; this.render(); });
        st.append(btn);
      }
      card.append(st);
    }
    if (board.rotations.length) {
      const st = strip('This week');
      for (const r of board.rotations) st.append(el('span', 'rotation', rotationLabel(r)));
      card.append(st);
    }

    if (this.claiming) {
      const open = board.bounties.find((b) => b.id === this.claiming!.id);
      if (open) card.append(this.renderClaim(open, board.kids.filter((k) => k.available)));
      else this.claiming = null;
    }
    if (this.celebrating.length) card.append(this.renderCelebration());

    const style = el('style');
    style.textContent = CSS;
    root.replaceChildren(style, card);
  }

  /** A kid who just went from having open Tasks to all done gets a celebration. */
  private noticeFinishedKids(board: Board) {
    const finished = board.kids.filter((k) => k.allDone && this.wasAllDone.get(k.slug) === false);
    this.wasAllDone = new Map(board.kids.map((k) => [k.slug, k.allDone]));
    if (!finished.length) return;
    this.celebrating = [...this.celebrating, ...finished.map((k) => k.name)];
    clearTimeout(this.celebrationTimer);
    this.celebrationTimer = setTimeout(() => this.endCelebration(), CELEBRATION_MS);
  }

  private endCelebration() {
    clearTimeout(this.celebrationTimer);
    this.celebrating = [];
    this.render();
  }

  private renderClaim(bounty: BountyChip, kids: KidColumn[]): HTMLElement {
    const c = el('div', 'overlay claim');
    c.setAttribute('role', 'dialog');
    c.append(el('div', 'msg', `Who did “${bounty.name}”? (+${bounty.points})`));
    const whos = el('div', 'whos');
    for (const k of kids) {
      const b = el('button', 'who');
      const name = el('span', 'name', k.name);
      if (k.color) name.style.color = k.color;
      b.append(el('span', 'avatar', k.avatar), name);
      b.addEventListener('click', () => this.claim(bounty, k));
      whos.append(b);
    }
    const cancel = el('button', 'cancel', 'Cancel');
    cancel.addEventListener('click', () => { this.claiming = null; this.render(); });
    c.append(whos, cancel);
    return c;
  }

  private async claim(bounty: BountyChip, kid: KidColumn) {
    this.claiming = null;
    this.render();
    if (!this._hass) return;
    try {
      await this._hass.callService('mqtt', 'publish', { ...bountyClaim(bounty.id, kid.slug) });
    } catch (e) {
      console.error('pointkeeper-card', e);
    }
  }

  private renderCelebration(): HTMLElement {
    const c = el('div', 'overlay celebration');
    c.setAttribute('role', 'status');
    const names = this.celebrating.join(' & ');
    c.append(el('div', 'burst', '🎉'), el('div', 'msg', `${names}: all done today!`), el('div', 'burst', '⭐'));
    c.addEventListener('click', () => this.endCelebration());
    return c;
  }

  private renderKid(kid: KidColumn): HTMLElement {
    const col = el('div', kid.available ? 'kid' : 'kid unavailable');
    const name = el('span', 'name', kid.name);
    if (kid.color) name.style.color = kid.color;
    const h = el('h2');
    const bal = el('span', kid.balance !== null && kid.balance < 0 ? 'bal neg' : 'bal', kid.balance === null ? '—' : String(kid.balance));
    if (kid.balance !== null) bal.append(el('small', '', ' pts'));
    h.append(el('span', 'avatar', kid.avatar), name, bal);
    col.append(h);

    if (!kid.available) col.append(el('div', 'note', 'Unavailable'));
    else if (kid.dayOff) col.append(el('div', 'dayoff', 'Day off 🌴'));
    else if (!kid.tasks.length) col.append(el('div', 'note', 'Nothing today'));

    for (const t of kid.tasks) {
      const b = el('button', ['task', t.completed && 'completed', t.pending && 'pending'].filter(Boolean).join(' '));
      const label = el('span', 'chore', t.chore);
      if (t.carried) label.append(el('span', 'carried', 'from an earlier day'));
      b.append(el('span', 'check', t.completed ? '✓' : '○'), label, el('span', 'p', `+${t.points}`));
      b.addEventListener('click', () => this.tap(t));
      col.append(b);
    }
    return col;
  }

  /** Taps whose Task now shows a different status (or has gone) are confirmed. */
  private forgetConfirmedTaps(board: Board) {
    const stillPending = new Set(board.kids.flatMap((k) => k.tasks.filter((t) => t.pending).map((t) => t.id)));
    for (const id of this.tapped.keys()) {
      if (!stillPending.has(id)) {
        this.tapped.delete(id);
        this.tapTokens.delete(id);
      }
    }
  }
}

function emptyBoard(): Board {
  return { kids: [], bounties: [], rotations: [] };
}

function strip(title: string): HTMLElement {
  const s = el('div', 'strip');
  s.append(el('h3', '', title));
  return s;
}

/** "Dogs: Ava this week · Ben next", or "Dishes: Ben now" for a per-occurrence Rotation. */
function rotationLabel(r: RotationChip): string {
  const when = r.period === 'per_week' ? 'this week' : 'now';
  return `${r.chore}: ${r.current ?? 'nobody'} ${when}${r.next ? ` · ${r.next} next` : ''}`;
}

function el(tag: string, cls = '', text?: string): HTMLElement {
  const e = document.createElement(tag);
  if (cls) e.className = cls;
  if (text !== undefined) e.textContent = text;
  return e;
}

if (!customElements.get('pointkeeper-card')) customElements.define('pointkeeper-card', PointkeeperCard);

declare global {
  interface Window { customCards?: Array<{ type: string; name: string; description: string; preview?: boolean }> }
}
window.customCards = window.customCards ?? [];
if (!window.customCards.some((c) => c.type === 'pointkeeper-card')) {
  window.customCards.push({ type: 'pointkeeper-card', name: 'Pointkeeper', description: "The kids' Board: today's chores, Bounties and Rotations" });
}
