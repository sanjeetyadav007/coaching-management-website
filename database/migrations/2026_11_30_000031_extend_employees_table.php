<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->after('last_name');
            $table->string('gender')->nullable()->after('date_of_birth');
            $table->string('blood_group')->nullable()->after('gender');
            $table->string('phone')->nullable()->after('blood_group');
            $table->string('email')->nullable()->after('phone');
            $table->string('address')->nullable()->after('email');
            $table->text('qualifications')->nullable()->after('designation');
            $table->integer('experience_years')->nullable()->after('qualifications');
            $table->date('joining_date')->nullable()->after('experience_years');
            $table->date('leaving_date')->nullable()->after('joining_date');
            $table->string('contract_type')->nullable()->after('leaving_date');
            $table->date('contract_end_date')->nullable()->after('contract_type');
            $table->string('staff_category')->nullable()->after('contract_end_date');
            $table->string('photo_path')->nullable()->after('staff_category');
            $table->string('emergency_contact_name')->nullable()->after('photo_path');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['date_of_birth', 'gender', 'blood_group', 'phone', 'email', 'address', 'qualifications', 'experience_years', 'joining_date', 'leaving_date', 'contract_type', 'contract_end_date', 'staff_category', 'photo_path', 'emergency_contact_name', 'emergency_contact_phone']);
        });
    }
};
