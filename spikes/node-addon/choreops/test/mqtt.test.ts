import { test } from 'node:test';
import assert from 'node:assert/strict';
import { createServer, type AddressInfo } from 'node:net';
import { Aedes } from 'aedes';
import mqtt from 'mqtt';
import { makeApp, TZ } from './helpers.ts';
import { householdDate } from '../src/clock.ts';
import { MqttBridge } from '../src/mqtt.ts';

test('completion over MQTT -> Ledger Entry -> republished retained attributes', { timeout: 10000 }, async () => {
  const broker = await Aedes.createBroker();
  const server = createServer(broker.handle);
  await new Promise<void>((r) => server.listen(0, r));
  const url = `mqtt://127.0.0.1:${(server.address() as AddressInfo).port}`;

  const app = makeApp(householdDate({ tz: TZ, rolloverTime: '03:00' }, new Date()));
  app.catchUp();
  const bridge = new MqttBridge(app, { url }, () => {});
  await bridge.start();

  // A late subscriber (like HA after a restart) sees retained discovery + attributes.
  const ha = await mqtt.connectAsync(url);
  const seen = new Map<string, string>();
  const waiters: (() => void)[] = [];
  ha.on('message', (t, p) => { seen.set(t, p.toString()); waiters.forEach((w) => w()); });
  await ha.subscribeAsync(['homeassistant/sensor/+/config', 'choreops/#']);
  const waitFor = (pred: () => boolean) => new Promise<void>((resolve, reject) => {
    const to = setTimeout(() => reject(new Error('timeout')), 3000);
    const check = () => { if (pred()) { clearTimeout(to); resolve(); } };
    waiters.push(check); check();
  });

  await waitFor(() => seen.has('choreops/kid/ben/attributes') && seen.has('homeassistant/sensor/choreops_ben/config'));
  assert.equal(seen.get('choreops/status'), 'online');
  const config = JSON.parse(seen.get('homeassistant/sensor/choreops_ben/config')!);
  assert.equal(config.unique_id, 'choreops_ben');
  assert.equal(config.json_attributes_topic, 'choreops/kid/ben/attributes');
  assert.equal(config.availability_topic, 'choreops/status');

  const attrs = JSON.parse(seen.get('choreops/kid/ben/attributes')!);
  assert.equal(attrs.points, 0);
  const bed = attrs.tasks.find((t: any) => t.chore === 'Make bed');
  assert.equal(bed.status, 'open');

  // What the Lovelace card does via hass.callService('mqtt','publish', ...)
  await ha.publishAsync(`choreops/task/${bed.id}/complete`, '{}');
  await waitFor(() => JSON.parse(seen.get('choreops/kid/ben/attributes')!).points === 2);
  const after = JSON.parse(seen.get('choreops/kid/ben/attributes')!);
  assert.equal(after.tasks.find((t: any) => t.id === bed.id).status, 'completed');
  assert.equal(seen.get('choreops/kid/ben/state'), '2');
  const ledger = app.ledger(app.kid('ben')!.id);
  assert.deepEqual(ledger.map((l) => [l.points, l.reason]), [[2, 'task_earned']]);

  // Same-day undo
  await ha.publishAsync(`choreops/task/${bed.id}/uncomplete`, '{}');
  await waitFor(() => seen.get('choreops/kid/ben/state') === '0');

  await bridge.stop();
  await ha.endAsync();
  await new Promise<void>((r) => broker.close(() => r()));
  server.close();
});
