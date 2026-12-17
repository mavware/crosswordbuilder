<?php

declare(strict_types=1);

namespace App\Filament\Resources\StripeWebhookLogs\Pages;

use App\Filament\Resources\StripeWebhookLogs\StripeWebhookLogResource;
use Filament\Resources\Pages\ViewRecord;

class ViewStripeWebhookLog extends ViewRecord
{
    protected static string $resource = StripeWebhookLogResource::class;
}
