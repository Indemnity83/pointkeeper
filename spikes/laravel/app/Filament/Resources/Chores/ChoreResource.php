<?php

namespace App\Filament\Resources\Chores;

use App\Enums\AssignmentMode;
use App\Enums\DueWindow;
use App\Enums\RotationPeriod;
use App\Filament\Resources\Chores\Pages\CreateChore;
use App\Filament\Resources\Chores\Pages\EditChore;
use App\Filament\Resources\Chores\Pages\ListChores;
use App\Models\Chore;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use App\Models\Kid;
use RRule\RRule;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ChoreResource extends Resource
{
    protected static ?string $model = Chore::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public const PRESETS = [
        'FREQ=DAILY' => 'Every day',
        'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR' => 'Weekdays',
        'weekly' => 'Weekly on…',
    ];

    private static function isRotation(Get $get): bool
    {
        return in_array($get('assignment_mode'), [AssignmentMode::Rotation, 'rotation'], true);
    }

    public static function form(Schema $schema): Schema
    {
        $syncRrule = function (Get $get, Set $set) {
            $preset = $get('preset');
            if ($preset === 'weekly') {
                $days = $get('weekly_days') ?: ['MO'];
                $set('rrule', 'FREQ=WEEKLY;BYDAY='.implode(',', $days));
            } elseif ($preset) {
                $set('rrule', $preset);
            }
        };

        return $schema
            ->components([
                TextInput::make('name')->required(),
                TextInput::make('points')->required()->numeric(),
                TextInput::make('missed_penalty')->required()->numeric()->default(0),
                Select::make('preset')->label('Schedule')->options(self::PRESETS)->live()->dehydrated(false)
                    ->afterStateHydrated(fn (Select $c, ?Chore $record) => $c->state(match (true) {
                        $record === null => 'FREQ=DAILY',
                        isset(self::PRESETS[$record->rrule]) => $record->rrule,
                        str_starts_with($record->rrule, 'FREQ=WEEKLY;BYDAY=') => 'weekly',
                        default => null,
                    }))
                    ->afterStateUpdated($syncRrule),
                CheckboxList::make('weekly_days')->label('On')->dehydrated(false)->live()->columns(7)
                    ->options(['SU' => 'Sun', 'MO' => 'Mon', 'TU' => 'Tue', 'WE' => 'Wed', 'TH' => 'Thu', 'FR' => 'Fri', 'SA' => 'Sat'])
                    ->visible(fn (Get $get) => $get('preset') === 'weekly')
                    ->afterStateHydrated(fn (CheckboxList $c, ?Chore $record) => $c->state(
                        $record && preg_match('/BYDAY=([A-Z,]+)/', $record->rrule, $m) ? explode(',', $m[1]) : []))
                    ->afterStateUpdated($syncRrule),
                TextInput::make('rrule')->label('RRULE')->required()->default('FREQ=DAILY')
                    ->helperText('Set by the preset; editable for anything fancier.')
                    ->rule(fn () => function ($attr, $value, $fail) {
                        try {
                            new RRule('DTSTART:20260101'."\nRRULE:".$value);
                        } catch (\Throwable $e) {
                            $fail('Invalid RRULE: '.$e->getMessage());
                        }
                    }),
                DatePicker::make('starts_on')->required()->default(now()),
                Select::make('due_window')->options(DueWindow::class)->required()->default('same_day'),
                Select::make('assignment_mode')->options(AssignmentMode::class)->required()->default('each')->live(),
                Repeater::make('kid_ids')->label(fn (Get $get) => self::isRotation($get) ? 'Rotation order' : 'Kids')
                    ->simple(Select::make('id')->options(fn () => Kid::pluck('name', 'id'))->required())
                    ->reorderable()->minItems(1)->required()->columnSpanFull(),
                Select::make('rotation_period')->options(RotationPeriod::class)
                    ->visible(fn (Get $get) => self::isRotation($get))->required(),
                DatePicker::make('rotation_anchor')
                    ->visible(fn (Get $get) => self::isRotation($get))
                    ->helperText('Who is up is computed from this date; first kid in the order is up on the anchor.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('points')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('missed_penalty')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('rrule')
                    ->searchable(),
                TextColumn::make('starts_on')
                    ->date()
                    ->sortable(),
                TextColumn::make('due_window')
                    ->badge()
                    ->searchable(),
                TextColumn::make('assignment_mode')
                    ->badge()
                    ->searchable(),
                TextColumn::make('rotation_period')
                    ->badge()
                    ->searchable(),
                TextColumn::make('rotation_anchor')
                    ->date()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChores::route('/'),
            'create' => CreateChore::route('/create'),
            'edit' => EditChore::route('/{record}/edit'),
        ];
    }
}
