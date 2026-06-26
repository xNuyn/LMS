<?php

use Illuminate\Log\LogManager;
use Modules\Core\Services\Audit\AuditLogger;
use Psr\Log\LoggerInterface;

test('core audit logger writes structured module and event context', function () {
    config(['logging.audit_channel' => 'stack']);

    $psrLogger = Mockery::mock(LoggerInterface::class);
    $psrLogger
        ->shouldReceive('info')
        ->once()
        ->with('core.record.updated', Mockery::on(fn (array $context): bool => $context === [
            'record_id' => 'record-1',
            'event' => 'record.updated',
            'module' => 'core',
        ]));

    $logs = Mockery::mock(LogManager::class);
    $logs
        ->shouldReceive('channel')
        ->once()
        ->with('stack')
        ->andReturn($psrLogger);

    $logger = new AuditLogger($logs);
    $logger->record('core', 'record.updated', [
        'record_id' => 'record-1',
        'event' => 'overridden',
    ]);
});
