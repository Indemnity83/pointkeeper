<?php

use App\Domain\Ledger;
use App\Enums\BountyStatus;
use App\Enums\LedgerReason;
use App\Enums\ListenerConnection;
use App\Enums\TaskStatus;
use App\Models\Kid;
use App\View\Components\StatusBadge;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;

uses(RefreshDatabase::class);

it('gives each Task outcome its word, and red only to Missed', function (TaskStatus $status, string $color) {
    $badge = new StatusBadge($status);

    expect($badge->label)->toBe($status->label())
        ->and($badge->color)->toBe($color);
})->with([
    'open' => [TaskStatus::Open, 'blue'],
    'completed' => [TaskStatus::Completed, 'green'],
    'missed' => [TaskStatus::Missed, 'red'],
]);

it('gives the listener’s broker connection its word, green when connected', function (ListenerConnection $connection, string $color) {
    $badge = new StatusBadge($connection);

    expect($badge->label)->toBe($connection->label())
        ->and($badge->color)->toBe($color);
})->with([
    'connected' => [ListenerConnection::Connected, 'green'],
    'disconnected' => [ListenerConnection::Disconnected, 'orange'],
]);

it('gives each Bounty status its word, blue for Open', function (BountyStatus $status, string $color) {
    $badge = new StatusBadge($status);

    expect($badge->label)->toBe($status->label())
        ->and($badge->color)->toBe($color);
})->with([
    'open' => [BountyStatus::Open, 'blue'],
    'taken' => [BountyStatus::Taken, 'green'],
    'expired' => [BountyStatus::Expired, 'zinc'],
    'cancelled' => [BountyStatus::Cancelled, 'zinc'],
]);

it('badges a kid only while below zero or archived', function () {
    $kid = Kid::factory()->create();
    expect((new StatusBadge($kid))->label)->toBeNull();

    app(Ledger::class)->post($kid, LedgerReason::Adjustment, -3);
    expect((new StatusBadge($kid))->color)->toBe('orange');

    $kid->update(['archived_at' => now()]);
    expect((new StatusBadge($kid))->color)->toBe('zinc');
});

it('renders a badge with its word, and nothing for null', function () {
    expect(Blade::render('<x-status-badge :for="$for" data-test="the-badge" />', ['for' => TaskStatus::Completed]))
        ->toContain('data-test="the-badge"')
        ->toContain(TaskStatus::Completed->label())
        ->and(trim(Blade::render('<x-status-badge :for="null" />')))->toBe('');
});
