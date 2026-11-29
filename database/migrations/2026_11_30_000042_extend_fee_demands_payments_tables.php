<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 4 — EXTEND the minimal Phase 1 fee_demands / fee_payments
     * tables (do not create duplicates). Money moves to integer paise;
     * the legacy decimal `amount` column is kept in sync by the models
     * for the Phase 1 dashboard metrics.
     */
    public function up(): void
    {
        Schema::table('fee_demands', function (Blueprint $table) {
            $table->foreignUuid('fee_head_id')->nullable()->after('fee_head')->constrained()->nullOnDelete();
            $table->foreignUuid('fee_structure_id')->nullable()->after('fee_head_id')->constrained()->nullOnDelete();
            $table->unsignedInteger('installment_no')->default(1)->after('fee_structure_id');
            $table->string('billing_period')->default('')->after('billing_month');
            $table->bigInteger('amount_paise')->default(0)->after('amount');
            $table->bigInteger('concession_paise')->default(0)->after('amount_paise');
            $table->bigInteger('late_fee_paise')->default(0)->after('concession_paise');
            $table->timestamp('waived_at')->nullable()->after('status');
            $table->timestamp('cancelled_at')->nullable()->after('waived_at');
            $table->text('notes')->nullable()->after('cancelled_at');
            // Duplicate-proof demand generation (DB level, not just app level).
            $table->unique(['school_id', 'student_id', 'fee_head', 'billing_period', 'installment_no'], 'fee_demands_unique_period');
        });

        Schema::table('fee_payments', function (Blueprint $table) {
            $table->foreignUuid('school_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignUuid('student_id')->nullable()->after('school_id')->constrained()->nullOnDelete();
            $table->foreignUuid('academic_session_id')->nullable()->after('student_id')->constrained()->nullOnDelete();
            $table->string('idempotency_key')->nullable()->unique()->after('receipt_no');
            $table->string('status')->default('verified')->after('method'); // pending|verified|cancelled|refunded
            $table->string('reference_no')->nullable()->after('status');
            $table->string('cheque_no')->nullable()->after('reference_no');
            $table->date('cheque_date')->nullable()->after('cheque_no');
            $table->string('gateway_order_id')->nullable()->after('cheque_date');
            $table->string('gateway_payment_id')->nullable()->after('gateway_order_id');
            $table->bigInteger('amount_paise')->default(0)->after('amount');
            $table->foreignUuid('verified_by')->nullable()->after('amount_paise')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->timestamp('cancelled_at')->nullable()->after('verified_at');
            $table->foreignUuid('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable()->after('cancelled_by');
            $table->boolean('is_advance')->default(false)->after('remarks');
        });

        // A payment may be an advance or span several demands, so the single
        // legacy demand link becomes nullable.
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->uuid('fee_demand_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->uuid('fee_demand_id')->nullable(false)->change();
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn([
                'school_id', 'student_id', 'academic_session_id', 'idempotency_key',
                'status', 'reference_no', 'cheque_no', 'cheque_date', 'gateway_order_id',
                'gateway_payment_id', 'amount_paise', 'verified_by', 'verified_at',
                'cancelled_at', 'cancelled_by', 'remarks', 'is_advance',
            ]);
        });

        Schema::table('fee_demands', function (Blueprint $table) {
            $table->dropUnique('fee_demands_unique_period');
            $table->dropColumn([
                'fee_head_id', 'fee_structure_id', 'installment_no', 'billing_period',
                'amount_paise', 'concession_paise', 'late_fee_paise', 'waived_at',
                'cancelled_at', 'notes',
            ]);
        });
    }
};
