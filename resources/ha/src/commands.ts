// The card's side of the MQTT command contract: what to send via HA's `mqtt.publish` service.
import { BASE_TOPIC, type MqttCommand } from './contract';

/** Tapping a Task completes it, or un-completes it if it's already Completed. */
export function taskTap(task: { id: number; completed: boolean }): MqttCommand {
  const action = task.completed ? 'uncomplete' : 'complete';
  return command(`${BASE_TOPIC}/task/${task.id}/${action}`, {});
}

export function bountyClaim(bountyId: number, kidSlug: string): MqttCommand {
  return command(`${BASE_TOPIC}/bounty/${bountyId}/complete`, { kid: kidSlug });
}

function command(topic: string, payload: object): MqttCommand {
  return { topic, payload: JSON.stringify(payload), qos: 1, retain: false };
}
