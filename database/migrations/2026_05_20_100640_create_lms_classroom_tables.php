<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('lms_classrooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('name');
            $table->string('code', 100);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['company_id', 'code']);
            $table->index(['company_id', 'status']);
            $table->index(['starts_at', 'ends_at']);
        });

        Schema::create('lms_classroom_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('position_code', 50);
            $table->string('status', 30)->default('invited');
            $table->string('source', 30)->default('manual');
            $table->foreignUuid('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'company_id']);
            $table->index(['classroom_id', 'status']);
            $table->index(['classroom_id', 'position_code']);
        });

        DB::statement(
            "CREATE UNIQUE INDEX lms_classroom_members_active_unique ON lms_classroom_members (classroom_id, user_id) WHERE status = 'active'"
        );

        Schema::create('lms_classroom_invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->constrained('lms_classrooms')->cascadeOnDelete();
            $table->string('email');
            $table->string('token_hash')->unique();
            $table->string('position_code', 50);
            $table->string('status', 30)->default('pending');
            $table->timestamp('expires_at');
            $table->foreignUuid('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['classroom_id', 'email', 'status']);
            $table->index(['company_id', 'status']);
            $table->index('expires_at');
        });

        DB::statement(
            "CREATE UNIQUE INDEX lms_classroom_invitations_pending_unique ON lms_classroom_invitations (classroom_id, lower(email)) WHERE status = 'pending'"
        );

        Schema::create('lms_classroom_courses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('course_id')->constrained('lms_courses')->restrictOnDelete();
            $table->foreignUuid('course_revision_id')->constrained('lms_course_revisions')->restrictOnDelete();
            $table->jsonb('course_snapshot_json')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->string('status', 30)->default('active');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['classroom_id', 'course_revision_id']);
            $table->index(['classroom_id', 'display_order']);
            $table->index(['company_id', 'status']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE lms_classrooms ADD CONSTRAINT lms_classrooms_status_check CHECK (status IN ('draft', 'active', 'closed', 'archived'))");
            DB::statement('ALTER TABLE lms_classrooms ADD CONSTRAINT lms_classrooms_date_order_check CHECK (starts_at IS NULL OR ends_at IS NULL OR starts_at <= ends_at)');
            DB::statement("ALTER TABLE lms_classroom_members ADD CONSTRAINT lms_classroom_members_position_check CHECK (position_code IN ('teacher', 'assistant_teacher', 'supervisor', 'class_monitor', 'student', 'observer'))");
            DB::statement("ALTER TABLE lms_classroom_members ADD CONSTRAINT lms_classroom_members_status_check CHECK (status IN ('invited', 'active', 'suspended', 'left', 'removed'))");
            DB::statement("ALTER TABLE lms_classroom_members ADD CONSTRAINT lms_classroom_members_source_check CHECK (source IN ('manual', 'invitation', 'import'))");
            DB::statement("ALTER TABLE lms_classroom_invitations ADD CONSTRAINT lms_classroom_invitations_position_check CHECK (position_code IN ('teacher', 'assistant_teacher', 'supervisor', 'class_monitor', 'student', 'observer'))");
            DB::statement("ALTER TABLE lms_classroom_invitations ADD CONSTRAINT lms_classroom_invitations_status_check CHECK (status IN ('pending', 'accepted', 'expired', 'revoked'))");
            DB::statement("ALTER TABLE lms_classroom_courses ADD CONSTRAINT lms_classroom_courses_status_check CHECK (status IN ('active', 'closed', 'archived'))");
            DB::statement('ALTER TABLE lms_classroom_courses ADD CONSTRAINT lms_classroom_courses_date_order_check CHECK (starts_at IS NULL OR ends_at IS NULL OR starts_at <= ends_at)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_classroom_courses');
        Schema::dropIfExists('lms_classroom_invitations');
        Schema::dropIfExists('lms_classroom_members');
        Schema::dropIfExists('lms_classrooms');
    }
};
