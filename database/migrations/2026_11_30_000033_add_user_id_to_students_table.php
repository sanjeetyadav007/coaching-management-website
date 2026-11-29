<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Phase 3 gap fix: link a student record to its login account so a
     *  signed-in Student sees their own record instead of an empty list. */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->foreignUuid('user_id')->nullable()->after('admission_id')
                ->constrained('users')->nullOnDelete();
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
