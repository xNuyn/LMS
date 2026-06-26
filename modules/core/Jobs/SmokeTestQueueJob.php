<?php

namespace Modules\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Core\Services\Logging\ApplicationLogger;
use Throwable;

class SmokeTestQueueJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /**
     * Execute the job.
     */
    public function handle(ApplicationLogger $logger): void
    {
        $logger->info('SmokeTestQueueJob processed successfully.');
    }

    public function failed(Throwable $exception): void
    {
        app(ApplicationLogger::class)->error('SmokeTestQueueJob failed.', [
            'exception' => $exception::class,
            'message' => $exception->getMessage(),
        ]);
    }
}
