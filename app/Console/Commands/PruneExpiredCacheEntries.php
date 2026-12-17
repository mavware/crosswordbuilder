<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('cache:prune-expired')]
#[Description('Delete expired rows from the database cache store')]
class PruneExpiredCacheEntries extends Command
{
    /**
     * The database cache driver only drops an expired row when that key is
     * read again. One-off keys (rate limiter buckets per IP, locks, per-user
     * caches for visitors who never return) therefore pile up forever.
     */
    public function handle(): int
    {
        $rawStore = config('cache.default');
        $store = is_string($rawStore) ? $rawStore : '';
        $rawDriver = config("cache.stores.$store.driver");
        $driver = is_string($rawDriver) ? $rawDriver : '';

        if ($driver !== 'database') {
            $this->info("Cache store [$store] uses the $driver driver; nothing to prune.");

            return self::SUCCESS;
        }

        $connection = config("cache.stores.$store.connection");
        $table = config("cache.stores.$store.table", 'cache');
        $now = now()->getTimestamp();

        $deleted = DB::connection(is_string($connection) ? $connection : null)
            ->table(is_string($table) ? $table : 'cache')
            ->where('expiration', '<=', $now)
            ->delete();

        $this->info("Pruned $deleted expired cache entr".($deleted === 1 ? 'y' : 'ies').'.');

        return self::SUCCESS;
    }
}
