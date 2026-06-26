<?php

namespace Modules\Core\Services\Logging;

use Illuminate\Log\LogManager;
use Psr\Log\LoggerInterface;

class ApplicationLogger
{
    public function __construct(private readonly LogManager $logs) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function debug(string $message, array $context = []): void
    {
        $this->channel()->debug($message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function info(string $message, array $context = []): void
    {
        $this->channel()->info($message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function error(string $message, array $context = []): void
    {
        $this->channel()->error($message, $context);
    }

    private function channel(): LoggerInterface
    {
        return $this->logs->channel((string) config('logging.default', 'stack'));
    }
}
