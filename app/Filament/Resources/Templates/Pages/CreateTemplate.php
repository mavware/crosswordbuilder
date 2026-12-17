<?php

declare(strict_types=1);

namespace App\Filament\Resources\Templates\Pages;

use App\Filament\Resources\Templates\Concerns\WarnsOnShortRuns;
use App\Filament\Resources\Templates\TemplateResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateTemplate extends CreateRecord
{
    use WarnsOnShortRuns;

    protected static string $resource = TemplateResource::class;

    protected function getCreateFormAction(): Action
    {
        return $this->withShortRunsWarning(
            parent::getCreateFormAction(),
            fn () => $this->create(),
        );
    }
}
