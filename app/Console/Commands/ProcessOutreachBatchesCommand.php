<?php

namespace App\Console\Commands;

use App\Http\Controllers\Member1_Rifaat\OutreachController;
use Illuminate\Console\Command;

class ProcessOutreachBatchesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'outreach:escalate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Feature R5: Escalate timed-out donor outreach batches to the next prioritized batch.';

    /**
     * Execute the console command.
     */
    public function handle(OutreachController $outreachController): int
    {
        $this->info('Scanning dispatched outreach batches for timeouts...');
        $count = $outreachController->escalateTimedOutBatches();
        $this->info("Timeout sweep complete. {$count} batch(es) escalated or closed.");

        return Command::SUCCESS;
    }
}
