<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans, sans-serif;font-size:12px;color:#111}
h1{font-size:20px;margin:0} h2{font-size:14px;margin:4px 0}
.header{text-align:center;border-bottom:2px solid #111;padding-bottom:8px;margin-bottom:12px}
table{width:100%;border-collapse:collapse;margin:10px 0}
th,td{border:1px solid #999;padding:6px;text-align:left}
th{background:#eee}
.summary{margin:12px 0}
.sig{margin-top:40px;display:flex;justify-content:space-between}
.sig div{border-top:1px solid #111;padding-top:4px;width:40%;text-align:center}
</style></head><body>
<div class="header"><h1>{{ $exam->school?->name ?? 'SCHOOL OS' }}</h1><h2>Report Card — {{ $exam->name }}</h2></div>
<p><strong>Student:</strong> {{ $student->fullName() }} &nbsp; <strong>Admission No:</strong> {{ $student->admission_no }}<br>
<strong>Class:</strong> {{ $student->schoolClass?->name ?? '—' }} – {{ $student->section?->name ?? '—' }} &nbsp; <strong>Session:</strong> {{ $exam->academicSession?->name ?? '—' }}</p>
<table><thead><tr><th>Subject</th><th>Max marks</th><th>Obtained</th><th>Grade</th><th>Status</th></tr></thead><tbody>
@foreach($marks as $m)<tr><td>{{ $m->examSubject->subject?->name ?? '—' }}</td><td>{{ $m->examSubject->max_marks }}</td><td>{{ $m->is_absent ? 'Absent' : ($m->marks_obtained ?? '—') }}</td><td>{{ \App\Services\GradingService::gradeFor($m->examSubject->max_marks > 0 ? (($m->is_absent ? 0 : (float)($m->marks_obtained ?? 0)) / $m->examSubject->max_marks * 100) : 0, $exam->school_id)['grade'] }}</td><td>{{ $m->is_absent || (float)($m->marks_obtained ?? 0) < $m->examSubject->passing_marks ? 'Fail' : 'Pass' }}</td></tr>@endforeach
</tbody></table>
<div class="summary"><strong>Total:</strong> {{ $result->total_marks }} / {{ $result->max_marks }} &nbsp; <strong>Percentage:</strong> {{ $result->percentage }}% &nbsp; <strong>Grade:</strong> {{ $result->grade }} &nbsp; <strong>GPA:</strong> {{ $result->gpa ?? '—' }} &nbsp; <strong>Rank:</strong> {{ $result->rank ?? '—' }} &nbsp; <strong>Result:</strong> {{ ucfirst($result->status) }}<br>
<strong>Attendance:</strong> {{ $result->attendance_percentage !== null ? $result->attendance_percentage.'%' : 'Not recorded' }}<br>
<strong>Teacher remarks:</strong> {{ $result->teacher_remarks ?? '—' }}<br>
<strong>Principal remarks:</strong> {{ $result->principal_remarks ?? '—' }}</div>
<div class="sig"><div>Class Teacher</div><div>Principal</div></div>
</body></html>
