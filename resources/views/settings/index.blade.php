@extends('layouts.app')

@section('title', 'Settings')

@section('breadcrumbs')
    <x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Settings']]" />
@endsection

@section('content')
@php
    $school = $school ?? null;
    $settings = $settings ?? [];
    $holidays = $holidays ?? collect();
    $sessions = $sessions ?? collect();
    $get = function ($key, $default = null) use ($settings) {
        return $settings[$key] ?? $default;
    };
    $workingDays = $get('working_days', config('schoolos.default_settings.working_days', []));
    if (is_string($workingDays)) { $workingDays = json_decode($workingDays, true) ?: []; }
    $classLevels = $get('class_levels', config('schoolos.default_settings.class_levels', []));
    if (is_string($classLevels)) { $classLevels = json_decode($classLevels, true) ?: []; }
    $gradeBands = $get('grade_bands', ['A' => 90, 'B' => 75, 'C' => 60, 'D' => 45, 'F' => 0]);
    if (is_string($gradeBands)) { $gradeBands = json_decode($gradeBands, true) ?: []; }
@endphp

<div class="sos-page-header">
    <div>
        <h1 class="sos-page-title">School settings</h1>
        <p class="sos-page-subtitle">Configure your school profile, academic calendar, numbering and grading.</p>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Please fix the following:</strong>
        <ul class="mb-0 mt-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <x-sos-tabs :tabs="['school' => 'School Profile', 'academic' => 'Academic', 'numbering' => 'Numbering & IDs', 'grading' => 'Grading', 'holidays' => 'Holidays']" active="school">

        {{-- School Profile --}}
        <div id="tab-school" data-tab-pane>
            <x-sos-card title="School profile" subtitle="Identity and contact details shown across the platform.">
                <div class="row">
                    <div class="col-md-6"><x-sos-input label="School name" name="name" :value="$school->name ?? ''" required /></div>
                    <div class="col-md-6"><x-sos-input label="Registration number" name="registration_no" :value="$school->registration_no ?? ''" hint="As on the school registration certificate." /></div>
                    <div class="col-md-6">
                        <label class="sos-label" for="sos-logo">School logo</label>
                        <input type="file" name="logo" id="sos-logo" class="sos-input" accept="image/png,image/jpeg,image/svg+xml">
                        @if(!empty($school->logo_path))
                            <div class="sos-hint">Current logo: {{ $school->logo_path }}</div>
                        @else
                            <div class="sos-hint">PNG or JPG, up to 2 MB. Shown on report cards and the login page.</div>
                        @endif
                        @error('logo')<div class="sos-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6"><x-sos-input label="Principal name" name="principal_name" :value="$school->principal_name ?? ''" /></div>
                    <div class="col-12"><x-sos-input type="textarea" label="Address" name="address" :value="$school->address ?? ''" /></div>
                    <div class="col-md-4"><x-sos-input label="City" name="city" :value="$school->city ?? ''" /></div>
                    <div class="col-md-4"><x-sos-input label="State" name="state" :value="$school->state ?? ''" /></div>
                    <div class="col-md-4"><x-sos-input label="PIN code" name="pincode" :value="$school->pincode ?? ''" /></div>
                    <div class="col-md-4"><x-sos-input label="Country" name="country" :value="$school->country ?? 'IN'" /></div>
                    <div class="col-md-4"><x-sos-input label="Phone" name="phone" type="tel" :value="$school->phone ?? ''" /></div>
                    <div class="col-md-4"><x-sos-input label="Email" name="email" type="email" :value="$school->email ?? ''" /></div>
                    <div class="col-md-4"><x-sos-input label="Website" name="website" type="url" :value="$school->website ?? ''" /></div>
                    <div class="col-md-4"><x-sos-input label="Established year" name="established_year" type="number" :value="$school->established_year ?? ''" /></div>
                    <div class="col-md-4">
                        <x-sos-select label="Affiliation board" name="affiliation_board" :options="config('schoolos.affiliation_boards', [])" :value="$school->affiliation_board ?? ''" placeholder="Select board" />
                    </div>
                    <div class="col-md-4"><x-sos-input label="Affiliation number" name="affiliation_no" :value="$school->affiliation_no ?? ''" /></div>
                </div>
            </x-sos-card>
        </div>

        {{-- Academic --}}
        <div id="tab-academic" data-tab-pane class="d-none">
            <x-sos-card title="Academic settings" subtitle="Session, timings and the working week.">
                <div class="row">
                    <div class="col-md-6">
                        <x-sos-select label="Academic year" name="academic_session_id"
                            :options="$sessions->pluck('name', 'id')->toArray()"
                            :value="$sessions->firstWhere('is_current', true)->id ?? $sessions->first()->id ?? ''"
                            placeholder="Select session" />
                    </div>
                    <div class="col-md-3"><x-sos-input label="Session start date" name="session_start_date" type="date" :value="optional($sessions->firstWhere('is_current', true))->start_date ? \Carbon\Carbon::parse($sessions->firstWhere('is_current', true)->start_date)->format('Y-m-d') : ''" /></div>
                    <div class="col-md-3"><x-sos-input label="Session end date" name="session_end_date" type="date" :value="optional($sessions->firstWhere('is_current', true))->end_date ? \Carbon\Carbon::parse($sessions->firstWhere('is_current', true)->end_date)->format('Y-m-d') : ''" /></div>
                    <div class="col-md-3"><x-sos-input label="School start time" name="school_start_time" type="time" :value="$get('school_start_time', '08:00')" /></div>
                    <div class="col-md-3"><x-sos-input label="School end time" name="school_end_time" type="time" :value="$get('school_end_time', '15:00')" /></div>
                    <div class="col-md-3">
                        <x-sos-select label="Timezone" name="timezone" :options="config('schoolos.timezones', [])" :value="$school->timezone ?? 'Asia/Kolkata'" />
                    </div>
                    <div class="col-md-3">
                        <x-sos-select label="Currency" name="currency" :options="config('schoolos.currencies', [])" :value="$school->currency ?? 'INR'" />
                    </div>
                    <div class="col-md-3">
                        <x-sos-select label="Date format" name="date_format" :options="config('schoolos.date_formats', [])" :value="$school->date_format ?? 'd-m-Y'" />
                    </div>
                    <div class="col-12">
                        <span class="sos-label">Working days</span>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach(config('schoolos.working_days', []) as $day)
                                <label class="form-check-label d-flex align-items-center gap-2">
                                    <input type="checkbox" name="working_days[]" value="{{ $day }}" class="form-check-input m-0" @checked(in_array($day, (array) $workingDays))> {{ $day }}
                                </label>
                            @endforeach
                        </div>
                        @error('working_days')<div class="sos-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 mt-3">
                        <span class="sos-label">Class levels offered</span>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach(config('schoolos.class_levels', []) as $level)
                                <label class="form-check-label d-flex align-items-center gap-2">
                                    <input type="checkbox" name="class_levels[]" value="{{ $level }}" class="form-check-input m-0" @checked(in_array((string) $level, array_map('strval', (array) $classLevels)))>
                                    {{ $level === 'Nursery' || $level === 'LKG' || $level === 'UKG' ? $level : 'Class ' . $level }}
                                </label>
                            @endforeach
                        </div>
                        @error('class_levels')<div class="sos-error">{{ $message }}</div>@enderror
                    </div>
                </div>
            </x-sos-card>
        </div>

        {{-- Numbering & IDs --}}
        <div id="tab-numbering" data-tab-pane class="d-none">
            <x-sos-card title="Numbering & IDs" subtitle="Prefixes and formats used for receipts, admissions and ID cards.">
                <div class="row">
                    <div class="col-md-4"><x-sos-input label="Receipt prefix" name="receipt_prefix" :value="$get('receipt_prefix', 'RCPT')" hint="Example: RCPT-000123" /></div>
                    <div class="col-md-4"><x-sos-input label="Next receipt number" name="receipt_next_no" type="number" :value="$get('receipt_next_no', 1)" /></div>
                    <div class="col-md-4"><x-sos-input label="Admission prefix" name="admission_prefix" :value="$get('admission_prefix', 'ADM')" hint="Example: ADM-2026-001" /></div>
                    <div class="col-md-6"><x-sos-input label="Student ID format" name="student_id_format" :value="$get('student_id_format', 'STU-{YEAR}-{SEQ}')" hint="Use {YEAR} for the session year and {SEQ} for the running number." /></div>
                    <div class="col-md-6"><x-sos-input label="Employee ID format" name="employee_id_format" :value="$get('employee_id_format', 'EMP-{YEAR}-{SEQ}')" hint="Use {YEAR} for the joining year and {SEQ} for the running number." /></div>
                </div>
            </x-sos-card>
        </div>

        {{-- Grading --}}
        <div id="tab-grading" data-tab-pane class="d-none">
            <x-sos-card title="Grading configuration" subtitle="How marks are converted to grades and pass/fail.">
                <div class="row">
                    <div class="col-md-4">
                        <x-sos-select label="Grading scale" name="grading_scale" :options="config('schoolos.grading_scales', [])" :value="$get('grading_scale', 'percentage')" />
                    </div>
                    <div class="col-md-4"><x-sos-input label="Pass percentage" name="pass_percentage" type="number" min="0" max="100" :value="$get('pass_percentage', 33)" hint="Minimum percentage to pass a subject." /></div>
                    <div class="col-12">
                        <span class="sos-label">Grade bands (minimum percentage for each grade)</span>
                        <div class="row">
                            @foreach(['A', 'B', 'C', 'D', 'F'] as $grade)
                                <div class="col-6 col-md-2">
                                    <x-sos-input :label="'Grade ' . $grade" :name="'grade_bands[' . $grade . ']'" type="number" min="0" max="100" :value="$gradeBands[$grade] ?? ''" />
                                </div>
                            @endforeach
                        </div>
                        <p class="sos-hint">Grade F is the failing grade; its minimum is normally 0.</p>
                    </div>
                </div>
            </x-sos-card>
        </div>

        {{-- Holidays --}}
        <div id="tab-holidays" data-tab-pane class="d-none">
            <x-sos-card title="Holidays" subtitle="School holidays for the current session. These are stored as school events of type holiday.">
                <div id="holiday-list" class="d-flex flex-column gap-2 mb-3">
                    @forelse($holidays as $holiday)
                        <div class="d-flex gap-2 align-items-center holiday-row">
                            <input type="text" name="holidays[{{ $loop->index }}][title]" class="sos-input mb-0 flex-grow-1" value="{{ $holiday->title }}" placeholder="Holiday name" required>
                            <input type="date" name="holidays[{{ $loop->index }}][event_date]" class="sos-input mb-0" style="max-width:11rem" value="{{ optional($holiday->event_date)->format('Y-m-d') ?? $holiday->event_date }}" required>
                            <button type="button" class="sos-btn sos-btn-ghost sos-btn-sm" data-remove-holiday aria-label="Remove holiday"><i data-lucide="trash-2"></i></button>
                        </div>
                    @empty
                        <x-sos-empty-state icon="palmtree" title="No holidays added yet"
                            description="Add the holidays for this session below. They will appear on the dashboard calendar." />
                    @endforelse
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="sos-btn sos-btn-secondary sos-btn-md" id="add-holiday-btn"><i data-lucide="plus"></i> Add holiday</button>
                </div>
            </x-sos-card>
        </div>
    </x-sos-tabs>

    <div class="d-flex gap-2 mt-4">
        <x-sos-button type="submit" variant="primary" icon="save">Save settings</x-sos-button>
        <x-sos-button variant="secondary" href="{{ route('dashboard') }}">Cancel</x-sos-button>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var list = document.getElementById('holiday-list');
    var addBtn = document.getElementById('add-holiday-btn');
    var index = list ? list.querySelectorAll('.holiday-row').length : 0;
    if (addBtn && list) {
        addBtn.addEventListener('click', function () {
            var empty = list.querySelector('.sos-empty');
            if (empty) empty.remove();
            var row = document.createElement('div');
            row.className = 'd-flex gap-2 align-items-center holiday-row';
            row.innerHTML = '<input type="text" name="holidays[' + index + '][title]" class="sos-input mb-0 flex-grow-1" placeholder="Holiday name" required>' +
                '<input type="date" name="holidays[' + index + '][event_date]" class="sos-input mb-0" style="max-width:11rem" required>' +
                '<button type="button" class="sos-btn sos-btn-ghost sos-btn-sm" data-remove-holiday aria-label="Remove holiday"><i data-lucide="trash-2"></i></button>';
            list.appendChild(row);
            index++;
            if (window.lucide) lucide.createIcons();
        });
        list.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-remove-holiday]');
            if (btn) btn.closest('.holiday-row').remove();
        });
    }
});
</script>
@endpush
