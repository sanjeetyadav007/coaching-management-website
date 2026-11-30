@extends('layouts.app')
@section('title', 'Analytics')
@section('breadcrumbs')<x-sos-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Analytics']]" />@endsection
@section('content')
<div class="sos-page-header"><div><h1 class="sos-page-title">Analytics — {{ ucfirst(str_replace('_', ' ', $role)) }}</h1><p class="sos-page-subtitle">{{ $school->name }} · {{ $session?->name ?? 'No current session' }} · Every figure below is a live query.</p></div></div>

@if($role === 'super_admin')
<div class="row g-3 mb-3">
<div class="col-md-3"><x-sos-stat-card label="Schools" :value="$data['schools']" icon="building" /></div>
<div class="col-md-3"><x-sos-stat-card label="Total Strength" :value="$data['total_strength']" icon="users" /></div>
<div class="col-md-3"><x-sos-stat-card label="Admissions (session)" :value="$data['admissions_session']" icon="user-plus" /></div>
<div class="col-md-3"><x-sos-stat-card label="Overall Attendance" :value="($data['overall_attendance_pct'] ?? '—').'%'" icon="calendar-check" /></div>
<div class="col-md-3"><x-sos-stat-card label="Fee Collected" :value="'₹'.number_format($data['fee_collected'], 2)" icon="wallet" /></div>
<div class="col-md-3"><x-sos-stat-card label="Outstanding Fees" :value="'₹'.number_format($data['fee_outstanding'], 2)" icon="alert-circle" /></div>
<div class="col-md-3"><x-sos-stat-card label="Employees" :value="$data['employees']" icon="briefcase" /></div>
<div class="col-md-3"><x-sos-stat-card label="Avg Exam %" :value="$data['avg_exam_percentage'] ?? '—'" icon="award" /></div>
</div>
<x-sos-card title="Attendance — last 7 days"><p class="mb-0">Present: {{ implode(', ', $data['attendance_trend']['present']) }} · Absent: {{ implode(', ', $data['attendance_trend']['absent']) }} ({{ implode(' | ', $data['attendance_trend']['labels']) }})</p></x-sos-card>

@elseif($role === 'principal')
<div class="row g-3 mb-3">
<div class="col-md-3"><x-sos-stat-card label="Students" :value="$data['students']" icon="users" /></div>
<div class="col-md-3"><x-sos-stat-card label="Teachers" :value="$data['teachers']" icon="graduation-cap" /></div>
<div class="col-md-3"><x-sos-stat-card label="Attendance Today" :value="($data['attendance_today']['present'] ?? 0).' present / '.($data['attendance_today']['absent'] ?? 0).' absent'" icon="calendar-check" /></div>
<div class="col-md-3"><x-sos-stat-card label="Staff Present Today" :value="$data['staff_attendance_today']['present'].' / '.$data['staff_attendance_today']['total']" icon="briefcase" /></div>
<div class="col-md-3"><x-sos-stat-card label="Avg Exam %" :value="$data['avg_exam_percentage'] ?? '—'" icon="award" /></div>
<div class="col-md-3"><x-sos-stat-card label="Pass %" :value="$data['pass_percentage'] ?? '—'" icon="check-circle" /></div>
<div class="col-md-3"><x-sos-stat-card label="Fee Collected" :value="'₹'.number_format($data['fee_collected'], 2)" icon="wallet" /></div>
<div class="col-md-3"><x-sos-stat-card label="Outstanding Fees" :value="'₹'.number_format($data['fee_outstanding'], 2)" icon="alert-circle" /></div>
</div>
@if(!empty($data['low_attendance']))<x-sos-card title="Students below 75% attendance"><x-sos-table :headers="['Student', 'Attendance %']">@foreach($data['low_attendance'] as $row)<tr><td>{{ $row['student']->fullName() }}</td><td>{{ $row['stats']['percentage'] }}%</td></tr>@endforeach</x-sos-table></x-sos-card>@endif

@elseif($role === 'accountant')
<div class="row g-3 mb-3">
<div class="col-md-3"><x-sos-stat-card label="Collected Today" :value="'₹'.number_format($data['collected_today'], 2)" icon="wallet" /></div>
<div class="col-md-3"><x-sos-stat-card label="Collected This Month" :value="'₹'.number_format($data['collected_month'], 2)" icon="wallet" /></div>
<div class="col-md-3"><x-sos-stat-card label="Outstanding" :value="'₹'.\App\Support\Money::fromPaise($data['outstanding_paise'])" icon="alert-circle" /></div>
<div class="col-md-3"><x-sos-stat-card label="Defaulters" :value="$data['defaulters_count'].' students'" icon="users" /></div>
<div class="col-md-3"><x-sos-stat-card label="Refunds (processed)" :value="'₹'.\App\Support\Money::fromPaise($data['refunds_paise'])" icon="rotate-ccw" /></div>
<div class="col-md-3"><x-sos-stat-card label="Income (session)" :value="'₹'.\App\Support\Money::fromPaise($data['income_paise'])" icon="trending-up" /></div>
<div class="col-md-3"><x-sos-stat-card label="Expenses" :value="'₹'.\App\Support\Money::fromPaise($data['expenses_paise'])" icon="receipt" /></div>
<div class="col-md-3"><x-sos-stat-card label="Cash & Bank" :value="'₹'.\App\Support\Money::fromPaise($data['cash_bank_total_paise'])" icon="landmark" /></div>
</div>
<x-sos-card title="Collections by fee head"><x-sos-table :headers="['Fee Head', 'Payments', 'Collected']">@foreach($data['by_head'] as $r)<tr><td>{{ $r->head }}</td><td>{{ $r->payments }}</td><td>₹{{ \App\Support\Money::fromPaise((int) $r->total_paise) }}</td></tr>@endforeach</x-sos-table></x-sos-card>
<x-sos-card title="Cash & bank balances"><x-sos-table :headers="['Account', 'Balance']">@foreach($data['cash_bank_accounts'] as $a)<tr><td>{{ $a['name'] }}</td><td>₹{{ \App\Support\Money::fromPaise((int) $a['balance_paise']) }}</td></tr>@endforeach</x-sos-table></x-sos-card>

@elseif($role === 'teacher')
<div class="row g-3 mb-3">
<div class="col-md-3"><x-sos-stat-card label="Assigned Classes" :value="count($data['classes'])" icon="book-open" /></div>
<div class="col-md-3"><x-sos-stat-card label="Students" :value="$data['total_students']" icon="users" /></div>
<div class="col-md-3"><x-sos-stat-card label="Avg Exam %" :value="$data['avg_exam_percentage'] ?? '—'" icon="award" /></div>
<div class="col-md-3"><x-sos-stat-card label="Pass %" :value="$data['pass_percentage'] ?? '—'" icon="check-circle" /></div>
</div>
<x-sos-card title="My classes"><x-sos-table :headers="['Class', 'Students', 'Attendance %', 'Homework', 'Homework Completion %']">@foreach($data['classes'] as $c)<tr><td>{{ $c['class']->name }}</td><td>{{ $c['students'] }}</td><td>{{ $c['attendance_pct'] ?? '—' }}</td><td>{{ $c['homework_assigned'] }}</td><td>{{ $c['homework_completion_pct'] ?? '—' }}</td></tr>@endforeach</x-sos-table></x-sos-card>

@elseif($role === 'parent')
<x-sos-card title="My children">
@if(empty($data['children']))<x-sos-empty-state icon="users" title="No linked children" description="No students are linked to this parent account yet." />@else
<x-sos-table :headers="['Child', 'Class', 'Attendance %', 'Outstanding Fees']">
@foreach($data['children'] as $child)<tr><td>{{ $child['student']->fullName() }}</td><td>{{ $child['student']->schoolClass?->name ?? '—' }}</td><td>{{ $child['attendance_pct'] ?? '—' }}%</td><td>₹{{ \App\Support\Money::fromPaise((int) $child['outstanding_paise']) }}</td></tr>@endforeach
</x-sos-table>
@endif
</x-sos-card>

@elseif($role === 'student')
@if($data['student'])
<div class="row g-3 mb-3">
<div class="col-md-4"><x-sos-stat-card label="My Attendance" :value="($data['attendance']['percentage'] ?? '—').'%'" icon="calendar-check" /></div>
<div class="col-md-4"><x-sos-stat-card label="Results" :value="count($data['results']).' exam(s)'" icon="award" /></div>
<div class="col-md-4"><x-sos-stat-card label="Homework Due" :value="count($data['homework']).' item(s)'" icon="book-open" /></div>
</div>
<x-sos-card title="My recent results"><x-sos-table :headers="['Exam', 'Total', 'Percentage', 'Grade', 'Result']">@foreach($data['results'] as $r)<tr><td>{{ $r->exam?->name ?? '—' }}</td><td>{{ $r->total_marks }}</td><td>{{ $r->percentage }}%</td><td>{{ $r->grade ?? '—' }}</td><td>{{ ucfirst($r->status) }}</td></tr>@endforeach</x-sos-table></x-sos-card>
@else
<x-sos-empty-state icon="user" title="No student record linked" description="This login is not linked to a student record." />
@endif
@endif
@endsection
