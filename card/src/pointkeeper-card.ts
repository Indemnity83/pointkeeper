// custom:pointkeeper-card — the Board on the fridge iPad. Vanilla custom element, bundled by esbuild.
// Reads sensor.pointkeeper_* attributes from `hass`; taps publish MQTT commands via HA's mqtt.publish service.
import { toBoard, type Board, type KidColumn, type TaskTile } from './board';
import { taskTap } from './commands';
import { ENTITY_PREFIX, HOUSEHOLD_ENTITY, type CardConfig, type Hass, type TaskAttributes } from './contract';

const PENDING_FALLBACK_MS = 5000;

const CSS = `
  :host { display: block; }
  ha-card, .card { display: block; padding: 12px; }
  .kids { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; }
  .kid h2 { margin: 0 0 8px; font-size: 28px; display: flex; align-items: center; gap: 8px; }
  .kid h2 .bal { margin-left: auto; font-variant-numeric: tabular-nums; color: var(--primary-text-color, #222); }
  button.task { display: flex; align-items: center; gap: 12px; width: 100%; min-height: 72px; margin: 8px 0;
    padding: 12px 16px; font: inherit; font-size: 22px; border-radius: 16px; border: 2px solid var(--divider-color, #ccc);
    background: var(--card-background-color, #fff); color: var(--primary-text-color, #222); text-align: left;
    cursor: pointer; touch-action: manipulation; -webkit-tap-highlight-color: transparent; }
  button.task .check { font-size: 32px; width: 40px; text-align: center; }
  button.task .carried { display: block; font-size: 14px; opacity: .7; }
  button.task .p { margin-left: auto; font-size: 18px; opacity: .7; }
  button.task.completed { background: var(--success-color, #43a047); color: #fff; border-color: transparent; }
  button.task.pending { opacity: .5; }
  .note { opacity: .6; font-size: 18px; padding: 16px 0; }
  .unavailable { opacity: .6; }
  .strip { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 16px; font-size: 18px; color: var(--secondary-text-color, #555); }
`;

class PointkeeperCard extends HTMLElement {
  private _hass?: Hass;
  private config: CardConfig = {};
  /** Optimistic taps waiting for the retained attributes to confirm: Task id → status when tapped. */
  private tapped = new Map<number, TaskAttributes['status']>();
  private lastKey = '';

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
    this.tapped.set(task.id, status);
    this.render();
    // Fallback: if the listener refuses or never answers, stop showing pending.
    setTimeout(() => { if (this.tapped.delete(task.id)) this.render(); }, PENDING_FALLBACK_MS);
    try {
      await this._hass.callService('mqtt', 'publish', { ...taskTap(task) });
    } catch (e) {
      this.tapped.delete(task.id);
      this.render();
      console.error('pointkeeper-card', e);
    }
  }

  private render() {
    const root = this.shadowRoot ?? this.attachShadow({ mode: 'open' });
    const board = this._hass ? toBoard(this._hass, this.config, this.tapped) : emptyBoard();
    this.forgetConfirmedTaps(board);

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
      card.append(strip(board.bounties.map((b) => `💰 ${b.name} +${b.points}`)));
    }
    if (board.rotations.length) {
      card.append(strip(board.rotations.map((r) => `🔄 ${r.chore}: ${r.current ?? 'nobody'}${r.next ? ` · ${r.next} next` : ''}`)));
    }

    const style = el('style');
    style.textContent = CSS;
    root.replaceChildren(style, card);
  }

  private renderKid(kid: KidColumn): HTMLElement {
    const col = el('div', kid.available ? 'kid' : 'kid unavailable');
    const name = el('span', 'name', kid.name);
    if (kid.color) name.style.color = kid.color;
    const h = el('h2');
    h.append(el('span', 'avatar', kid.avatar), name, el('span', 'bal', kid.balance === null ? '—' : `${kid.balance} pts`));
    col.append(h);

    if (!kid.available) col.append(el('div', 'note', 'Unavailable'));
    else if (kid.dayOff) col.append(el('div', 'note', 'Day off 🌴'));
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
    for (const id of this.tapped.keys()) if (!stillPending.has(id)) this.tapped.delete(id);
  }
}

function emptyBoard(): Board {
  return { kids: [], bounties: [], rotations: [] };
}

function strip(items: string[]): HTMLElement {
  const s = el('div', 'strip');
  for (const text of items) s.append(el('span', 'chip', text));
  return s;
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
