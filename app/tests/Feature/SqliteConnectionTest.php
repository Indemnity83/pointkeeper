<?php

use Illuminate\Support\Facades\DB;

// The web and listener processes both write to one SQLite file, so the
// connection runs in WAL mode, waits for a lock instead of failing at once,
// and takes the write lock when a transaction begins.

beforeEach(function () {
    $this->database = tempnam(sys_get_temp_dir(), 'pointkeeper').'.sqlite';
    touch($this->database);

    config(['database.connections.sqlite.database' => $this->database]);
    DB::purge('sqlite');
});

afterEach(function () {
    DB::purge('sqlite');

    foreach (glob($this->database.'*') as $file) {
        unlink($file);
    }
});

it('runs the database in WAL mode', function () {
    expect(DB::scalar('pragma journal_mode'))->toBe('wal');
});

it('waits five seconds for a busy database', function () {
    expect(DB::scalar('pragma busy_timeout'))->toBe(5000);
});

it('takes the write lock when a transaction begins', function () {
    DB::statement('create table counters (value integer)');

    $other = new PDO('sqlite:'.$this->database);
    $other->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $other->exec('pragma busy_timeout = 0');

    DB::beginTransaction();

    expect(fn () => $other->exec('insert into counters values (1)'))
        ->toThrow(PDOException::class, 'database is locked');

    DB::rollBack();
});
