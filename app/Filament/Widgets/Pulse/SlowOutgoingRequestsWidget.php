<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Pulse;

class SlowOutgoingRequestsWidget extends PulseCardWidget
{
    protected int|string|array $columnSpan = ['lg' => 6];

    public function getPulseCard(): string
    {
        return 'pulse.slow-outgoing-requests';
    }
}
