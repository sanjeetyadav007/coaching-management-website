<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Rollover audit trail: history rows are written BEFORE a student is
     *  moved, so promotion never overwrites historical academic records. */
    public function up(): void
    {
        Schema::create('student_academic_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignUuid('section_id')->nullable()->constrained()->nullOnDelete();
            $table->string('result')->default('promoted'); // promoted|retained|transferred|completed
            $table->decimal('attendance_percentage', 5, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'academic_session_id']);
        });

        Schema::create('promotion_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('from_session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->foreignUuid('to_session_id')->constrained('academic_sessions')->cascadeOnDelete();
            $table->integer('students_promoted')->default(0);
            $table->integer('students_retained')->default(0);
            $table->integer('students_skipped')->default(0);
            $table->json('class_mapping')->nullable();
            $table->foreignUuid('run_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('completed');
            $table->timestamps();
            $table->unique(['from_session_id', 'to_session_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promotion_runs');
        Schema::dropIfExists('student_academic_history');
    }
};
