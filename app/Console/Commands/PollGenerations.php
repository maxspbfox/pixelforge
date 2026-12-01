<?php

namespace App\Console\Commands;

use App\Services\PollingService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pixelforge:poll-generations')]
#[Description('Polling pixelforge generations')]
class PollGenerations extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(PollingService $pollingService): int
    {
        $pollingService->resubmitLost();
        $pollingService->poll();

        return self::SUCCESS;
    }
}
