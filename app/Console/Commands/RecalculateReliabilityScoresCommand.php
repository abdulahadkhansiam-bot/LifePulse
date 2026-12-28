<?php

namespace App\Console\Commands;

use App\Services\Member3_Reehay\ReliabilityScoreService;
use Illuminate\Console\Command;

class RecalculateReliabilityScoresCommand extends Command
{
    protected $signature = 'reliability:recalculate';

    protected $description = 'Recalculate donor reliability score snapshots from live donation, appointment, and outreach history (Feature R13).';

    public function handle(ReliabilityScoreService $service): int
    {
        $count = $service->recalculateAllDonors();

        $this->info("Recalculated reliability scores for {$count} donor(s).");

        return self::SUCCESS;
    }
}
