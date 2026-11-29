import { describe, expect, it } from 'vitest';
import { bountyClaim, taskTap } from '../src/commands';

describe('commands', () => {
  it('completes an open Task and un-completes a completed one, at QoS 1, not retained', () => {
    expect(taskTap({ id: 17, completed: false })).toEqual(
      { topic: 'pointkeeper/task/17/complete', payload: '{}', qos: 1, retain: false });
    expect(taskTap({ id: 17, completed: true })).toEqual(
      { topic: 'pointkeeper/task/17/uncomplete', payload: '{}', qos: 1, retain: false });
  });

  it('claims a Bounty for the kid who did it', () => {
    expect(bountyClaim(3, 'ben')).toEqual(
      { topic: 'pointkeeper/bounty/3/complete', payload: '{"kid":"ben"}', qos: 1, retain: false });
  });
});
