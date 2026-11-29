<?php

namespace App\Filament\Resources\Kids\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** The kid's Ledger: append-only, so read-only here. */
class LedgerEntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'ledgerEntries';

    protected static ?string $title = 'Ledger';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->dateTime(timezone: config('choreops.timezone')),
                TextColumn::make('points')->numeric()->color(fn (int $state) => $state < 0 ? 'danger' : 'success'),
                TextColumn::make('reason')->badge(),
                TextColumn::make('task.chore.name')->label('Chore'),
                TextColumn::make('task.household_date')->label('Task date')->date(),
                TextColumn::make('note'),
            ])
            ->heading(fn () => 'Ledger — balance '.$this->getOwnerRecord()->balance());
    }
}
