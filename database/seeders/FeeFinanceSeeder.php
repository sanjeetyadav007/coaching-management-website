<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Account;
use App\Models\ExpenseCategory;
use App\Models\FeeHead;
use App\Models\FeeStructure;
use App\Models\School;
use App\Models\SchoolClass;
use App\Services\AccountingService;
use Illuminate\Database\Seeder;

class FeeFinanceSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::first();
        if (! $school) {
            return;
        }
        $session = AcademicSession::where('is_current', true)->first()
            ?? AcademicSession::where('school_id', $school->id)->first();
        if (! $session) {
            return;
        }

        // 1. The 13 configurable fee heads from the brief.
        $heads = [
            ['name' => 'Admission Fee', 'code' => 'ADMISSION', 'category' => 'admission'],
            ['name' => 'Tuition Fee', 'code' => 'TUITION', 'category' => 'tuition'],
            ['name' => 'Monthly Fee', 'code' => 'MONTHLY', 'category' => 'monthly'],
            ['name' => 'Annual Fee', 'code' => 'ANNUAL', 'category' => 'annual'],
            ['name' => 'Development Fee', 'code' => 'DEVELOPMENT', 'category' => 'development'],
            ['name' => 'Computer Fee', 'code' => 'COMPUTER', 'category' => 'computer'],
            ['name' => 'Examination Fee', 'code' => 'EXAMINATION', 'category' => 'examination'],
            ['name' => 'Library Fee', 'code' => 'LIBRARY', 'category' => 'library'],
            ['name' => 'Activity Fee', 'code' => 'ACTIVITY', 'category' => 'activity'],
            ['name' => 'Transport Fee', 'code' => 'TRANSPORT', 'category' => 'transport'],
            ['name' => 'Hostel Fee', 'code' => 'HOSTEL', 'category' => 'hostel'],
            ['name' => 'Laboratory Fee', 'code' => 'LABORATORY', 'category' => 'laboratory'],
            ['name' => 'Miscellaneous Fee', 'code' => 'MISC', 'category' => 'miscellaneous'],
        ];
        foreach ($heads as $head) {
            FeeHead::firstOrCreate(
                ['school_id' => $school->id, 'code' => $head['code']],
                ['name' => $head['name'], 'category' => $head['category'], 'is_active' => true]
            );
        }

        // 2. Default chart of accounts.
        foreach (AccountingService::defaultAccounts() as $account) {
            Account::firstOrCreate(
                ['school_id' => $school->id, 'code' => $account['code']],
                ['name' => $account['name'], 'type' => $account['type'], 'is_cash' => $account['is_cash'] ?? false, 'is_bank' => $account['is_bank'] ?? false, 'is_active' => true]
            );
        }

        // 3. Expense categories mapped to expense accounts.
        $categories = [
            ['name' => 'Salaries & Wages', 'account_code' => '5001'],
            ['name' => 'Utilities (Electricity & Water)', 'account_code' => '5002'],
            ['name' => 'Stationery & Printing', 'account_code' => '5003'],
            ['name' => 'Repairs & Maintenance', 'account_code' => '5004'],
            ['name' => 'Transport & Fuel', 'account_code' => '5005'],
            ['name' => 'Miscellaneous', 'account_code' => '5006'],
        ];
        foreach ($categories as $category) {
            ExpenseCategory::firstOrCreate(
                ['school_id' => $school->id, 'name' => $category['name']],
                ['account_code' => $category['account_code'], 'is_active' => true]
            );
        }

        // 4. Demo fee structures: monthly tuition per class (scaled by class
        // level) + an annual fee for every class. Demands are NOT generated
        // here — the generate engine does that on demand (duplicate-proof).
        $tuitionHead = FeeHead::where('school_id', $school->id)->where('code', 'TUITION')->first();
        $annualHead = FeeHead::where('school_id', $school->id)->where('code', 'ANNUAL')->first();
        if ($tuitionHead && $annualHead) {
            foreach (SchoolClass::where('school_id', $school->id)->get() as $class) {
                $level = is_numeric($class->name) ? (int) $class->name : 1;
                $monthlyPaise = (1500 + $level * 100) * 100;
                FeeStructure::firstOrCreate(
                    ['school_id' => $school->id, 'academic_session_id' => $session->id, 'fee_head_id' => $tuitionHead->id, 'class_id' => $class->id],
                    ['plan' => 'monthly', 'amount_paise' => $monthlyPaise, 'due_day' => 10, 'installments' => 1, 'late_fee_type' => 'per_day', 'late_fee_amount_paise' => 1000, 'grace_days' => 5, 'is_active' => true]
                );
                FeeStructure::firstOrCreate(
                    ['school_id' => $school->id, 'academic_session_id' => $session->id, 'fee_head_id' => $annualHead->id, 'class_id' => $class->id],
                    ['plan' => 'annual', 'amount_paise' => 200000, 'due_day' => 10, 'installments' => 1, 'late_fee_type' => 'none', 'grace_days' => 0, 'is_active' => true]
                );
            }
        }
    }
}
