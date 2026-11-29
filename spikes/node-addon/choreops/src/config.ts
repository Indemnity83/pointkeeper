// Runtime config: inside HA (SUPERVISOR_TOKEN present) or standalone (env vars).
import { existsSync, readFileSync } from 'node:fs';
import type { MqttConfig } from './mqtt.ts';

export interface Config {
  inAddon: boolean;
  dataDir: string;
  tz: string;
  rolloverTime: string;
  port: number;
  mqtt: MqttConfig;
}

async function supervisorMqtt(token: string): Promise<MqttConfig> {
  // `services: [mqtt:need]` in config.yaml grants this; Supervisor won't start us without a provider.
  const res = await fetch('http://supervisor/services/mqtt', { headers: { Authorization: `Bearer ${token}` } });
  if (!res.ok) throw new Error(`supervisor /services/mqtt: ${res.status} ${await res.text()}`);
  const { data } = (await res.json()) as { data: { host: string; port: number; ssl?: boolean; username?: string; password?: string } };
  return { url: `${data.ssl ? 'mqtts' : 'mqtt'}://${data.host}:${data.port}`, username: data.username, password: data.password };
}

export async function loadConfig(env = process.env): Promise<Config> {
  const token = env.SUPERVISOR_TOKEN;
  const dataDir = env.DATA_DIR ?? (existsSync('/data') ? '/data' : './data');
  const optsFile = `${dataDir}/options.json`;
  const options: { rollover_time?: string; mqtt_url?: string } = existsSync(optsFile) ? JSON.parse(readFileSync(optsFile, 'utf8')) : {};
  // An explicit mqtt_url option/env overrides the Supervisor-provided broker.
  const explicit = options.mqtt_url || env.MQTT_URL;
  const mqtt = token && !explicit
    ? await supervisorMqtt(token)
    : { url: explicit ?? 'mqtt://localhost:1883', username: env.MQTT_USERNAME, password: env.MQTT_PASSWORD };
  return {
    inAddon: Boolean(token),
    dataDir,
    tz: env.TZ || Intl.DateTimeFormat().resolvedOptions().timeZone,
    rolloverTime: options.rollover_time || env.ROLLOVER_TIME || '03:00',
    port: Number(env.PORT ?? 8099),
    mqtt,
  };
}
