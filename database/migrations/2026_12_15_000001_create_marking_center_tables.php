<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Admin sets how many questions a paper has and the maximum mark of each question.
        Schema::create('paper_settings', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->string('category', 4);                 // TH (Thanawi) or ID (Idaad)
            $t->unsignedInteger('subject_id');         // master_datas.md_id of the paper
            $t->unsignedTinyInteger('question_count');
            $t->json('question_max');                  // e.g. [10,10,10,...]
            $t->decimal('paper_total', 6, 2)->default(100);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->unique(['year', 'category', 'subject_id']);
        });

        // Which paper(s) each marks entrant is allowed to enter.
        Schema::create('marker_assignments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->unsignedSmallInteger('year');
            $t->string('category', 4);
            $t->unsignedInteger('subject_id');
            $t->unsignedBigInteger('assigned_by')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'year', 'category', 'subject_id'], 'marker_assign_unique');
            $t->index(['year', 'category', 'subject_id']);
        });

        // One row per question a student attempted.
        Schema::create('question_marks', function (Blueprint $t) {
            $t->id();
            $t->string('student_id', 60);
            $t->unsignedInteger('subject_id');
            $t->unsignedTinyInteger('question_no');
            $t->decimal('mark', 6, 2);
            $t->unsignedSmallInteger('year');
            $t->string('category', 4);
            $t->string('school_number', 30);
            $t->unsignedBigInteger('entered_by')->nullable();
            $t->timestamps();
            $t->unique(['student_id', 'subject_id', 'question_no'], 'qm_unique');
            $t->index(['year', 'category', 'subject_id']);
            $t->index('entered_by');
        });

        // Audit trail that feeds the tracking center.
        Schema::create('mark_entry_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('action', 40);                  // entry, edit, clear, cheat_flag, cheat_revoke, setup, assign, borderline...
            $t->string('student_id', 60)->nullable();
            $t->unsignedInteger('subject_id')->nullable();
            $t->unsignedTinyInteger('question_no')->nullable();
            $t->decimal('old_value', 6, 2)->nullable();
            $t->decimal('new_value', 6, 2)->nullable();
            $t->string('note', 255)->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index('created_at');
            $t->index(['user_id', 'created_at']);
        });

        // Examination malpractice (copying) cases.
        Schema::create('malpractice_cases', function (Blueprint $t) {
            $t->id();
            $t->string('student_id', 60);
            $t->unsignedSmallInteger('year');
            $t->string('category', 4);
            $t->string('school_number', 30);
            $t->string('scope', 10);                   // all | subjects
            $t->json('subject_ids')->nullable();       // when scope = subjects
            $t->text('reason')->nullable();
            $t->boolean('withhold_documents')->default(true);
            $t->string('status', 10)->default('active'); // active | revoked
            $t->unsignedBigInteger('flagged_by')->nullable();
            $t->unsignedBigInteger('revoked_by')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
            $t->index(['student_id', 'status']);
            $t->index(['year', 'category', 'status']);
        });

        // Admin-defined borderline ranges that are lifted to a target percentage.
        Schema::create('borderline_rules', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->string('category', 4)->nullable();     // null = both levels
            $t->decimal('range_from', 5, 2);
            $t->decimal('range_to', 5, 2);
            $t->decimal('target_percentage', 5, 2)->default(50);
            $t->boolean('is_active')->default(true);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
        });

        // Cancelled marks keep the original so a cancellation can be revoked.
        Schema::table('marks', function (Blueprint $t) {
            $t->decimal('original_mark', 6, 2)->nullable();
            $t->boolean('is_cancelled')->default(false);
        });

        Schema::table('student_results', function (Blueprint $t) {
            $t->decimal('original_percentage', 6, 2)->nullable();
            $t->boolean('is_adjusted')->default(false);
            $t->unsignedBigInteger('adjustment_rule_id')->nullable();
            $t->boolean('is_cheated')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('student_results', function (Blueprint $t) {
            $t->dropColumn(['original_percentage', 'is_adjusted', 'adjustment_rule_id', 'is_cheated']);
        });
        Schema::table('marks', function (Blueprint $t) {
            $t->dropColumn(['original_mark', 'is_cancelled']);
        });
        Schema::dropIfExists('borderline_rules');
        Schema::dropIfExists('malpractice_cases');
        Schema::dropIfExists('mark_entry_logs');
        Schema::dropIfExists('question_marks');
        Schema::dropIfExists('marker_assignments');
        Schema::dropIfExists('paper_settings');
    }
};
