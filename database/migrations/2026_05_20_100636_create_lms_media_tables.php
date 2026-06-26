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
        Schema::create('lms_media_assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('disk', 100);
            $table->text('path');
            $table->string('original_name');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum')->nullable();
            $table->string('asset_type', 30);
            $table->string('title')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'asset_type']);
            $table->index(['company_id', 'mime_type']);
            $table->index('checksum');
        });

        Schema::create('lms_media_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('media_asset_id')->constrained('lms_media_assets')->cascadeOnDelete();
            $table->string('attachable_type');
            $table->uuid('attachable_id');
            $table->string('purpose', 100)->nullable();
            $table->unsignedInteger('display_order')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'attachable_type', 'attachable_id']);
            $table->index(['media_asset_id', 'purpose']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_media_attachments');
        Schema::dropIfExists('lms_media_assets');
    }
};
