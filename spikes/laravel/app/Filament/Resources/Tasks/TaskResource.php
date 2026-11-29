<?php

namespace App\Filament\Resources\Tasks;

use App\Domain\HouseholdClock;
use App\Domain\TaskOutcomes;
use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\Pages\ManageTasks;
use App\Models\Task;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Read-only list of Tasks (defaults to today) with Complete + Correction actions. */
class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckCircle;

    public static function table(Table $table): Table
    {
        $tz = config('choreops.timezone');

        return $table
            ->defaultSort('household_date', 'desc')
            ->columns([
                TextColumn::make('household_date')->date()->sortable(),
                TextColumn::make('chore.name')->searchable(),
                TextColumn::make('kid.name')->searchable(),
                TextColumn::make('chore.points')->label('Points'),
                TextColumn::make('status')->badge()->color(fn (TaskStatus $state) => match ($state) {
                    TaskStatus::Open => 'gray', TaskStatus::Completed => 'success', TaskStatus::Missed => 'danger',
                }),
                TextColumn::make('due_at')->dateTime(timezone: $tz)->sortable(),
                TextColumn::make('completed_at')->dateTime(timezone: $tz)->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('household_date')
                    ->schema([DatePicker::make('date')->default(fn () => app(HouseholdClock::class)->today())])
                    ->query(fn (Builder $q, array $data) => $q->when($data['date'], fn ($q, $d) => $q->whereDate('household_date', $d))),
                SelectFilter::make('status')->options(TaskStatus::class),
                SelectFilter::make('kid')->relationship('kid', 'name'),
            ])
            ->recordActions([
                Action::make('complete')->icon(Heroicon::OutlinedCheck)
                    ->visible(fn (Task $record) => $record->status === TaskStatus::Open)
                    ->action(fn (Task $record) => app(TaskOutcomes::class)->complete($record)),
                Action::make('correct')->label('Correction')->icon(Heroicon::OutlinedArrowsRightLeft)->color('warning')
                    ->visible(fn (Task $record) => $record->status !== TaskStatus::Open)
                    ->modalDescription(fn (Task $record) => $record->status === TaskStatus::Completed
                        ? 'Mark as Missed: reverses the earned points and applies the Missed Penalty.'
                        : 'Mark as Completed: refunds the Missed Penalty and awards the points.')
                    ->schema([TextInput::make('note')])
                    ->action(fn (Task $record, array $data) => app(TaskOutcomes::class)->correct(
                        $record,
                        $record->status === TaskStatus::Completed ? TaskStatus::Missed : TaskStatus::Completed,
                        $data['note'] ?: null,
                    )),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ManageTasks::route('/')];
    }
}
