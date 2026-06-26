<?php

namespace Modules\Core\Services\Audit;

use Illuminate\Log\LogManager;
use Psr\Log\LoggerInterface;

class AuditLogger
{
    public function __construct(private readonly LogManager $logs) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function record(string $module, string $event, array $context = []): void
    {
        $this->channel()->info("{$module}.{$event}", [
            ...$context,
            'module' => $module,
            'event' => $event,
        ]);
    }

    private function channel(): LoggerInterface
    {
        return $this->logs->channel((string) config('logging.audit_channel', config('logging.default', 'stack')));
    }
}
