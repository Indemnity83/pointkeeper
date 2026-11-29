<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One unbroken span during which the listener was alive. The listener beats
 * every tick; a beat within GAP of the last one extends its span, a later one
 * starts a new span. The gaps between spans are downtime.
 *
 * @property CarbonImmutable $started_at
 * @property CarbonImmutable $beat_at
 */
#[Fillable(['started_at', 'beat_at'])]
class Heartbeat extends Model
{
    /** Longer than this between beats and the listener counts as having been down. */
    public const GAP_SECONDS = 120;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'started_at' => 'immutable_datetime',
            'beat_at' => 'immutable_datetime',
        ];
    }

    /** Records that the listener is alive now. */
    public static function beat(?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now();
        $latest = static::query()->latest('beat_at')->first();

        if ($latest && $latest->beat_at->gte($now->subSeconds(self::GAP_SECONDS))) {
            $latest->update(['beat_at' => $now]);

            return $latest;
        }

        return static::create(['started_at' => $now, 'beat_at' => $now]);
    }

    /** Whether the listener beat at any moment in [from, to). */
    public static function aliveBetween(CarbonImmutable $from, CarbonImmutable $to): bool
    {
        return static::query()
            ->where('started_at', '<', $to)
            ->where('beat_at', '>=', $from)
            ->exists();
    }
}
