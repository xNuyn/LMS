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
        Schema::create('lms_engagement_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('event_type', 100);
            $table->string('source_type', 100)->nullable();
            $table->uuid('source_id')->nullable();
            $table->timestamp('occurred_at');
            $table->jsonb('metadata_json')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'event_type', 'occurred_at']);
            $table->index(['classroom_id', 'user_id', 'occurred_at']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('lms_checkins', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->string('context_type', 100)->nullable();
            $table->uuid('context_id')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('checkin_type', 50);
            $table->jsonb('questions_json')->nullable();
            $table->string('status', 30)->default('draft');
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
            $table->index(['classroom_id', 'status']);
            $table->index(['context_type', 'context_id']);
        });

        Schema::create('lms_checkin_responses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('checkin_id')->constrained('lms_checkins')->cascadeOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->jsonb('answers_json')->nullable();
            $table->string('status', 30)->default('submitted');
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['checkin_id', 'user_id']);
            $table->index(['classroom_id', 'status']);
        });

        Schema::create('lms_reminders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('reminder_type', 50);
            $table->string('channel', 50)->default('in_app');
            $table->string('source_type', 100)->nullable();
            $table->uuid('source_id')->nullable();
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('status', 30)->default('pending');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status', 'scheduled_at']);
            $table->index(['classroom_id', 'reminder_type']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('lms_feedback_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->string('title');
            $table->longText('body_md');
            $table->string('category', 100)->nullable();
            $table->string('status', 30)->default('active');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'category']);
            $table->index(['company_id', 'status']);
        });

        Schema::create('lms_learner_engagement_summaries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_activity_at')->nullable();
            $table->unsignedInteger('lessons_completed_count')->default(0);
            $table->unsignedInteger('assignments_submitted_count')->default(0);
            $table->unsignedInteger('assignments_overdue_count')->default(0);
            $table->unsignedInteger('checkins_missed_count')->default(0);
            $table->unsignedInteger('feedback_unread_count')->default(0);
            $table->decimal('participation_score', 5, 2)->nullable();
            $table->string('risk_level', 30)->default('normal');
            $table->jsonb('metrics_json')->nullable();
            $table->timestamps();

            $table->unique(['classroom_id', 'user_id']);
            $table->index(['company_id', 'risk_level']);
            $table->index(['user_id', 'last_activity_at']);
        });

        Schema::create('lms_learning_recommendations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('recommendation_type', 100);
            $table->string('source_type', 100)->nullable();
            $table->uuid('source_id')->nullable();
            $table->string('title');
            $table->text('reason')->nullable();
            $table->unsignedInteger('priority')->default(0);
            $table->string('status', 30)->default('open');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'priority']);
            $table->index(['classroom_id', 'status']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('lms_engagement_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->string('name');
            $table->string('rule_type', 100);
            $table->jsonb('conditions_json');
            $table->jsonb('actions_json')->nullable();
            $table->string('status', 30)->default('draft');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'rule_type', 'status']);
            $table->index(['classroom_id', 'status']);
        });

        Schema::create('lms_engagement_alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('company_id')->nullable()->constrained('companies')->restrictOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained('lms_classrooms')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('rule_id')->nullable()->constrained('lms_engagement_rules')->nullOnDelete();
            $table->string('alert_type', 100);
            $table->string('risk_level', 30)->default('watch');
            $table->string('status', 30)->default('open');
            $table->text('reason')->nullable();
            $table->jsonb('metadata_json')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignUuid('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['classroom_id', 'status', 'risk_level']);
            $table->index(['user_id', 'status']);
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE lms_checkins ADD CONSTRAINT lms_checkins_status_check CHECK (status IN ('draft', 'open', 'closed', 'archived'))");
            DB::statement('ALTER TABLE lms_checkins ADD CONSTRAINT lms_checkins_date_order_check CHECK (opens_at IS NULL OR closes_at IS NULL OR opens_at <= closes_at)');
            DB::statement("ALTER TABLE lms_checkin_responses ADD CONSTRAINT lms_checkin_responses_status_check CHECK (status IN ('submitted', 'void'))");
            DB::statement("ALTER TABLE lms_reminders ADD CONSTRAINT lms_reminders_status_check CHECK (status IN ('pending', 'sent', 'read', 'cancelled'))");
            DB::statement("ALTER TABLE lms_feedback_templates ADD CONSTRAINT lms_feedback_templates_status_check CHECK (status IN ('active', 'archived'))");
            DB::statement("ALTER TABLE lms_learner_engagement_summaries ADD CONSTRAINT lms_learner_engagement_summaries_risk_check CHECK (risk_level IN ('normal', 'watch', 'high'))");
            DB::statement('ALTER TABLE lms_learner_engagement_summaries ADD CONSTRAINT lms_learner_engagement_summaries_score_check CHECK (participation_score IS NULL OR (participation_score >= 0 AND participation_score <= 100))');
            DB::statement("ALTER TABLE lms_learning_recommendations ADD CONSTRAINT lms_learning_recommendations_status_check CHECK (status IN ('open', 'completed', 'dismissed'))");
            DB::statement("ALTER TABLE lms_engagement_rules ADD CONSTRAINT lms_engagement_rules_status_check CHECK (status IN ('draft', 'active', 'paused', 'archived'))");
            DB::statement("ALTER TABLE lms_engagement_alerts ADD CONSTRAINT lms_engagement_alerts_risk_check CHECK (risk_level IN ('watch', 'high'))");
            DB::statement("ALTER TABLE lms_engagement_alerts ADD CONSTRAINT lms_engagement_alerts_status_check CHECK (status IN ('open', 'resolved', 'dismissed'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lms_engagement_alerts');
        Schema::dropIfExists('lms_engagement_rules');
        Schema::dropIfExists('lms_learning_recommendations');
        Schema::dropIfExists('lms_learner_engagement_summaries');
        Schema::dropIfExists('lms_feedback_templates');
        Schema::dropIfExists('lms_reminders');
        Schema::dropIfExists('lms_checkin_responses');
        Schema::dropIfExists('lms_checkins');
        Schema::dropIfExists('lms_engagement_events');
    }
};
