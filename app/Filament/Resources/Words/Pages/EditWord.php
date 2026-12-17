<?php

declare(strict_types=1);

namespace App\Filament\Resources\Words\Pages;

use App\Filament\Resources\Words\WordResource;
use App\Models\ClueEntry;
use App\Models\Word;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWord extends EditRecord
{
    protected static string $resource = WordResource::class;

    protected ?string $previousWord = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $word = is_string($data['word'] ?? null) ? $data['word'] : '';
        $data['length'] = mb_strlen($word);

        return $data;
    }

    protected function beforeSave(): void
    {
        /** @var Word $word */
        $word = $this->record;

        $original = $word->getOriginal('word');
        $this->previousWord = is_string($original) ? $original : null;
    }

    protected function afterSave(): void
    {
        /** @var Word $word */
        $word = $this->record;

        if ($this->previousWord === null || $this->previousWord === $word->word) {
            return;
        }

        ClueEntry::query()
            ->where('answer', $this->previousWord)
            ->eachById(function (ClueEntry $clueEntry) use ($word): void {
                $clueEntry->update(['answer' => $word->word]);
            });
    }
}
