<?php

use App\Mqtt\Topics;

it('matches a topic against a subscription filter, returning what each + stands for', function (string $filter, string $topic, ?array $levels) {
    expect(Topics::match($filter, $topic))->toBe($levels);
})->with([
    'a Task command' => [Topics::TASK_COMMANDS, 'pointkeeper/task/12/complete', ['12', 'complete']],
    'a Bounty command' => [Topics::BOUNTY_COMMANDS, 'pointkeeper/bounty/3/complete', ['3']],
    'a + never spans levels' => [Topics::TASK_COMMANDS, 'pointkeeper/task/12/complete/now', null],
    'another topic' => [Topics::BOUNTY_COMMANDS, 'pointkeeper/bounty/3/cancel', null],
]);
