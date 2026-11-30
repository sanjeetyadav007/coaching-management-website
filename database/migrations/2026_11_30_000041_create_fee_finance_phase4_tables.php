<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 4 — Fees & Finance ERP: new tables.
     * Money is integer paise everywhere (never floats). Existing minimal
     * fee_demands / fee_payments tables are EXTENDED in 000042, not replaced.
     */
    public function up(): void
    {
        Schema::create('fee_heads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->string('category');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['school_id', 'code']);
        });

        Schema::create('fee_structures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('fee_head_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignUuid('section_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan')->default('monthly'); // monthly|quarterly|half-yearly|annual|one-time|custom
            $table->bigInteger('amount_paise')->default(0);
            $table->unsignedTinyInteger('due_day')->nullable();
            $table->unsignedInteger('installments')->default(1);
            $table->date('first_due_date')->nullable();
            $table->string('late_fee_type')->default('none'); // none|flat|per_day|percentage
            $table->bigInteger('late_fee_amount_paise')->default(0);
            $table->decimal('late_fee_percent', 5, 2)->default(0);
            $table->unsignedInteger('grace_days')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['school_id', 'academic_session_id', 'fee_head_id']);
        });

        Schema::create('fee_structure_installments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('fee_structure_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('installment_no');
            $table->date('due_date');
            $table->bigInteger('amount_paise')->default(0);
            $table->timestamps();
            $table->unique(['fee_structure_id', 'installment_no'], 'fee_struct_inst_unique');
        });

        Schema::create('fee_concessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('fee_head_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type'); // percentage|fixed|sibling|staff|scholarship|assistance
            $table->decimal('percent', 5, 2)->nullable();
            $table->bigInteger('amount_paise')->default(0);
            $table->string('status')->default('pending'); // pending|approved|rejected
            $table->text('reason')->nullable();
            $table->foreignUuid('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('fee_ledger_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('entry_type'); // demand|payment|concession|adjustment|refund|late_fee|advance
            $table->string('reference_type')->nullable();
            $table->uuid('reference_id')->nullable();
            $table->bigInteger('amount_paise'); // signed: + charge, - credit
            $table->bigInteger('balance_paise'); // running balance after this entry
            $table->text('narration')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['student_id', 'academic_session_id']);
        });

        Schema::create('fee_payment_allocations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('fee_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('fee_demand_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('amount_paise')->default(0);
            $table->timestamps();
            $table->unique(['fee_payment_id', 'fee_demand_id']);
        });

        Schema::create('fee_refunds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('fee_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('amount_paise');
            $table->text('reason')->nullable();
            $table->string('status')->default('pending'); // pending|approved|processed|rejected
            $table->foreignUuid('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->string('gateway_refund_id')->nullable();
            $table->timestamps();
        });

        Schema::create('fee_receipt_counters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('prefix')->default('RCPT');
            $table->bigInteger('next_no')->default(1);
            $table->timestamps();
            $table->unique(['school_id', 'prefix']);
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('code');
            $table->string('name');
            $table->string('type'); // asset|liability|income|expense|equity
            $table->foreignUuid('parent_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->boolean('is_cash')->default(false);
            $table->boolean('is_bank')->default(false);
            $table->bigInteger('opening_balance_paise')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('entry_no');
            $table->string('voucher_type')->default('journal'); // journal|payment|receipt|expense|contra
            $table->date('entry_date');
            $table->text('narration')->nullable();
            $table->string('source_type')->nullable();
            $table->uuid('source_id')->nullable();
            $table->string('status')->default('posted'); // draft|posted
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'entry_no']);
        });

        Schema::create('journal_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('journal_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('account_id')->constrained()->cascadeOnDelete();
            $table->bigInteger('debit_paise')->default(0);
            $table->bigInteger('credit_paise')->default(0);
            $table->text('narration')->nullable();
            $table->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('account_code')->nullable(); // expense account code (5001…) this category posts to
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('expense_category_id')->constrained()->cascadeOnDelete();
            $table->string('vendor_name')->nullable();
            $table->string('bill_no')->nullable();
            $table->date('bill_date')->nullable();
            $table->bigInteger('amount_paise')->default(0);
            $table->string('status')->default('pending'); // pending|approved|rejected|paid
            $table->string('payment_method')->nullable();
            $table->string('attachment_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignUuid('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->foreignUuid('journal_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bank_reconciliations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('account_id')->constrained()->cascadeOnDelete();
            $table->date('statement_date');
            $table->bigInteger('statement_balance_paise');
            $table->bigInteger('book_balance_paise');
            $table->bigInteger('difference_paise');
            $table->string('status')->default('draft'); // draft|reconciled
            $table->text('notes')->nullable();
            $table->foreignUuid('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('razorpay_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->string('razorpay_order_id')->unique()->nullable();
            $table->bigInteger('amount_paise');
            $table->string('currency')->default('INR');
            $table->string('status')->default('created'); // created|paid|failed|cancelled|refunded
            $table->text('fee_demand_ids')->nullable(); // JSON array of demand ids
            $table->string('receipt_no')->nullable();
            $table->string('razorpay_payment_id')->nullable();
            $table->string('razorpay_signature')->nullable();
            $table->foreignUuid('fee_payment_id')->nullable()->constrained()->nullOnDelete();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        Schema::create('razorpay_webhook_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('event_id')->unique();
            $table->string('event_type');
            $table->text('payload');
            $table->boolean('signature_valid')->default(false);
            $table->boolean('processed')->default(false);
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('razorpay_webhook_logs');
        Schema::dropIfExists('razorpay_orders');
        Schema::dropIfExists('bank_reconciliations');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('fee_receipt_counters');
        Schema::dropIfExists('fee_refunds');
        Schema::dropIfExists('fee_payment_allocations');
        Schema::dropIfExists('fee_ledger_entries');
        Schema::dropIfExists('fee_concessions');
        Schema::dropIfExists('fee_structure_installments');
        Schema::dropIfExists('fee_structures');
        Schema::dropIfExists('fee_heads');
    }
};
