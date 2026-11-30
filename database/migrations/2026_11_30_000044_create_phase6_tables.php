<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->default('general'); // announcement|circular|notice|fee|exam|attendance|general
            $table->string('channel')->default('in_app'); // in_app|email|sms|whatsapp|push
            $table->string('subject')->nullable();
            $table->text('body');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'category']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignUuid('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('message_template_id')->nullable()->constrained('message_templates')->nullOnDelete();
            $table->string('type')->default('message'); // announcement|circular|notice|message
            $table->string('audience_type')->default('all'); // all|class|section|user|parents_of_class|teachers
            $table->foreignUuid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignUuid('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignUuid('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject');
            $table->text('body');
            $table->json('channels')->nullable(); // e.g. ["in_app","email"]
            $table->string('status')->default('draft'); // draft|scheduled|queued|sent|failed
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'scheduled_at']);
        });

        Schema::create('message_recipients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('message_id')->constrained('messages')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('channel')->default('in_app');
            $table->string('status')->default('queued'); // queued|sent|delivered|failed
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->unique(['message_id', 'user_id', 'channel']);
            $table->index(['message_id', 'status']);
        });

        Schema::create('notification_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->string('event'); // student.absent|fee.due|fee.overdue|payment.successful|result.published|homework.assigned|leave.approved|admission.approved
            $table->string('action')->default('parent'); // parent|student|class_teacher|employee|user
            $table->json('channels')->nullable(); // ["in_app","email"]
            $table->json('conditions')->nullable(); // e.g. {"min_days_overdue": 3}
            $table->string('title_template')->nullable();
            $table->text('body_template')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'event', 'is_active']);
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('in_app')->default(true);
            $table->boolean('email')->default(true);
            $table->boolean('sms')->default(false);
            $table->boolean('whatsapp')->default(false);
            $table->boolean('push')->default(false);
            $table->json('events')->nullable(); // event => bool; null = all enabled
            $table->timestamps();
        });

        Schema::create('delivery_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('message_id')->nullable()->constrained('messages')->nullOnDelete();
            $table->string('channel'); // in_app|email|sms|whatsapp|push
            $table->string('event')->nullable();
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->string('status')->default('sent'); // queued|sent|delivered|failed
            $table->text('error')->nullable();
            $table->string('related_type')->nullable();
            $table->string('related_id')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'channel', 'status']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('automation_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained('schools')->cascadeOnDelete();
            $table->string('name');
            $table->string('trigger'); // attendance_below_threshold|fee_overdue|admission_approved|leave_approved|student_passed
            $table->json('conditions')->nullable(); // e.g. {"threshold": 75, "min_days_overdue": 7}
            $table->json('actions')->nullable(); // e.g. ["notify_class_teacher","notify_parent"]
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['school_id', 'trigger', 'is_active']);
        });

        Schema::create('automation_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('automation_rule_id')->constrained('automation_rules')->cascadeOnDelete();
            $table->string('trigger_event');
            $table->string('status')->default('success'); // success|failed|partial
            $table->text('summary')->nullable();
            $table->text('error')->nullable();
            $table->integer('attempts')->default(1);
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->json('context')->nullable();
            $table->timestamps();
            $table->index(['automation_rule_id', 'status']);
        });

        // Calendar events gain the fields a real calendar needs; SchoolEvent
        // itself is reused (no duplicate calendar table).
        Schema::table('school_events', function (Blueprint $table) {
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('location')->nullable();
            $table->string('audience')->nullable(); // all|students|parents|teachers|staff
        });
    }

    public function down(): void
    {
        Schema::table('school_events', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'end_time', 'location', 'audience']);
        });
        Schema::dropIfExists('automation_runs');
        Schema::dropIfExists('automation_rules');
        Schema::dropIfExists('delivery_logs');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notification_rules');
        Schema::dropIfExists('message_recipients');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('message_templates');
    }
};
