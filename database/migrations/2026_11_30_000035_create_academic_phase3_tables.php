<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });
        Schema::table('subjects', function (Blueprint $table) {
            $table->foreignUuid('subject_group_id')->nullable()->after('department_id')->constrained()->nullOnDelete();
        });

        Schema::create('syllabus_chapters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('title');
            $table->integer('sort_order')->default(0);
            $table->text('description')->nullable();
            $table->string('status')->default('planned'); // planned|in_progress|completed
            $table->timestamps();
            $table->index(['subject_id', 'class_id']);
        });

        Schema::create('learning_objectives', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignUuid('syllabus_chapter_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->nullable();
            $table->text('description');
            $table->timestamps();
        });

        Schema::create('lesson_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('teacher_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignUuid('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignUuid('section_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('syllabus_chapter_id')->nullable()->constrained()->nullOnDelete();
            $table->date('plan_date');
            $table->string('topic');
            $table->text('objectives')->nullable();
            $table->text('activities')->nullable();
            $table->text('materials')->nullable();
            $table->string('status')->default('draft'); // draft|approved|delivered
            $table->timestamps();
            $table->index(['class_id', 'section_id', 'plan_date']);
        });

        Schema::create('class_diaries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('section_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('teacher_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('diary_date');
            $table->string('topic');
            $table->text('summary')->nullable();
            $table->text('homework_note')->nullable();
            $table->timestamps();
            $table->index(['section_id', 'diary_date']);
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->date('date_from');
            $table->date('date_to')->nullable();
            $table->string('type')->default('holiday'); // holiday|event|exam|vacation
            $table->text('description')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'date_from']);
        });

        Schema::create('academic_progress', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained()->cascadeOnDelete();
            $table->string('term')->default('Term 1');
            $table->integer('syllabus_total')->default(0);
            $table->integer('syllabus_completed')->default(0);
            $table->text('remarks')->nullable();
            $table->foreignUuid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['academic_session_id', 'student_id', 'subject_id', 'term'], 'acad_prog_sess_stud_subj_term_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_progress');
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('class_diaries');
        Schema::dropIfExists('lesson_plans');
        Schema::dropIfExists('learning_objectives');
        Schema::dropIfExists('syllabus_chapters');
        Schema::table('subjects', function (Blueprint $table) {
            $table->dropForeign(['subject_group_id']);
            $table->dropColumn('subject_group_id');
        });
        Schema::dropIfExists('subject_groups');
    }
};
