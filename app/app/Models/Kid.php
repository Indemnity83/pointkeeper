<?php

namespace App\Models;

use Database\Factories\KidFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'color', 'avatar', 'sort_order', 'archived_at'])]
class Kid extends Model
{
    /** @use HasFactory<KidFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    /** @return HasMany<LedgerEntry, $this> */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** The sum of the Kid's Ledger Entries; it may be negative. */
    public function balance(): int
    {
        if (array_key_exists('balance', $this->attributes)) {
            return (int) $this->attributes['balance'];
        }

        if ($this->relationLoaded('ledgerEntries')) {
            return (int) $this->ledgerEntries->sum('points');
        }

        return (int) $this->ledgerEntries()->sum('points');
    }

    /**
     * The Kids not archived, in the household's order.
     *
     * @param  Builder<Kid>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('archived_at')->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Adds each Kid's balance as a `balance` column, so a list can show,
     * filter and sort by it without loading entries.
     *
     * @param  Builder<Kid>  $query
     */
    #[Scope]
    protected function withBalance(Builder $query): void
    {
        $query->addSelect([
            'balance' => LedgerEntry::query()
                ->selectRaw('coalesce(sum(points), 0)')
                ->whereColumn('ledger_entries.kid_id', 'kids.id'),
        ]);
    }

    /**
     * The slug is set once, on creation, and never follows a rename: it is in
     * the MQTT topics and Home Assistant's unique_id.
     */
    protected static function booted(): void
    {
        static::creating(function (Kid $kid) {
            $kid->slug ??= static::uniqueSlugFor($kid->name);
        });
    }

    private static function uniqueSlugFor(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;

        for ($n = 2; static::where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
