<?php

namespace App\View\Components;

use App\Enums\BountyStatus;
use App\Enums\ListenerConnection;
use App\Enums\TaskStatus;
use App\Models\Chore;
use App\Models\Kid;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use InvalidArgumentException;

/**
 * The one status vocabulary (docs/ui/foundations.md#color). Every badge and
 * status dot in the Parent Admin takes its word and color from here, so a
 * state is the same color everywhere and red means only Missed.
 *
 * Pass a model (Kid, Chore) or a status enum (TaskStatus, BountyStatus,
 * ListenerConnection); null renders nothing.
 * A Kid is badged only while archived or below zero. A Chore only while archived.
 */
class StatusBadge extends Component
{
    public ?string $label = null;

    public ?string $color = null;

    public function __construct(public mixed $for)
    {
        [$this->label, $this->color] = $this->describe($for);
    }

    public function render(): View
    {
        return view('components.status-badge');
    }

    /** @return array{0: ?string, 1: ?string} */
    private function describe(mixed $for): array
    {
        return match (true) {
            $for === null => [null, null],
            $for instanceof TaskStatus => [$for->label(), match ($for) {
                TaskStatus::Open => 'blue',
                TaskStatus::Completed => 'green',
                TaskStatus::Missed => 'red',
                TaskStatus::Cancelled => 'zinc',
            }],
            $for instanceof Chore => $for->archived_at !== null ? ['Archived', 'zinc'] : [null, null],
            $for instanceof BountyStatus => [$for->label(), match ($for) {
                BountyStatus::Open => 'blue',
                BountyStatus::Taken => 'green',
                BountyStatus::Expired, BountyStatus::Cancelled => 'zinc',
            }],
            $for instanceof ListenerConnection => [$for->label(), match ($for) {
                ListenerConnection::Connected => 'green',
                ListenerConnection::Disconnected => 'orange',
            }],
            $for instanceof Kid => match (true) {
                $for->archived_at !== null => ['Archived', 'zinc'],
                $for->balance() < 0 => ['Below zero', 'orange'],
                default => [null, null],
            },
            default => throw new InvalidArgumentException('x-status-badge does not know how to render '.get_debug_type($for).'.'),
        };
    }
}
