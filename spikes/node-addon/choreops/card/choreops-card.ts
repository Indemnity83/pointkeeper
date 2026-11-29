// Lovelace custom card for the fridge iPad. Vanilla custom element; bundled by esbuild to dist/choreops-card.js.
// Reads sensor.choreops_<kid> attributes from `hass`; taps publish MQTT commands via HA's mqtt.publish service.

interface TaskAttr { id: number; chore: string; points: number; status: 'open' | 'completed' | 'missed'; due: string }
interface KidAttrs { kid: string; name: string; points: number; date: string; tasks: TaskAttr[] }
interface Hass {
  states: Record<string, { state: string; attributes: Record<string, unknown> }>;
  callService(domain: string, service: string, data: Record<string, unknown>): Promise<unknown>;
}
interface CardConfig { kids?: string[]; title?: string }

const CSS = `
  :host { display: block; }
  ha-card, .card { padding: 12px; }
  .kids { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px; }
  .kid h2 { margin: 0 0 8px; font-size: 28px; display: flex; justify-content: space-between; }
  .pts { font-variant-numeric: tabular-nums; color: var(--primary-color, #03a9f4); }
  button.task { display: flex; align-items: center; gap: 12px; width: 100%; min-height: 72px; margin: 8px 0;
    padding: 12px 16px; font-size: 22px; border-radius: 16px; border: 2px solid var(--divider-color, #ccc);
    background: var(--card-background-color, #fff); color: var(--primary-text-color, #222); text-align: left; cursor: pointer;
    touch-action: manipulation; -webkit-tap-highlight-color: transparent; }
  button.task .check { font-size: 32px; width: 40px; text-align: center; }
  button.task .p { margin-left: auto; font-size: 18px; opacity: .7; }
  button.completed { background: var(--success-color, #43a047); color: #fff; border-color: transparent; }
  button.pending { opacity: .5; }
  .empty { opacity: .6; font-size: 18px; padding: 16px 0; }
  .unavailable { opacity: .6; }
`;

class ChoreOpsCard extends HTMLElement {
  private _hass?: Hass;
  private config: CardConfig = {};
  private pending = new Set<number>(); // optimistic: tapped, waiting for retained attributes to come back
  private lastKey = '';

  setConfig(config: CardConfig) { this.config = config ?? {}; this.lastKey = ''; this.render(); }
  getCardSize() { return 6; }
  static getStubConfig() { return {}; }

  set hass(hass: Hass) {
    this._hass = hass;
    // hass is reassigned on every state change in HA; only re-render when our entities changed.
    const key = this.kidEntities().map((id) => JSON.stringify(hass.states[id])).join('|');
    if (key !== this.lastKey) { this.lastKey = key; this.pending.clear(); this.render(); }
  }

  private kidEntities(): string[] {
    if (!this._hass) return [];
    if (this.config.kids?.length) return this.config.kids.map((k) => `sensor.choreops_${k}`);
    return Object.keys(this._hass.states).filter((id) => id.startsWith('sensor.choreops_')).sort();
  }

  private async tap(task: TaskAttr) {
    if (!this._hass || this.pending.has(task.id)) return;
    this.pending.add(task.id);
    this.render();
    const action = task.status === 'completed' ? 'uncomplete' : 'complete';
    try {
      await this._hass.callService('mqtt', 'publish', { topic: `choreops/task/${task.id}/${action}`, payload: '{}' });
    } catch (e) {
      this.pending.delete(task.id);
      this.render();
      console.error('choreops-card', e);
    }
    // Safety net: if ChoreOps ignores the command (e.g. window closed), un-dim after 5s.
    setTimeout(() => { if (this.pending.delete(task.id)) this.render(); }, 5000);
  }

  private render() {
    if (!this.shadowRoot) this.attachShadow({ mode: 'open' });
    const root = this.shadowRoot!;
    const kids = this.kidEntities().map((id) => this._hass?.states[id]).filter(Boolean);
    const card = document.createElement(customElements.get('ha-card') ? 'ha-card' : 'div');
    card.className = 'card';
    if (this.config.title) card.setAttribute('header', this.config.title);
    const grid = el('div', 'kids');
    for (const s of kids) {
      const a = s!.attributes as unknown as KidAttrs;
      const col = el('div', `kid ${s!.state === 'unavailable' ? 'unavailable' : ''}`);
      const h = el('h2'); h.append(el('span', '', a.name ?? '?'), el('span', 'pts', `${s!.state} ⭐`));
      col.append(h);
      const tasks = (a.tasks ?? []).filter((t) => t.status !== 'missed');
      if (!tasks.length) col.append(el('div', 'empty', 'All clear for today'));
      for (const t of tasks) {
        const b = el('button', `task ${t.status} ${this.pending.has(t.id) ? 'pending' : ''}`) as HTMLButtonElement;
        b.append(el('span', 'check', t.status === 'completed' ? '✓' : '○'), el('span', '', t.chore), el('span', 'p', `+${t.points}`));
        b.addEventListener('click', () => this.tap(t));
        col.append(b);
      }
      grid.append(col);
    }
    if (!kids.length) grid.append(el('div', 'empty', 'No sensor.choreops_* entities found. Is the ChoreOps add-on running?'));
    card.append(grid);
    const style = el('style'); style.textContent = CSS;
    root.replaceChildren(style, card);
  }
}

function el(tag: string, cls = '', text?: string): HTMLElement {
  const e = document.createElement(tag);
  if (cls) e.className = cls;
  if (text !== undefined) e.textContent = text;
  return e;
}

customElements.define('choreops-card', ChoreOpsCard);
(window as any).customCards = (window as any).customCards || [];
(window as any).customCards.push({ type: 'choreops-card', name: 'ChoreOps', description: "Kids' chores for today" });
