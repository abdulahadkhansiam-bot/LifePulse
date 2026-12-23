<?php

namespace App\Console\Commands;

use App\Services\Member1_Siam\InventoryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Bonus command tied to Feature 7 (Inventory).
 *
 * Marks blood units past their expiry date as 'expired'. Run by the scheduler
 * hourly/daily. Guarded with class_exists because Feature 7's InventoryService
 * may not yet be loaded (parallel build).
 *
 * Usage:   php artisan inventory:flag-expired
 */
class FlagExpiredUnitsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'inventory:flag-expired';

    /**
     * @var string
     */
    protected $description = 'Mark blood units past their expiry date as expired.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (!class_exists(InventoryService::class)) {
            Log::info(
                'inventory:flag-expired: InventoryService not available yet - skipping.',
            );
            $this->info('InventoryService not available yet - skipping.');
            return self::SUCCESS;
        }

        $count = app(InventoryService::class)->flagExpired();

        $this->info("Flagged {$count} expired units.");

        return self::SUCCESS;
    }
}
