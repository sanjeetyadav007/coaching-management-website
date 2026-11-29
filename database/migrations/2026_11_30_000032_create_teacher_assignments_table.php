<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teacher_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('assignment_type')->default('subject');
            $table->timestamps();
            $table->unique(['employee_id', 'class_id', 'subject_id', 'assignment_type'], 'teacher_assignments_unique');
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->foreignUuid('class_teacher_employee_id')->nullable()->constrained('employees')->nullOnDelete()->after('class_teacher_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropForeign(['class_teacher_employee_id']);
            $table->dropColumn('class_teacher_employee_id');
        });
        Schema::dropIfExists('teacher_assignments');
    }
};
