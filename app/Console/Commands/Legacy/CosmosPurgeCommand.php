<?php

namespace App\Console\Commands\Legacy;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\LMS\Services\Legacy\Cosmos\CosmosLegacyPurgeService;

#[Signature('legacy:cosmos:purge
    {--company=opendev : Company slug that owns the imported data}
    {--disk=public : Laravel storage disk for imported media files}
    {--dry-run : Show what would be deleted without deleting}
    {--force : Required to delete database rows and media files}')]
#[Description('Purge imported Cosmos legacy quiz, question, flashcard, series, and media data')]
class CosmosPurgeCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(CosmosLegacyPurgeService $purger): int
    {
        $summary = $purger->purge([
            'company' => $this->option('company'),
            'disk' => $this->option('disk'),
            'dry-run' => $this->option('dry-run'),
            'force' => $this->option('force'),
        ], $this);

        $this->info('Cosmos purge completed.');
        $this->line(json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
