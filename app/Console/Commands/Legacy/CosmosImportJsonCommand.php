<?php

namespace App\Console\Commands\Legacy;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Modules\LMS\Services\Legacy\Cosmos\CosmosJsonImportService;

#[Signature('legacy:cosmos:import-json
    {--path=storage/app/legacy/cosmos/staging : Staging directory created by scripts/legacy-cosmos/export_legacy.py}
    {--company=opendev : Company slug to import into}
    {--disk=public : Laravel storage disk for media files}
    {--media-prefix=lms/legacy/cosmos : Target media prefix on the selected disk}
    {--only= : Comma-separated steps: taxonomy,media,questions,quizzes,flashcards}
    {--dry-run : Validate/read staging files without writing database or storage}
    {--force : Reserved for checksum conflict overrides}')]
#[Description('Import normalized Cosmos legacy quiz and flashcard JSON staging into the LMS database')]
class CosmosImportJsonCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(CosmosJsonImportService $importer): int
    {
        $summary = $importer->import([
            'path' => $this->option('path'),
            'company' => $this->option('company'),
            'disk' => $this->option('disk'),
            'media-prefix' => $this->option('media-prefix'),
            'only' => $this->option('only'),
            'dry-run' => $this->option('dry-run'),
            'force' => $this->option('force'),
        ], $this);

        $this->info('Cosmos import completed.');
        $this->line(json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
