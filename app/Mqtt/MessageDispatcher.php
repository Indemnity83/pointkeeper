<?php

namespace App\Mqtt;

use App\Domain\Bounties;
use App\Domain\TaskOutcomeRefused;
use App\Domain\TaskOutcomes;
use App\Models\Bounty;
use App\Models\Kid;
use App\Models\Task;
use Illuminate\Support\Facades\Log;

/**
 * Routes each message the listener receives. Home Assistant's birth message
 * republishes everything; the card's Task and Bounty commands become domain
 * actions, after which the affected Kid and the household are republished.
 * A malformed, unknown or refused command is logged and ignored: the card
 * reconciles from the retained attributes. Redelivery (QoS 1) is harmless
 * because every domain action is idempotent.
 */
class MessageDispatcher
{
    public function __construct(private TaskOutcomes $outcomes, private Bounties $bounties) {}

    public function dispatch(string $topic, string $message): void
    {
        if ($topic === Topics::HA_STATUS) {
            if ($message === 'online') {
                app(StatePublisher::class)->publishAll();
            }

            return;
        }

        $task = Topics::match(Topics::TASK_COMMANDS, $topic);
        $bounty = Topics::match(Topics::BOUNTY_COMMANDS, $topic);

        $refusal = match (true) {
            $task !== null && ctype_digit($task[0]) && in_array($task[1], ['complete', 'uncomplete'], true) => $this->taskCommand((int) $task[0], $task[1]),
            $bounty !== null && ctype_digit($bounty[0]) => $this->bountyCommand((int) $bounty[0], $message),
            default => 'unknown command',
        };

        if ($refusal !== null) {
            Log::info("MQTT command ignored: {$topic}: {$refusal}", ['payload' => $message]);
        }
    }

    /** Completes or un-completes the Task; returns why it was refused, or null. */
    private function taskCommand(int $taskId, string $action): ?string
    {
        $task = Task::find($taskId);

        if ($task === null) {
            return 'no such Task';
        }

        try {
            $action === 'complete' ? $this->outcomes->complete($task) : $this->outcomes->uncomplete($task);
        } catch (TaskOutcomeRefused $e) {
            return $e->getMessage();
        }

        app(StatePublisher::class)->publishKids([$task->kid_id]);

        return null;
    }

    /** Gives the Bounty to the Kid the payload names; returns why it was refused, or null. */
    private function bountyCommand(int $bountyId, string $message): ?string
    {
        $slug = json_decode($message, true)['kid'] ?? null;

        if (! is_string($slug)) {
            return 'payload names no kid';
        }

        $bounty = Bounty::find($bountyId);
        $kid = Kid::query()->whereNull('archived_at')->firstWhere('slug', $slug);

        if ($bounty === null || $kid === null) {
            return 'no such Bounty or Kid';
        }

        if (! $this->bounties->complete($bounty, $kid)) {
            return "Bounty is {$bounty->status->value}";
        }

        app(StatePublisher::class)->publishKids([$kid->id]);

        return null;
    }
}
