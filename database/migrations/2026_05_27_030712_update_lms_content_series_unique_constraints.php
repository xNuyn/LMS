<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if ($this->indexExists('lms_content_series_company_id_slug_unique') || $this->constraintExists('lms_content_series_company_id_slug_unique')) {
            $this->dropSlugUniqueConstraint();
        }

        if (! $this->indexExists('lms_content_series_company_id_slug_index')) {
            DB::statement('CREATE INDEX lms_content_series_company_id_slug_index ON lms_content_series (company_id, slug)');
        }

        if (! $this->indexExists('lms_content_series_company_id_source_source_key_unique')) {
            DB::statement('CREATE UNIQUE INDEX lms_content_series_company_id_source_source_key_unique ON lms_content_series (company_id, source, source_key)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if ($this->hasDuplicateSlugs()) {
            if (! $this->indexExists('lms_content_series_company_id_slug_index')) {
                DB::statement('CREATE INDEX lms_content_series_company_id_slug_index ON lms_content_series (company_id, slug)');
            }

            return;
        }

        if ($this->indexExists('lms_content_series_company_id_slug_index')) {
            DB::statement('DROP INDEX lms_content_series_company_id_slug_index');
        }

        if (! $this->indexExists('lms_content_series_company_id_slug_unique') && ! $this->constraintExists('lms_content_series_company_id_slug_unique')) {
            DB::statement('CREATE UNIQUE INDEX lms_content_series_company_id_slug_unique ON lms_content_series (company_id, slug)');
        }
    }

    private function hasDuplicateSlugs(): bool
    {
        return (bool) DB::scalar(
            'select exists (
                select 1
                from lms_content_series
                group by company_id, slug
                having count(*) > 1
            )',
        );
    }

    private function indexExists(string $index): bool
    {
        return (bool) DB::scalar(
            'select exists (select 1 from pg_indexes where schemaname = current_schema() and indexname = ?)',
            [$index],
        );
    }

    private function constraintExists(string $constraint): bool
    {
        return (bool) DB::scalar(
            'select exists (
                select 1
                from pg_constraint
                where conname = ?
            )',
            [$constraint],
        );
    }

    private function dropSlugUniqueConstraint(): void
    {
        if ($this->constraintExists('lms_content_series_company_id_slug_unique')) {
            DB::statement('ALTER TABLE lms_content_series DROP CONSTRAINT lms_content_series_company_id_slug_unique');

            return;
        }

        DB::statement('DROP INDEX lms_content_series_company_id_slug_unique');
    }
};
