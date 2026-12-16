<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Scrim\ScrimSessionScheduler;
use Illuminate\Console\Command;

class GenerateScrimSessionsCommand extends Command
{
    protected $signature = 'scrims:generate-sessions {--days=14 : How many days ahead to generate}';

    protected $description = 'Generate upcoming scrim sessions for all active series';

    public function handle(ScrimSessionScheduler $scheduler): int
    {
        $days = max(1, (int) $this->option('days'));
        $created = $scheduler->generateUpcoming($days);

        $this->info("Created {$created} scrim session(s) for the next {$days} day(s).");

        return self::SUCCESS;
    }
}
