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
        Schema::create('sample_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sample_code', 40);
            $table->string('title');
            $table->text('summary')->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('priority', 20)->default('medium');
            $table->string('category', 40)->default('operations');
            $table->string('owner_name')->nullable();
            $table->date('due_date')->nullable();
            $table->decimal('estimate_hours', 8, 2)->default(0);
            $table->boolean('is_public')->default(false);
            $table->json('tags')->default(json_encode([]));
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'sample_code']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'priority']);
            $table->index(['company_id', 'category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sample_items');
    }
};
