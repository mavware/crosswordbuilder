<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContentReports\Schemas;

use App\Models\ContentReport;
use App\Models\Crossword;
use App\Models\PuzzleComment;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ContentReportForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Report')
                    ->description('Filed by a user — review the content and decide whether to take action.')
                    ->schema([
                        TextEntry::make('reporter')
                            ->state(fn (ContentReport $record): string => $record->reporter?->name.' <'.$record->reporter?->email.'>'),
                        TextEntry::make('reportable_summary')
                            ->label('Reported content')
                            ->state(function (ContentReport $record): HtmlString {
                                $type = ContentReport::REPORTABLE_TYPES[$record->reportable_type] ?? $record->reportable_type;
                                $entity = $record->reportable;
                                $label = match (true) {
                                    $entity instanceof Crossword => $entity->displayTitle().' (#'.$entity->id.')',
                                    $entity instanceof PuzzleComment => 'Comment by '.$entity->user?->name.' on puzzle #'.$entity->crossword_id,
                                    $entity instanceof User => $entity->name.' <'.$entity->email.'>',
                                    default => 'Deleted content',
                                };

                                return new HtmlString('<strong>'.e(ucfirst($type)).':</strong> '.e($label));
                            }),
                        TextEntry::make('reason')
                            ->state(fn (ContentReport $record): string => ContentReport::REASONS[$record->reason] ?? $record->reason),
                        TextEntry::make('details')
                            ->state(fn (ContentReport $record): string => $record->details ?: '—')
                            ->columnSpanFull(),
                        TextEntry::make('filed_at')
                            ->label('Filed at')
                            ->state(fn (ContentReport $record): ?string => $record->created_at?->format('Y-m-d H:i')),
                    ])
                    ->columns(),

                Section::make('Resolution')
                    ->schema([
                        Select::make('status')
                            ->options([
                                ContentReport::STATUS_PENDING => 'Pending',
                                ContentReport::STATUS_REVIEWING => 'Reviewing',
                                ContentReport::STATUS_ACTIONED => 'Actioned',
                                ContentReport::STATUS_DISMISSED => 'Dismissed',
                            ])
                            ->required(),
                        Textarea::make('resolution_note')
                            ->rows(3)
                            ->placeholder('Internal note about what was done (visible only to admins).')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
