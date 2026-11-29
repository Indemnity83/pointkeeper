// One process: HTTP admin + MQTT client + Rollover tick + startup catch-up.
import { mkdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { serve } from '@hono/node-server';
import { loadConfig } from './config.ts';
import { openDb, seed } from './db.ts';
import { ChoreOps } from './domain.ts';
import { MqttBridge } from './mqtt.ts';
import { createHttp } from './http.ts';

const cfg = await loadConfig();
mkdirSync(cfg.dataDir, { recursive: true });
const app = new ChoreOps(openDb(`${cfg.dataDir}/choreops.sqlite`), { tz: cfg.tz, rolloverTime: cfg.rolloverTime });
seed(app.db, app.today());

// Startup catch-up before anything is published: processes every missed Rollover in date order.
let today = app.today();
app.catchUp();
console.log(`choreops: tz=${cfg.tz} rollover=${cfg.rolloverTime} household date=${today} mqtt=${cfg.mqtt.url} addon=${cfg.inAddon}`);

const bridge = new MqttBridge(app, cfg.mqtt);
bridge.start().catch((e) => console.error(e));

// Clock tick: catch-up is idempotent and keyed by date, so a cheap 30s poll is the whole scheduler.
// Survives DST, NTP jumps and host sleep without computing timer delays.
setInterval(() => {
  app.catchUp();
  const now = app.today();
  if (now !== today) { today = now; if (bridge.client?.connected) bridge.publishAll(); }
}, 30_000).unref();

const cardPath = fileURLToPath(new URL('../dist/choreops-card.js', import.meta.url));
const http = createHttp(app, { ingressOnly: cfg.inAddon, onChange: (ids) => bridge.client?.connected && bridge.publish(ids), cardPath });
const server = serve({ fetch: http.fetch, port: cfg.port, hostname: '0.0.0.0' }, (i) => console.log(`http on :${i.port}`));

const shutdown = async () => { await bridge.stop(); server.close(); process.exit(0); };
process.on('SIGTERM', shutdown);
process.on('SIGINT', shutdown);
