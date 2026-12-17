<?php

declare(strict_types=1);

namespace App\Filament\Resources\ClueReports\Pages;

use App\Filament\Resources\ClueReports\ClueReportResource;
use Filament\Resources\Pages\CreateRecord;

class CreateClueReport extends CreateRecord
{
    protected static string $resource = ClueReportResource::class;
}
