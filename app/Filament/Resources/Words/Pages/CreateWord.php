<?php

declare(strict_types=1);

namespace App\Filament\Resources\Words\Pages;

use App\Filament\Resources\Words\WordResource;
use Filament\Resources\Pages\CreateRecord;

class CreateWord extends CreateRecord
{
    protected static string $resource = WordResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $word = is_string($data['word'] ?? null) ? $data['word'] : '';
        $data['length'] = mb_strlen($word);

        return $data;
    }
}
