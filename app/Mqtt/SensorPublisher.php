<?php

namespace App\Mqtt;

use App\Domain\DaysOff;
use App\Domain\HouseholdClock;
use App\Domain\TaskGenerator;
use App\Enums\AssignmentMode;
use App\Enums\BountyStatus;
use App\Enums\RotationPeriod;
use App\Enums\TaskStatus;
use App\Models\Bounty;
use App\Models\Chore;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Publishes the Kid and household sensors of the MQTT contract (spec):
 * Home Assistant discovery configs, state and attributes, all retained.
 */
class SensorPublisher implements StatePublisher
{
    public function __construct(
        private MqttGateway $mqtt,
        private HouseholdClock $clock,
        private DaysOff $daysOff,
        private TaskGenerator $generator,
    ) {}

    public function publishAll(): void
    {
        $this->publishKids(Kid::pluck('id')->all());
    }

    public function publishKids(array $kidIds): void
    {
        foreach (Kid::whereKey($kidIds)->get() as $kid) {
            $this->publishKid($kid);
        }

        $this->publishHousehold();
    }

    private function publishHousehold(): void
    {
        $today = $this->clock->today();

        $this->publishConfig('pointkeeper_household', [
            'name' => 'Household',
            'state_topic' => Topics::HOUSEHOLD_STATE,
            'json_attributes_topic' => Topics::HOUSEHOLD_ATTRIBUTES,
            'state_class' => 'measurement',
            'icon' => 'mdi:clipboard-list',
        ]);

        $openTasks = Task::showingOn($today)
            ->where('status', TaskStatus::Open)
            ->whereHas('kid', fn (Builder $query) => $query->whereNull('archived_at'))
            ->count();

        $this->mqtt->publish(Topics::HOUSEHOLD_STATE, (string) $openTasks, retain: true);
        $this->mqtt->publish(Topics::HOUSEHOLD_ATTRIBUTES, $this->json([
            'date' => $today->format('Y-m-d'),
            'perfect_day_bonus' => HouseholdSettings::current()->perfect_day_bonus,
            'bounties' => Bounty::where('status', BountyStatus::Open)->orderBy('id')->get()
                ->map(fn (Bounty $bounty) => [
                    'id' => $bounty->id,
                    'name' => $bounty->name,
                    'points' => $bounty->points,
                    'expires' => $bounty->expires_on?->format('Y-m-d'),
                ])->all(),
            'rotations' => Chore::active()->where('assignment_mode', AssignmentMode::Rotation)
                ->with('kids')->orderBy('name')->get()
                ->map(fn (Chore $chore) => $this->rotation($chore, $today))->all(),
        ]), retain: true);
    }

    /**
     * Who is up on a Rotation Chore now and after them. A `per_week` turn is
     * this week's and next week's; a `per_occurrence` turn is the Chore's
     * occurrence today (or its next one) and the one after that.
     *
     * @return array<string, string|null>
     */
    private function rotation(Chore $chore, CarbonImmutable $today): array
    {
        if ($chore->rotation_period === RotationPeriod::PerWeek) {
            [$now, $after] = [$today, $today->addWeek()];
        } else {
            $now = $chore->occursOn($today) ? $today : $chore->nextOccurrenceAfter($today);
            $after = $now ? $chore->nextOccurrenceAfter($now) : null;
        }

        return [
            'chore' => $chore->name,
            'period' => ($chore->rotation_period ?? RotationPeriod::PerOccurrence)->value,
            'current' => $now ? $this->generator->whoIsUp($chore, $now)?->slug : null,
            'next' => $after ? $this->generator->whoIsUp($chore, $after)?->slug : null,
        ];
    }

    /** An archived Kid's empty retained config removes its entity from Home Assistant. */
    private function publishKid(Kid $kid): void
    {
        if ($kid->archived_at !== null) {
            $this->mqtt->publish(Topics::sensorConfig("pointkeeper_{$kid->slug}"), '', retain: true);

            return;
        }

        $this->publishConfig("pointkeeper_{$kid->slug}", [
            'name' => "{$kid->name} points",
            'state_topic' => Topics::kidState($kid->slug),
            'json_attributes_topic' => Topics::kidAttributes($kid->slug),
            'unit_of_measurement' => 'pts',
            'state_class' => 'measurement',
            'icon' => 'mdi:star-circle',
        ]);

        $attributes = $this->kidAttributes($kid);

        $this->mqtt->publish(Topics::kidState($kid->slug), (string) $attributes['points'], retain: true);
        $this->mqtt->publish(Topics::kidAttributes($kid->slug), $this->json($attributes), retain: true);
    }

    /** @return array<string, mixed> */
    private function kidAttributes(Kid $kid): array
    {
        $today = $this->clock->today();

        $tasks = $kid->tasks()->showingOn($today)
            ->where('status', '!=', TaskStatus::Missed)
            ->with('chore')
            ->orderBy('household_date')->orderBy('id')
            ->get();

        return [
            'kid' => $kid->slug,
            'name' => $kid->name,
            'color' => $kid->color,
            'avatar' => $kid->avatar,
            'order' => $kid->sort_order,
            'points' => $kid->balance(),
            'date' => $today->format('Y-m-d'),
            'day_off' => $this->daysOff->isOff($kid, $today),
            'tasks' => $tasks->map(fn (Task $task) => [
                'id' => $task->id,
                'chore' => $task->chore->name,
                'points' => $task->points,
                'status' => $task->status->value,
                'due' => $task->due_at->setTimezone($this->clock->timezone)->toIso8601String(),
                'carried' => $task->isCarriedOn($today),
            ])->all(),
        ];
    }

    /**
     * A retained discovery config. `default_entity_id` pins the entity id
     * (`sensor.pointkeeper_*`) the Board discovers kids by, whatever the name.
     *
     * @param  array<string, mixed>  $config
     */
    private function publishConfig(string $uniqueId, array $config): void
    {
        $this->mqtt->publish(Topics::sensorConfig($uniqueId), $this->json([
            'unique_id' => $uniqueId,
            'default_entity_id' => "sensor.{$uniqueId}",
            ...$config,
            'availability_topic' => Topics::STATUS,
            'device' => ['identifiers' => ['pointkeeper'], 'name' => 'Pointkeeper', 'manufacturer' => 'Pointkeeper'],
        ]), retain: true);
    }

    /** @param  array<string, mixed>  $payload */
    private function json(array $payload): string
    {
        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
