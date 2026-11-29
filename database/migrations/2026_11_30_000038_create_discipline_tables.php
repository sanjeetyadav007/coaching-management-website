<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('behaviour_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type'); // positive|incident|disciplinary|counselling
            $table->string('category')->nullable();
            $table->date('incident_date');
            $table->text('description');
            $table->text('action_taken')->nullable();
            $table->string('severity')->default('low'); // low|medium|high
            $table->string('status')->default('open'); // open|in_review|resolved|closed
            $table->boolean('parent_notified')->default(false);
            $table->boolean('is_restricted')->default(false);
            $table->text('restricted_note')->nullable();
            $table->timestamps();
            $table->index(['student_id', 'incident_date']);
        });

        Schema::create('counselling_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('behaviour_record_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('counsellor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('session_date');
            $table->text('notes');
            $table->text('outcome')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->timestamps();
        });

        Schema::create('behaviour_follow_ups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('behaviour_record_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('follow_up_date');
            $table->text('note');
            $table->string('status')->default('pending'); // pending|done
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('behaviour_follow_ups');
        Schema::dropIfExists('counselling_records');
        Schema::dropIfExists('behaviour_records');
    }
};
