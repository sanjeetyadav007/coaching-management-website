<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Phase 3: extend the Phase 1 attendance_records table (no duplicate
     *  table) + corrections, locks and biometric consent records. */
    public function up(): void
    {
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->foreignUuid('class_id')->nullable()->after('academic_session_id')->constrained('classes')->nullOnDelete();
            $table->foreignUuid('section_id')->nullable()->after('class_id')->constrained()->nullOnDelete();
            $table->foreignUuid('subject_id')->nullable()->after('section_id')->constrained()->nullOnDelete();
            $table->foreignUuid('marked_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->string('method')->default('manual')->after('marked_by'); // manual|qr|id_card|face|biometric
            $table->time('arrival_time')->nullable()->after('method');
            $table->time('departure_time')->nullable()->after('arrival_time');
            $table->text('remarks')->nullable()->after('departure_time');
            $table->boolean('is_locked')->default(false)->after('remarks');
            $table->index(['class_id', 'section_id', 'date']);
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('attendance_record_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('requested_by')->constrained('users')->cascadeOnDelete();
            $table->string('requested_status');
            $table->string('current_status');
            $table->text('reason');
            $table->string('status')->default('pending'); // pending|approved|rejected
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status']);
        });

        Schema::create('attendance_locks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignUuid('section_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date_from');
            $table->date('date_to');
            $table->foreignUuid('locked_by')->constrained('users')->cascadeOnDelete();
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'date_from', 'date_to']);
        });

        // Integration-ready only: consent + audit for face/biometric
        // attendance. No recognition provider is connected (Phase 3 brief §4).
        Schema::create('biometric_consents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->string('method'); // face|fingerprint
            $table->string('status')->default('pending'); // pending|granted|withdrawn
            $table->foreignUuid('consented_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('consented_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'method']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biometric_consents');
        Schema::dropIfExists('attendance_locks');
        Schema::dropIfExists('attendance_corrections');
        Schema::table('attendance_records', function (Blueprint $table) {
            $table->dropColumn(['class_id', 'section_id', 'subject_id', 'marked_by', 'method', 'arrival_time', 'departure_time', 'remarks', 'is_locked']);
        });
    }
};
