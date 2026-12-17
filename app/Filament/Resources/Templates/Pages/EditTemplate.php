<?php

declare(strict_types=1);

namespace App\Filament\Resources\Templates\Pages;

use App\Filament\Resources\Templates\Actions\CheckFillAction;
use App\Filament\Resources\Templates\Concerns\WarnsOnShortRuns;
use App\Filament\Resources\Templates\TemplateResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTemplate extends EditRecord
{
    use WarnsOnShortRuns;

    protected static string $resource = TemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CheckFillAction::make(),
            DeleteAction::make(),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return $this->withShortRunsWarning(
            parent::getSaveFormAction(),
            fn () => $this->save(),
        );
    }
}
