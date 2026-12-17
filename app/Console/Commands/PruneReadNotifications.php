<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;

#[Signature('notifications:prune {--days=90 : Read notifications older than this many days are deleted}')]
#[Description('Delete database notifications the recipient has already read')]
class PruneReadNotifications extends Command
{
    public function handle(): int
    {
        $days = max((int) $this->option('days'), 1);
        $cutoff = now()->subDays($days);

        $rawDeleted = DatabaseNotification::query()
            ->whereNotNull('read_at')
            ->where('read_at', '<', $cutoff)
            ->delete();
        $deleted = is_int($rawDeleted) ? $rawDeleted : 0;

        $this->info("Pruned $deleted read notification(s) older than $days day(s).");

        return self::SUCCESS;
    }
}
