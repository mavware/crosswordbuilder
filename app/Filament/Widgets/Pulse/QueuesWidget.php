<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Pulse;

class QueuesWidget extends PulseCardWidget
{
    protected int|string|array $columnSpan = ['lg' => 4];

    public function getPulseCard(): string
    {
        return 'pulse.queues';
    }
}
