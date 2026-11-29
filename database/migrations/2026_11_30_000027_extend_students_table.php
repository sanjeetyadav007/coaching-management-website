<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('student_id')->nullable()->unique()->after('admission_no');
            $table->string('photo_path')->nullable()->after('student_id');
            $table->string('blood_group')->nullable()->after('gender');
            $table->string('phone')->nullable()->after('blood_group');
            $table->string('email')->nullable()->after('phone');
            $table->string('address')->nullable()->after('email');
            $table->string('city')->nullable()->after('address');
            $table->string('state')->nullable()->after('city');
            $table->string('pincode', 10)->nullable()->after('state');
            $table->string('house')->nullable()->after('pincode');
            $table->string('previous_school')->nullable()->after('house');
            $table->string('previous_class')->nullable()->after('previous_school');
            $table->text('medical_info')->nullable()->after('previous_class');
            $table->string('emergency_contact_name')->nullable()->after('medical_info');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
            $table->index(['first_name', 'last_name', 'date_of_birth']);
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['student_id', 'photo_path', 'blood_group', 'phone', 'email', 'address', 'city', 'state', 'pincode', 'house', 'previous_school', 'previous_class', 'medical_info', 'emergency_contact_name', 'emergency_contact_phone']);
        });
    }
};
