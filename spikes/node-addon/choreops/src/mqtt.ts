// MQTT adapter: HA Discovery, retained state/attributes, task commands.
import mqtt, { type MqttClient } from 'mqtt';
import type { ChoreOps, Kid } from './domain.ts';

export interface MqttConfig { url: string; username?: string; password?: string }

const BASE = 'choreops';
const DISCOVERY = 'homeassistant';

export class MqttBridge {
  client!: MqttClient;
  readonly app: ChoreOps; readonly cfg: MqttConfig; readonly log: (m: string) => void;
  constructor(app: ChoreOps, cfg: MqttConfig, log: (m: string) => void = console.log) { this.app = app; this.cfg = cfg; this.log = log; }

  start(): Promise<void> {
    this.client = mqtt.connect(this.cfg.url, {
      username: this.cfg.username, password: this.cfg.password, clientId: `choreops-${process.pid}`,
      will: { topic: `${BASE}/status`, payload: Buffer.from('offline'), retain: true, qos: 1 },
      reconnectPeriod: 5000,
    });
    this.client.on('connect', () => {
      this.log(`mqtt connected ${this.cfg.url}`);
      this.client.publish(`${BASE}/status`, 'online', { retain: true, qos: 1 });
      this.client.subscribe([`${BASE}/task/+/complete`, `${BASE}/task/+/uncomplete`], { qos: 1 });
      for (const k of this.app.kids()) this.publishDiscovery(k);
      this.publishAll();
    });
    this.client.on('error', (e) => this.log(`mqtt error: ${e.message}`));
    this.client.on('message', (topic) => this.onCommand(topic));
    return new Promise((resolve) => this.client.once('connect', () => resolve()));
  }

  onCommand(topic: string) {
    const m = topic.match(/^choreops\/task\/(\d+)\/(complete|uncomplete)$/);
    if (!m) return;
    const kidId = m[2] === 'complete' ? this.app.complete(Number(m[1])) : this.app.uncomplete(Number(m[1]));
    if (kidId !== null) this.publish(new Set([kidId]));
  }

  publishDiscovery(k: Kid) {
    this.client.publish(`${DISCOVERY}/sensor/choreops_${k.slug}/config`, JSON.stringify({
      name: `${k.name} points`, unique_id: `choreops_${k.slug}`, default_entity_id: `sensor.choreops_${k.slug}`,
      state_topic: `${BASE}/kid/${k.slug}/state`, json_attributes_topic: `${BASE}/kid/${k.slug}/attributes`,
      availability_topic: `${BASE}/status`, unit_of_measurement: 'pts', state_class: 'total', icon: 'mdi:star-circle',
      device: { identifiers: ['choreops'], name: 'ChoreOps', manufacturer: 'ChoreOps' },
    }), { retain: true, qos: 1 });
  }

  publish(kidIds: Iterable<number>) {
    const ids = new Set(kidIds);
    for (const k of this.app.kids().filter((k) => ids.has(k.id))) {
      const attrs = this.app.attributes(k);
      this.client.publish(`${BASE}/kid/${k.slug}/state`, String(attrs.points), { retain: true, qos: 1 });
      this.client.publish(`${BASE}/kid/${k.slug}/attributes`, JSON.stringify(attrs), { retain: true, qos: 1 });
    }
  }

  publishAll() { this.publish(this.app.kids().map((k) => k.id)); }

  async stop() {
    await this.client.publishAsync(`${BASE}/status`, 'offline', { retain: true, qos: 1 }).catch(() => {});
    await this.client.endAsync();
  }
}
