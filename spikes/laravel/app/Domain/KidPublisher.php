<?php

namespace App\Domain;

use App\Enums\TaskStatus;
use App\Models\Kid;
use App\Models\Task;
use App\Mqtt\MqttGateway;

/** Publishes HA MQTT Discovery config + state + attributes per kid. */
class KidPublisher
{
    public function __construct(private HouseholdClock $clock, private MqttGateway $mqtt) {}

    public function publishAll(): void
    {
        $this->mqtt->publish($this->base().'/status', 'online', true);
        Kid::all()->each(function (Kid $kid) {
            $this->publishDiscovery($kid);
            $this->publishKid($kid);
        });
    }

    public function publishDiscovery(Kid $kid): void
    {
        $id = 'choreops_'.$kid->slug;
        $this->mqtt->publish(config('choreops.mqtt.discovery_prefix')."/sensor/{$id}/config", json_encode([
            'name' => "{$kid->name} points",
            'unique_id' => $id,
            'object_id' => $id,
            'state_topic' => $this->base()."/kid/{$kid->slug}/state",
            'json_attributes_topic' => $this->base()."/kid/{$kid->slug}/attributes",
            'availability_topic' => $this->base().'/status',
            'unit_of_measurement' => 'pts',
            'state_class' => 'measurement',
            'icon' => 'mdi:star-circle',
            'device' => ['identifiers' => ['choreops'], 'name' => 'ChoreOps', 'manufacturer' => 'ChoreOps'],
        ]), true);
    }

    public function publishKid(Kid $kid): void
    {
        $attributes = $this->attributes($kid);
        $this->mqtt->publish($this->base()."/kid/{$kid->slug}/state", (string) $attributes['points'], true);
        $this->mqtt->publish($this->base()."/kid/{$kid->slug}/attributes", json_encode($attributes), true);
    }

    public function attributes(Kid $kid): array
    {
        $today = $this->clock->today();
        // Today's Tasks (open + completed), plus until_next Tasks from earlier days still in their Due Window.
        $tasks = Task::with('chore')->where('kid_id', $kid->id)
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->whereDate('household_date', $today)->where('status', '!=', TaskStatus::Missed))
                ->orWhere(fn ($q) => $q->whereDate('household_date', '<', $today)->where('status', TaskStatus::Open)))
            ->orderBy('household_date')->orderBy('id')->get();

        return [
            'kid' => $kid->slug,
            'name' => $kid->name,
            'points' => $kid->balance(),
            'date' => $today->format('Y-m-d'),
            'tasks' => $tasks->map(fn (Task $t) => [
                'id' => $t->id,
                'chore' => $t->chore->name,
                'points' => $t->chore->points,
                'status' => $t->status->value,
                'due' => $t->due_at?->setTimezone($this->clock->timezone)->toIso8601String(),
            ])->all(),
        ];
    }

    private function base(): string
    {
        return config('choreops.mqtt.base_topic');
    }
}
