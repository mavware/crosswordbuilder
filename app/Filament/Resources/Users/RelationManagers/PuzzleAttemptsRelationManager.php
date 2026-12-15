<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Models\PuzzleAttempt;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PuzzleAttemptsRelationManager extends RelationManager
{
    protected static string $relationship = 'puzzleAttempts';

    protected static ?string $title = 'Puzzle Attempts';

    protected static bool $isLazy = false;

    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        $count = $ownerRecord instanceof User ? $ownerRecord->puzzleAttempts()->count() : 0;

        return Tab::make('Puzzle Attempts')
            ->badge($count)
            ->icon(Heroicon::OutlinedCheckCircle);
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('crossword'))
            ->defaultSort('updated_at', 'desc')
            ->emptyStateHeading('No puzzle attempts yet')
            ->columns([
                TextColumn::make('crossword.title')
                    ->label('Puzzle')
                    ->state(fn (PuzzleAttempt $record): string => $record->crossword?->displayTitle() ?? '—')
                    ->description(fn (PuzzleAttempt $record): ?string => filled($record->crossword?->author) ? "by {$record->crossword->author}" : null)
                    ->searchable()
                    ->sortable()
                    ->limit(50),
                TextColumn::make('solve_progress')
                    ->label('Progress')
                    ->state(fn (PuzzleAttempt $record): int => $record->crossword !== null ? $record->solveProgress() : 0)
                    ->suffix('%')
                    ->badge()
                    ->color(fn (int $state): string => $state === 100 ? 'success' : 'gray')
                    ->alignEnd(),
                IconColumn::make('is_completed')
                    ->label('Completed')
                    ->boolean()
                    ->sortable(),
                TextColumn::make('solve_time_seconds')
                    ->label('Solve time')
                    ->formatStateUsing(fn (?int $state, PuzzleAttempt $record): ?string => $record->formattedSolveTime())
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('started_at')
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('completed_at')
                    ->dateTime()
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_completed')
                    ->label('Completed'),
            ])
            ->recordActions([
                Action::make('openPuzzle')
                    ->label('View puzzle')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (PuzzleAttempt $record): string => route('crosswords.solver', $record->crossword_id), shouldOpenInNewTab: true),
            ]);
    }
}
