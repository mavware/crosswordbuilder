<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\RelationManagers;

use App\Enums\PuzzleType;
use App\Models\Crossword;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CrosswordsRelationManager extends RelationManager
{
    protected static string $relationship = 'crosswords';

    protected static ?string $title = 'Built Puzzles';

    protected static bool $isLazy = false;

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $count = $ownerRecord instanceof User ? $ownerRecord->crosswords()->count() : 0;

        return Tab::make('Built Puzzles')
            ->badge($count)
            ->icon(Heroicon::OutlinedPuzzlePiece);
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('updated_at', 'desc')
            ->emptyStateHeading('No puzzles built yet')
            ->columns([
                TextColumn::make('title')
                    ->state(fn (Crossword $record): string => $record->displayTitle())
                    ->description(fn (Crossword $record): ?string => filled($record->author) ? "by $record->author" : null)
                    ->searchable(['title', 'author'])
                    ->sortable()
                    ->limit(50),
                TextColumn::make('completeness')
                    ->label('% Complete')
                    ->state(fn (Crossword $record): int => $record->completeness()['percentage'])
                    ->suffix('%')
                    ->badge()
                    ->color(fn (int $state): string => $state === 100 ? 'success' : 'gray')
                    ->alignEnd(),
                IconColumn::make('is_published')
                    ->label('Published')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('size')
                    ->state(fn (Crossword $record): string => "{$record->width}×$record->height")
                    ->toggleable(),
                TextColumn::make('puzzle_type')
                    ->label('Type')
                    ->formatStateUsing(fn (?PuzzleType $state): string => $state?->label() ?? PuzzleType::Standard->label())
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Published'),
                SelectFilter::make('puzzle_type')
                    ->label('Type')
                    ->options(collect(PuzzleType::cases())->mapWithKeys(fn (PuzzleType $type): array => [$type->value => $type->label()])->all()),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Crossword $record): string => route('crosswords.editor', $record), shouldOpenInNewTab: true),
            ]);
    }
}
