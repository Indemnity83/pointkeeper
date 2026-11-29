<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The record that a household date's Rollover has run. Keyed by date, so a
 * Rollover runs once. Process one through App\Domain\RolloverRunner.
 *
 * @property CarbonImmutable $household_date
 * @property CarbonImmutable $processed_at
 */
#[Fillable(['household_date', 'processed_at'])]
class Rollover extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'household_date' => 'immutable_date',
            'processed_at' => 'immutable_datetime',
        ];
    }
}
