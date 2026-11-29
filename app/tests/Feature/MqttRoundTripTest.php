<?php

/*
 * The listener as Home Assistant sees it: a real `php artisan mqtt:listen`
 * subprocess against a real broker (the aedes fixture), sharing a file-backed
 * SQLite database. Every wait has a deadline and every process a timeout, so
 * a hung client fails the test instead of stalling the suite.
 */

use App\Domain\HouseholdClock;
use App\Enums\BountyStatus;
use App\Enums\TaskStatus;
use App\Models\Bounty;
use App\Models\Kid;
use App\Models\Task;
use App\Mqtt\ClientFactory;
use App\Mqtt\Topics;
use Illuminate\Support\Facades\DB;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->startBroker = function (int $port = 0): Process {
        $broker = new Process(['node', base_path('tests/Fixtures/broker.mjs'), (string) $port]);
        $broker->setTimeout(120);
        $broker->start();
        $broker->waitUntil(fn ($type, $out) => str_contains($out, 'READY'));
        $this->port = (int) explode(' ', trim($broker->getOutput()))[1];

        return $broker;
    };
    $this->broker = ($this->startBroker)();

    $this->db = storage_path('framework/testing/mqtt-'.getmypid().'.sqlite');
    $this->heartbeatFile = storage_path('framework/testing/mqtt-'.getmypid().'.heartbeat');
    $this->connectedFile = storage_path('framework/testing/mqtt-'.getmypid().'.connected');
    @mkdir(dirname($this->db), recursive: true);
    @unlink($this->db);
    @unlink($this->heartbeatFile);
    @unlink($this->connectedFile);
    touch($this->db);

    $this->env = fn (array $extra = []) => [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'sqlite',
        'DB_DATABASE' => $this->db,
        'LOG_CHANNEL' => 'stderr',
        'LOG_LEVEL' => 'debug',
        'MQTT_HOST' => '127.0.0.1',
        'MQTT_PORT' => (string) $this->port,
        'POINTKEEPER_TICK_SECONDS' => '1',
        'POINTKEEPER_RECONNECT_MAX_SECONDS' => '1',
        'POINTKEEPER_HEARTBEAT_FILE' => $this->heartbeatFile,
        'POINTKEEPER_CONNECTED_FILE' => $this->connectedFile,
        ...$extra,
    ];
    (new Process(['php', 'artisan', 'migrate', '--force'], base_path(), ($this->env)()))->setTimeout(60)->mustRun();

    $this->startListener = function (array $env = []): Process {
        $listener = new Process(['php', 'artisan', 'mqtt:listen'], base_path(), ($this->env)($env));
        $listener->setTimeout(60);
        $listener->start();

        return $listener;
    };

    $this->listener = null;
    $this->seen = [];
    $this->connectHa = function () {
        $this->ha = new MqttClient('127.0.0.1', $this->port, 'test-ha-'.getmypid());
        $this->ha->connect((new ConnectionSettings)->setConnectTimeout(2)->setSocketTimeout(2), true);
        $this->ha->subscribe('pointkeeper/#', function (string $topic, string $message) {
            $this->seen[$topic] = $message;
        }, MqttClient::QOS_AT_LEAST_ONCE);
    };
    ($this->connectHa)();

    $this->waitFor = function (callable $until, float $timeout = 10.0) {
        $deadline = microtime(true) + $timeout;
        while (microtime(true) < $deadline) {
            $this->ha?->loopOnce(microtime(true), true);
            if ($until($this->seen)) {
                expect(true)->toBeTrue();

                return;
            }
            usleep(20_000);
        }
        throw new RuntimeException('Timed out. Seen: '.json_encode($this->seen)
            ."\nListener: ".$this->listener?->getOutput().$this->listener?->getErrorOutput());
    };
});

afterEach(function () {
    try {
        $this->ha?->disconnect();
    } catch (Throwable) {
    }
    $this->listener?->stop(2, SIGKILL);
    $this->broker?->stop(1);
    @unlink($this->db);
    @unlink($this->heartbeatFile);
    @unlink($this->connectedFile);
});

/** Subscribes Home Assistant afresh, so it sees only what the broker retained. */
function reconnectHa(): void
{
    test()->ha->disconnect();
    test()->seen = [];
    (test()->connectHa)();
}

it('publishes online, retained, once connected', function () {
    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'online');

    reconnectHa();

    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'online');
});

it('publishes every sensor, retained, on connect and again on Home Assistant’s birth message', function () {
    (new PDO("sqlite:{$this->db}"))->exec("insert into kids (name, slug, color, avatar, sort_order, created_at, updated_at)
        values ('Ben', 'ben', '#4f46e5', '🦖', 0, datetime('now'), datetime('now'))");
    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($seen) => isset($seen['pointkeeper/kid/ben/attributes'], $seen[Topics::HOUSEHOLD_ATTRIBUTES]));

    reconnectHa();
    ($this->waitFor)(fn ($seen) => ($seen['pointkeeper/kid/ben/state'] ?? null) === '0');

    $this->seen = [];
    $this->ha->publish(Topics::HA_STATUS, 'online', MqttClient::QOS_AT_LEAST_ONCE);
    ($this->waitFor)(fn ($seen) => (json_decode($seen['pointkeeper/kid/ben/attributes'] ?? 'null', true)['kid'] ?? null) === 'ben');
});

it('goes offline through its LWT when the listener is killed', function () {
    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'online');

    $this->listener->signal(SIGKILL);

    ($this->waitFor)(fn ($seen) => $seen[Topics::STATUS] === 'offline');
    reconnectHa();
    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'offline');
});

it('says offline, retained, and exits cleanly on SIGTERM', function () {
    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'online');

    $this->listener->signal(SIGTERM);

    ($this->waitFor)(fn ($seen) => $seen[Topics::STATUS] === 'offline');
    ($this->waitFor)(fn () => ! $this->listener->isRunning());
    expect($this->listener->getExitCode())->toBe(0);
    reconnectHa();
    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'offline');
});

it('receives a command published while it was down once it restarts, through its persistent session', function () {
    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'online');
    $this->listener->signal(SIGTERM);
    ($this->waitFor)(fn ($seen) => $seen[Topics::STATUS] === 'offline' && ! $this->listener->isRunning());

    $this->ha->publish('pointkeeper/task/17/complete', '{}', MqttClient::QOS_AT_LEAST_ONCE);
    $this->listener = ($this->startListener)();

    ($this->waitFor)(fn () => str_contains($this->listener->getErrorOutput(), 'pointkeeper/task/17/complete'));
});

it('takes card commands at QoS 1 while connected', function (string $topic) {
    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'online');

    $this->ha->publish($topic, '{"kid":"ben"}', MqttClient::QOS_AT_LEAST_ONCE);

    ($this->waitFor)(fn () => str_contains($this->listener->getErrorOutput(), $topic));
})->with([
    'a Task command' => 'pointkeeper/task/17/uncomplete',
    'a Bounty command' => 'pointkeeper/bounty/3/complete',
]);

it('keeps ticking while the broker is down and reconnects when it is back', function () {
    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'online');
    $port = $this->port;

    $this->ha = null;
    $this->broker->stop(1);
    clearstatcache();
    $beatBefore = filemtime($this->heartbeatFile);

    ($this->waitFor)(function () use ($beatBefore) {
        clearstatcache();

        return filemtime($this->heartbeatFile) > $beatBefore;
    });
    expect($this->listener->isRunning())->toBeTrue();

    $this->broker = ($this->startBroker)($port);
    ($this->connectHa)();

    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'online');
});

it('marks itself connected for the healthcheck only while it holds the broker connection', function () {
    $connected = function () {
        clearstatcache();

        return file_exists($this->connectedFile);
    };

    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'online');
    expect($connected())->toBeTrue();
    $port = $this->port;

    $this->ha = null;
    $this->broker->stop(1);

    ($this->waitFor)(fn () => ! $connected());
    expect(file_exists($this->heartbeatFile))->toBeTrue();

    $this->broker = ($this->startBroker)($port);

    ($this->waitFor)(fn () => $connected());
});

it('exits cleanly once over its memory limit, for Docker to restart it', function () {
    $this->listener = ($this->startListener)(['POINTKEEPER_LISTENER_MEMORY_MB' => '1']);

    ($this->waitFor)(fn () => ! $this->listener->isRunning());
    expect($this->listener->getExitCode())->toBe(0);
});

it('connects anonymously when the broker credentials are blank, as compose passes them unset', function () {
    config(['mqtt.host' => '127.0.0.1', 'mqtt.port' => $this->port, 'mqtt.username' => '', 'mqtt.password' => '']);

    $client = app(ClientFactory::class)->oneShot();

    expect($client->isConnected())->toBeTrue();
    $client->disconnect();
});

/** Points this test process's Eloquent at the listener's database file. */
function shareListenerDatabase(): void
{
    config(['database.connections.sqlite.database' => test()->db]);
    DB::purge('sqlite');
}

it('completes a Task from the card’s command and republishes it as completed, retained', function () {
    shareListenerDatabase();
    $clock = app(HouseholdClock::class);
    $task = Task::factory()->create([
        'kid_id' => Kid::factory()->create(['name' => 'Ben'])->id,
        'household_date' => $clock->today(),
        'due_at' => $clock->rolloverInstant($clock->today()->addDay()),
        'points' => 5,
    ]);
    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($seen) => isset($seen['pointkeeper/kid/ben/attributes']));

    $this->ha->publish("pointkeeper/task/{$task->id}/complete", '{}', MqttClient::QOS_AT_LEAST_ONCE);

    ($this->waitFor)(fn ($seen) => (json_decode($seen['pointkeeper/kid/ben/attributes'], true)['tasks'][0]['status'] ?? null) === 'completed');
    expect((int) $task->ledgerEntries()->sum('points'))->toBe(5);
    reconnectHa();
    ($this->waitFor)(fn ($seen) => ($seen['pointkeeper/kid/ben/state'] ?? null) === '5'
        && (json_decode($seen['pointkeeper/kid/ben/attributes'] ?? 'null', true)['tasks'][0]['status'] ?? null) === 'completed');
});

it('refuses to un-complete a Task after its Rollover, from the card’s command', function () {
    shareListenerDatabase();
    $clock = app(HouseholdClock::class);
    $task = Task::factory()->create([
        'household_date' => $clock->today()->subDay(),
        'due_at' => $clock->rolloverInstant($clock->today()),
        'status' => TaskStatus::Completed,
        'completed_at' => now()->subDay(),
    ]);
    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($seen) => ($seen[Topics::STATUS] ?? null) === 'online');

    $this->ha->publish("pointkeeper/task/{$task->id}/uncomplete", '{}', MqttClient::QOS_AT_LEAST_ONCE);

    ($this->waitFor)(fn () => str_contains($this->listener->getErrorOutput(), "MQTT command ignored: pointkeeper/task/{$task->id}/uncomplete"));
    expect($task->refresh()->status)->toBe(TaskStatus::Completed);
});

it('gives a Bounty two Kids claim from the card to exactly one of them', function () {
    shareListenerDatabase();
    $ben = Kid::factory()->create(['name' => 'Ben']);
    $ava = Kid::factory()->create(['name' => 'Ava']);
    $bounty = Bounty::factory()->create(['points' => 50]);
    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($seen) => count(json_decode($seen[Topics::HOUSEHOLD_ATTRIBUTES] ?? '{}', true)['bounties'] ?? []) === 1);

    $this->ha->publish("pointkeeper/bounty/{$bounty->id}/complete", '{"kid":"ben"}', MqttClient::QOS_AT_LEAST_ONCE);
    $this->ha->publish("pointkeeper/bounty/{$bounty->id}/complete", '{"kid":"ava"}', MqttClient::QOS_AT_LEAST_ONCE);

    ($this->waitFor)(fn () => str_contains($this->listener->getErrorOutput(), "MQTT command ignored: pointkeeper/bounty/{$bounty->id}/complete"));
    ($this->waitFor)(fn ($seen) => json_decode($seen[Topics::HOUSEHOLD_ATTRIBUTES], true)['bounties'] === []
        && ($seen['pointkeeper/kid/ben/state'] ?? null) === '50');
    expect($bounty->refresh()->status)->toBe(BountyStatus::Taken)
        ->and($ben->balance() + $ava->balance())->toBe(50);
});
