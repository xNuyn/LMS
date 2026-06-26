<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('legacy_import_mappings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('run_id')->nullable()->constrained('legacy_import_runs')->nullOnDelete();
            $table->string('source');
            $table->string('source_table');
            $table->string('source_id');
            $table->string('target_table');
            $table->uuid('target_id');
            $table->string('checksum')->nullable();
            $table->jsonb('source_payload_json')->nullable();
            $table->timestamps();

            $table->unique(['source', 'source_table', 'source_id', 'target_table']);
            $table->index(['target_table', 'target_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('legacy_import_mappings');
    }
};
