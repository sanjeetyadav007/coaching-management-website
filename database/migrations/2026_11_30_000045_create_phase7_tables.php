<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 7 tables + the TOTP-secret encryption data migration.
     *
     * - mfa_recovery_codes: one-time MFA recovery codes (hashed, single-use).
     * - integration_logs: error/info log for third-party integrations.
     * - journal_counters: atomic per-school journal-entry sequence, so
     *   AccountingService::nextEntryNo() no longer counts rows + 1 (two
     *   concurrent posts could previously mint the same entry number and
     *   only fail on the unique index).
     * - Existing two_factor_secret values are encrypted in place: values
     *   that already decrypt are left alone, plaintext values are
     *   re-encrypted with the app key. Uses raw queries so the Eloquent
     *   `encrypted` cast on User never sees a plaintext value.
     */
    public function up(): void
    {
        Schema::create('mfa_recovery_codes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('code_hash');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'used_at']);
        });

        Schema::create('integration_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->nullable()->constrained('schools')->nullOnDelete();
            $table->string('integration', 60);
            $table->string('level', 20)->default('info');
            $table->text('message');
            $table->json('context')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'integration', 'created_at']);
        });

        Schema::create('journal_counters', function (Blueprint $table) {
            $table->foreignUuid('school_id')->primary()->constrained('schools')->cascadeOnDelete();
            $table->unsignedBigInteger('last_no')->default(0);
            $table->timestamps();
        });

        // Encrypt any plaintext TOTP secrets stored by earlier phases.
        // Runs on raw rows: the `encrypted` cast must never be asked to
        // decrypt a legacy plaintext value.
        $users = DB::table('users')->whereNotNull('two_factor_secret')->get(['id', 'two_factor_secret']);
        foreach ($users as $user) {
            $value = (string) $user->two_factor_secret;
            if ($value === '') {
                continue;
            }
            try {
                Crypt::decryptString($value);
                // Already encrypted — leave it alone.
                continue;
            } catch (\Throwable) {
                // Plaintext legacy value: encrypt it in place.
            }
            DB::table('users')->where('id', $user->id)->update([
                'two_factor_secret' => Crypt::encryptString($value),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_counters');
        Schema::dropIfExists('integration_logs');
        Schema::dropIfExists('mfa_recovery_codes');
        // NOTE: down() deliberately does NOT decrypt TOTP secrets back to
        // plaintext — that would reintroduce the vulnerability this phase
        // closes. The `encrypted` cast keeps working with the values as-is.
    }
};
