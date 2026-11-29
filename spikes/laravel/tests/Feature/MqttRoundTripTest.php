<?php

/*
 * End-to-end over a real MQTT broker (node aedes fixture) and a real `php artisan mqtt:listen`
 * subprocess sharing a file-backed SQLite DB. Exercises the HA contract as HA would see it.
 */

use PhpMqtt\Client\MqttClient;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->broker = new Process(['node', base_path('tests/Fixtures/broker.mjs')]);
    $this->broker->start();
    $this->broker->waitUntil(fn ($type, $out) => str_contains($out, 'READY'));
    $this->port = (int) trim(explode(' ', $this->broker->getOutput())[1]);

    $this->db = storage_path('framework/e2e.sqlite');
    @unlink($this->db);
    touch($this->db);
    $this->env = [
        'APP_ENV' => 'local', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $this->db,
        'MQTT_HOST' => '127.0.0.1', 'MQTT_PORT' => (string) $this->port, 'CHOREOPS_TICK_SECONDS' => '1',
        'CHOREOPS_HEARTBEAT_FILE' => storage_path('framework/e2e.heartbeat'),
    ];
    (new Process(['php', 'artisan', 'migrate:fresh', '--seed', '--force'], base_path(), $this->env))->mustRun();

    $this->startListener = function () {
        $p = new Process(['php', 'artisan', 'mqtt:listen'], base_path(), $this->env);
        $p->start();

        return $p;
    };
    $this->listener = ($this->startListener)();

    $this->seen = [];
    $this->client = new MqttClient('127.0.0.1', $this->port, 'test-ha');
    $this->client->connect();
    $this->client->subscribe('choreops/#', function ($topic, $msg) {
        $this->seen[$topic] = $msg;
    });
    $this->client->subscribe('homeassistant/#', function ($topic, $msg) {
        $this->seen[$topic] = $msg;
    });

    $this->waitFor = function (callable $predicate, float $timeout = 10.0) {
        $deadline = microtime(true) + $timeout;
        while (microtime(true) < $deadline) {
            $this->client->loopOnce(microtime(true), true);
            if ($predicate($this->seen)) {
                return true;
            }
            usleep(20_000);
        }
        throw new RuntimeException('Timed out. Seen: '.json_encode(array_keys($this->seen)).' listener: '
            .$this->listener->getOutput().$this->listener->getErrorOutput());
    };
});

afterEach(function () {
    $this->client?->disconnect();
    $this->listener?->stop(2);
    $this->broker?->stop(1);
});

function attrs(array $seen, string $kid): ?array
{
    return isset($seen["choreops/kid/{$kid}/attributes"]) ? json_decode($seen["choreops/kid/{$kid}/attributes"], true) : null;
}

it('publishes discovery, takes a complete command, and republishes state + attributes', function () {
    ($this->waitFor)(fn ($s) => ($s['choreops/status'] ?? null) === 'online' && attrs($s, 'ben'));

    $config = json_decode($this->seen['homeassistant/sensor/choreops_ben/config'], true);
    expect($config)->toMatchArray([
        'unique_id' => 'choreops_ben', 'state_topic' => 'choreops/kid/ben/state',
        'json_attributes_topic' => 'choreops/kid/ben/attributes', 'availability_topic' => 'choreops/status',
    ])->and($config['device']['name'])->toBe('ChoreOps');

    $task = collect(attrs($this->seen, 'ben')['tasks'])->firstWhere('chore', 'Make bed');
    expect($task['status'])->toBe('open');

    $this->client->publish("choreops/task/{$task['id']}/complete", '{}');
    ($this->waitFor)(fn ($s) => collect(attrs($s, 'ben')['tasks'])->firstWhere('id', $task['id'])['status'] === 'completed');

    expect($this->seen['choreops/kid/ben/state'])->toBe('2')
        ->and(attrs($this->seen, 'ben')['points'])->toBe(2);
    $pdo = new PDO('sqlite:'.$this->db);
    expect($pdo->query("select points, reason from ledger_entries where task_id = {$task['id']}")->fetchAll(PDO::FETCH_ASSOC))
        ->toBe([['points' => 2, 'reason' => 'task_completed']]);

    $this->client->publish("choreops/task/{$task['id']}/uncomplete", '{}');
    ($this->waitFor)(fn ($s) => $s['choreops/kid/ben/state'] === '0');
});

it('marks the device offline via LWT when the listener is killed, and recovers on restart', function () {
    ($this->waitFor)(fn ($s) => ($s['choreops/status'] ?? null) === 'online');

    $this->listener->signal(SIGKILL); // simulate a crash: no graceful offline publish
    ($this->waitFor)(fn ($s) => $s['choreops/status'] === 'offline', 75); // broker fires LWT on socket close

    $this->listener = ($this->startListener)();
    ($this->waitFor)(fn ($s) => $s['choreops/status'] === 'online');
    expect(true)->toBeTrue();
});
