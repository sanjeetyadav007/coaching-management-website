<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name'); // Period 1, Break, Lunch ...
            $table->time('start_time');
            $table->time('end_time');
            $table->string('type')->default('lecture'); // lecture|break|lunch|assembly
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['school_id', 'academic_session_id', 'name']);
        });

        Schema::create('classrooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('campus_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('room_no')->nullable();
            $table->string('building')->nullable();
            $table->integer('capacity')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::create('timetable_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('section_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_id')->constrained('classes')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1 Mon .. 6 Sat
            $table->foreignUuid('period_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('teacher_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignUuid('classroom_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('draft'); // draft|published
            $table->timestamps();
            $table->unique(['academic_session_id', 'section_id', 'day_of_week', 'period_id'], 'tt_section_period_unique');
            $table->unique(['academic_session_id', 'teacher_id', 'day_of_week', 'period_id'], 'tt_teacher_unique');
            $table->index(['academic_session_id', 'teacher_id', 'day_of_week'], 'tt_teacher_dow_index');
            $table->index(['academic_session_id', 'classroom_id', 'day_of_week'], 'tt_classroom_dow_index');
        });

        Schema::create('substitute_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('timetable_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('absent_teacher_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignUuid('substitute_teacher_id')->constrained('employees')->cascadeOnDelete();
            $table->date('date');
            $table->text('reason')->nullable();
            $table->string('status')->default('assigned'); // assigned|completed|cancelled
            $table->foreignUuid('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['timetable_entry_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('substitute_assignments');
        Schema::dropIfExists('timetable_entries');
        Schema::dropIfExists('classrooms');
        Schema::dropIfExists('periods');
    }
};
