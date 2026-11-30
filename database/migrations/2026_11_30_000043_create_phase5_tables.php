<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Phase 5 — Examinations, HR, payroll & school operations. */
    public function up(): void
    {
        Schema::create('grade_scales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->unique(['school_id', 'name']);
        });

        Schema::create('grade_scale_bands', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('grade_scale_id')->constrained()->cascadeOnDelete();
            $table->decimal('min_percentage', 5, 2);
            $table->decimal('max_percentage', 5, 2);
            $table->string('grade', 5);
            $table->decimal('grade_point', 3, 1)->default(0);
            $table->string('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('exam_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        Schema::create('exams', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('exam_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->foreignUuid('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignUuid('section_id')->nullable()->constrained()->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status')->default('draft'); // draft|scheduled|ongoing|completed|published
            $table->timestamp('published_at')->nullable();
            $table->foreignUuid('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->index(['school_id', 'academic_session_id', 'class_id']);
        });

        Schema::create('exam_subjects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->constrained()->cascadeOnDelete();
            $table->integer('max_marks')->default(100);
            $table->integer('passing_marks')->default(33);
            $table->date('exam_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->foreignUuid('classroom_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('invigilator_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamps();
            $table->unique(['exam_id', 'subject_id']);
        });

        Schema::create('exam_marks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('exam_subject_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->decimal('marks_obtained', 6, 2)->nullable();
            $table->boolean('is_absent')->default(false);
            $table->boolean('verified')->default(false);
            $table->foreignUuid('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignUuid('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['exam_subject_id', 'student_id']);
        });

        Schema::create('exam_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->decimal('total_marks', 8, 2)->default(0);
            $table->decimal('max_marks', 8, 2)->default(0);
            $table->decimal('percentage', 5, 2)->default(0);
            $table->string('grade', 5)->nullable();
            $table->decimal('gpa', 3, 2)->nullable();
            $table->integer('rank')->nullable();
            $table->string('status')->default('fail'); // pass|fail
            $table->decimal('attendance_percentage', 5, 2)->nullable();
            $table->text('teacher_remarks')->nullable();
            $table->text('principal_remarks')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
            $table->unique(['exam_id', 'student_id']);
            $table->index(['exam_id', 'rank']);
        });

        Schema::create('result_corrections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('exam_result_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('exam_mark_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('old_marks', 6, 2)->nullable();
            $table->decimal('new_marks', 6, 2)->nullable();
            $table->text('reason');
            $table->string('status')->default('pending'); // pending|approved|rejected
            $table->foreignUuid('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('designations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('department_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('code');
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        Schema::create('job_postings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->foreignUuid('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('designation_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description')->nullable();
            $table->unsignedInteger('vacancies')->default(1);
            $table->string('status')->default('open'); // open|closed
            $table->date('closing_date')->nullable();
            $table->timestamps();
        });

        Schema::create('job_applications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('job_posting_id')->constrained()->cascadeOnDelete();
            $table->string('applicant_name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('resume_path')->nullable();
            $table->string('status')->default('applied'); // applied|shortlisted|interviewed|selected|rejected
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('interviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('job_application_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('interviewer_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->dateTime('scheduled_at');
            $table->string('mode')->default('in-person');
            $table->string('status')->default('scheduled'); // scheduled|completed|cancelled
            $table->text('feedback')->nullable();
            $table->decimal('rating', 3, 1)->nullable();
            $table->timestamps();
        });

        Schema::create('employee_contracts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained()->cascadeOnDelete();
            $table->string('contract_type');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->bigInteger('salary_paise')->default(0);
            $table->text('terms')->nullable();
            $table->string('status')->default('active'); // active|expired|terminated
            $table->string('document_path')->nullable();
            $table->timestamps();
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->decimal('days_per_year', 5, 1)->default(12);
            $table->boolean('carry_forward')->default(false);
            $table->boolean('is_paid')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('leave_type_id')->constrained()->cascadeOnDelete();
            $table->string('year');
            $table->decimal('allocated_days', 5, 1)->default(0);
            $table->decimal('used_days', 5, 1)->default(0);
            $table->timestamps();
            $table->unique(['employee_id', 'leave_type_id', 'year']);
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('leave_type_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('days', 5, 1);
            $table->text('reason');
            $table->string('status')->default('pending'); // pending|approved|rejected
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('appraisals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('period');
            $table->decimal('rating', 3, 1)->nullable();
            $table->text('strengths')->nullable();
            $table->text('improvements')->nullable();
            $table->foreignUuid('reviewer_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('status')->default('draft'); // draft|submitted|approved
            $table->timestamps();
        });

        Schema::create('employee_exits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('employee_id')->constrained()->cascadeOnDelete();
            $table->date('resignation_date');
            $table->date('last_working_date')->nullable();
            $table->text('reason')->nullable();
            $table->string('type')->default('resignation'); // resignation|termination|retirement
            $table->string('status')->default('pending'); // pending|approved|completed
            $table->text('exit_notes')->nullable();
            $table->string('clearance_status')->default('pending');
            $table->timestamps();
        });

        Schema::create('staff_attendance', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('employee_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('status')->default('present'); // present|absent|late|half_day|leave
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'date']);
        });

        Schema::create('salary_structures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->bigInteger('basic_paise')->default(0);
            $table->date('effective_from')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('salary_components', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('salary_structure_id')->constrained()->cascadeOnDelete();
            $table->string('kind'); // allowance|deduction
            $table->string('name');
            $table->string('calculation_type')->default('fixed'); // fixed|percentage_of_basic
            $table->bigInteger('amount_paise')->nullable();
            $table->decimal('percent', 5, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('month'); // YYYY-MM
            $table->string('status')->default('draft'); // draft|approved|paid
            $table->foreignUuid('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'month']);
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('salary_structure_id')->nullable()->constrained()->nullOnDelete();
            $table->bigInteger('basic_paise')->default(0);
            $table->bigInteger('allowances_paise')->default(0);
            $table->bigInteger('deductions_paise')->default(0);
            $table->bigInteger('bonus_paise')->default(0);
            $table->bigInteger('overtime_paise')->default(0);
            $table->bigInteger('leave_deduction_paise')->default(0);
            $table->bigInteger('tax_paise')->default(0);
            $table->bigInteger('gross_paise')->default(0);
            $table->bigInteger('net_paise')->default(0);
            $table->json('breakdown')->nullable();
            $table->string('status')->default('draft'); // draft|approved|paid
            $table->timestamps();
            $table->unique(['payroll_run_id', 'employee_id']);
        });

        Schema::create('vehicles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('registration_no');
            $table->string('name');
            $table->string('type')->default('bus');
            $table->string('make_model')->nullable();
            $table->unsignedInteger('capacity')->default(0);
            $table->string('fuel_type')->default('diesel');
            $table->string('status')->default('active'); // active|maintenance|inactive
            $table->date('insurance_expiry')->nullable();
            $table->date('fitness_expiry')->nullable();
            $table->string('gps_device_id')->nullable();
            $table->string('gps_status')->default('not_connected'); // not_connected|connected
            $table->timestamps();
            $table->unique(['school_id', 'registration_no']);
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('license_no');
            $table->date('license_expiry')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('transport_routes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->foreignUuid('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->string('start_point')->nullable();
            $table->string('end_point')->nullable();
            $table->bigInteger('fee_paise')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        Schema::create('route_stops', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('transport_route_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->decimal('distance_km', 6, 2)->nullable();
            $table->time('pickup_time')->nullable();
            $table->timestamps();
        });

        Schema::create('transport_allocations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('transport_route_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('route_stop_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('active');
            $table->timestamps();
            $table->unique(['student_id', 'academic_session_id', 'transport_route_id'], 'trans_alloc_stud_sess_route_unique');
        });

        Schema::create('vehicle_maintenance', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->text('description')->nullable();
            $table->bigInteger('cost_paise')->default(0);
            $table->date('service_date');
            $table->date('next_service_date')->nullable();
            $table->string('vendor')->nullable();
            $table->timestamps();
        });

        Schema::create('fuel_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('fuel_date');
            $table->decimal('litres', 8, 2)->default(0);
            $table->bigInteger('cost_paise')->default(0);
            $table->unsignedInteger('odometer_km')->nullable();
            $table->timestamps();
        });

        Schema::create('insurance_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('provider');
            $table->string('policy_no');
            $table->date('start_date');
            $table->date('end_date');
            $table->bigInteger('premium_paise')->default(0);
            $table->timestamps();
        });

        Schema::create('transport_attendance', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('transport_route_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('status')->default('present');
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'transport_route_id', 'date']);
        });

        Schema::create('book_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        Schema::create('books', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('book_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('isbn')->nullable();
            $table->string('author')->nullable();
            $table->string('publisher')->nullable();
            $table->string('edition')->nullable();
            $table->unsignedInteger('published_year')->nullable();
            $table->unsignedInteger('total_copies')->default(1);
            $table->unsignedInteger('available_copies')->default(1);
            $table->string('shelf_location')->nullable();
            $table->bigInteger('price_paise')->default(0);
            $table->timestamps();
            $table->index(['school_id', 'title']);
        });

        Schema::create('library_members', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('member_type'); // student|employee
            $table->foreignUuid('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->string('membership_no');
            $table->string('status')->default('active');
            $table->timestamps();
            $table->unique(['school_id', 'membership_no']);
        });

        Schema::create('book_issues', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('book_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('library_member_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->nullable()->constrained()->nullOnDelete();
            $table->date('issue_date');
            $table->date('due_date');
            $table->date('return_date')->nullable();
            $table->string('status')->default('issued'); // issued|returned|overdue
            $table->bigInteger('fine_paise')->default(0);
            $table->unsignedInteger('renewed_count')->default(0);
            $table->timestamps();
        });

        Schema::create('book_reservations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('book_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('library_member_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('pending'); // pending|fulfilled|cancelled
            $table->dateTime('reserved_at');
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hostels', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type')->default('boys'); // boys|girls
            $table->foreignUuid('warden_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('address')->nullable();
            $table->unsignedInteger('capacity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('hostel_rooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('hostel_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('floor')->default(0);
            $table->string('room_no');
            $table->unsignedInteger('capacity')->default(1);
            $table->string('status')->default('available');
            $table->timestamps();
            $table->unique(['hostel_id', 'room_no']);
        });

        Schema::create('hostel_beds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('hostel_room_id')->constrained()->cascadeOnDelete();
            $table->string('bed_no');
            $table->foreignUuid('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('vacant'); // vacant|occupied|maintenance
            $table->timestamps();
            $table->unique(['hostel_room_id', 'bed_no']);
        });

        Schema::create('hostel_allocations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('hostel_bed_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('hostel_room_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->date('allocated_date');
            $table->date('vacated_date')->nullable();
            $table->string('status')->default('active'); // active|vacated
            $table->timestamps();
        });

        Schema::create('hostel_attendance', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('hostel_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('status')->default('present');
            $table->text('remarks')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'hostel_id', 'date']);
        });

        Schema::create('hostel_visitors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('hostel_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->string('visitor_name');
            $table->string('relation')->nullable();
            $table->string('phone')->nullable();
            $table->date('visit_date');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->text('purpose')->nullable();
            $table->timestamps();
        });

        Schema::create('hostel_maintenance_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('hostel_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('hostel_room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('requested_by_student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignUuid('requested_by_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status')->default('open'); // open|in_progress|resolved
            $table->string('priority')->default('normal');
            $table->timestamps();
        });

        Schema::create('inventory_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code');
            $table->timestamps();
            $table->unique(['school_id', 'code']);
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('inventory_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('sku');
            $table->string('unit')->default('pcs');
            $table->decimal('stock_qty', 10, 2)->default(0);
            $table->decimal('reorder_level', 10, 2)->default(0);
            $table->bigInteger('unit_price_paise')->default(0);
            $table->string('location')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'sku']);
        });

        Schema::create('vendors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('contact_person')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('gstin')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('requested_by')->constrained('users')->cascadeOnDelete();
            $table->decimal('quantity', 10, 2);
            $table->string('status')->default('pending'); // pending|approved|rejected
            $table->text('reason')->nullable();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('vendor_id')->constrained()->cascadeOnDelete();
            $table->string('po_number');
            $table->date('order_date');
            $table->date('expected_date')->nullable();
            $table->string('status')->default('draft'); // draft|sent|received|cancelled
            $table->bigInteger('total_paise')->default(0);
            $table->timestamps();
            $table->unique(['school_id', 'po_number']);
        });

        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 10, 2);
            $table->bigInteger('unit_price_paise')->default(0);
            $table->decimal('received_qty', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('goods_received_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('purchase_order_id')->constrained()->cascadeOnDelete();
            $table->date('received_date');
            $table->foreignUuid('received_by')->constrained('users')->cascadeOnDelete();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // increase|decrease
            $table->decimal('quantity', 10, 2);
            $table->text('reason');
            $table->foreignUuid('adjusted_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('stock_issues', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->string('issued_to_type'); // student|employee|department
            $table->foreignUuid('issued_to_id')->nullable();
            $table->string('issued_to_name')->nullable();
            $table->decimal('quantity', 10, 2);
            $table->date('issue_date');
            $table->date('return_date')->nullable();
            $table->string('status')->default('issued'); // issued|returned
            $table->timestamps();
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('inventory_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('asset_tag');
            $table->string('name');
            $table->string('category')->nullable();
            $table->date('purchase_date')->nullable();
            $table->bigInteger('cost_paise')->default(0);
            $table->string('status')->default('available'); // available|allocated|maintenance|retired
            $table->string('location')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'asset_tag']);
        });

        Schema::create('asset_allocations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('asset_id')->constrained()->cascadeOnDelete();
            $table->string('allocated_to_type');
            $table->foreignUuid('allocated_to_id')->nullable();
            $table->string('allocated_to_name')->nullable();
            $table->date('allocated_date');
            $table->date('returned_date')->nullable();
            $table->string('status')->default('allocated');
            $table->timestamps();
        });

        Schema::create('asset_maintenance', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('asset_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->text('description')->nullable();
            $table->bigInteger('cost_paise')->default(0);
            $table->date('maintenance_date');
            $table->date('next_date')->nullable();
            $table->timestamps();
        });

        Schema::create('certificate_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('title');
            $table->text('body_template');
            $table->boolean('is_active')->default(true);
            $table->string('signature_label_1')->default('Principal');
            $table->string('signature_label_2')->default('Class Teacher');
            $table->timestamps();
            $table->unique(['school_id', 'type']);
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('certificate_no');
            $table->string('type');
            $table->foreignUuid('student_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->date('issued_date');
            $table->foreignUuid('issued_by')->constrained('users')->cascadeOnDelete();
            $table->string('verification_code');
            $table->string('status')->default('active'); // active|revoked
            $table->json('details')->nullable();
            $table->timestamps();
            $table->unique(['school_id', 'certificate_no']);
            $table->unique(['verification_code']);
        });

        Schema::create('certificate_counters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('school_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('prefix');
            $table->unsignedInteger('next_no')->default(1);
            $table->timestamps();
            $table->unique(['school_id', 'type']);
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_counters');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('certificate_templates');
        Schema::dropIfExists('asset_maintenance');
        Schema::dropIfExists('asset_allocations');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('stock_issues');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('goods_received_notes');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('purchase_requests');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('inventory_categories');
        Schema::dropIfExists('hostel_maintenance_requests');
        Schema::dropIfExists('hostel_visitors');
        Schema::dropIfExists('hostel_attendance');
        Schema::dropIfExists('hostel_allocations');
        Schema::dropIfExists('hostel_beds');
        Schema::dropIfExists('hostel_rooms');
        Schema::dropIfExists('hostels');
        Schema::dropIfExists('book_reservations');
        Schema::dropIfExists('book_issues');
        Schema::dropIfExists('library_members');
        Schema::dropIfExists('books');
        Schema::dropIfExists('book_categories');
        Schema::dropIfExists('transport_attendance');
        Schema::dropIfExists('insurance_records');
        Schema::dropIfExists('fuel_records');
        Schema::dropIfExists('vehicle_maintenance');
        Schema::dropIfExists('transport_allocations');
        Schema::dropIfExists('route_stops');
        Schema::dropIfExists('transport_routes');
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('vehicles');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('salary_components');
        Schema::dropIfExists('salary_structures');
        Schema::dropIfExists('staff_attendance');
        Schema::dropIfExists('employee_exits');
        Schema::dropIfExists('appraisals');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('employee_contracts');
        Schema::dropIfExists('interviews');
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('job_postings');
        Schema::dropIfExists('designations');
        Schema::dropIfExists('result_corrections');
        Schema::dropIfExists('exam_results');
        Schema::dropIfExists('exam_marks');
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('exam_categories');
        Schema::dropIfExists('grade_scale_bands');
        Schema::dropIfExists('grade_scales');
    }
};
