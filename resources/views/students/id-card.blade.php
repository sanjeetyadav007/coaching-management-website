<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>ID Card — {{ $student->fullName() }}</title>
<style>
body { font-family: Inter, Arial, sans-serif; background: #f1f5f9; margin: 0; padding: 2rem; }
.card { width: 340px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 14px; overflow: hidden; }
.card-head { background: #0f2a43; color: #fff; padding: 1rem; text-align: center; }
.card-head h1 { font-size: 1.05rem; margin: 0; letter-spacing: .08em; }
.card-head p { margin: .2rem 0 0; font-size: .8rem; opacity: .85; }
.card-body { padding: 1rem; display: flex; gap: 1rem; }
.photo { width: 84px; height: 104px; object-fit: cover; border-radius: 8px; background: #e2e8f0; }
.meta { font-size: .85rem; line-height: 1.55; }
.meta strong { display: block; font-size: 1rem; }
.qr { text-align: center; padding: 0 1rem 1rem; }
.qr img { width: 120px; }
.qr p { font-size: .75rem; color: #475569; margin: .3rem 0 0; }
.actions { text-align: center; margin-top: 1.5rem; }
@media print { body { background: #fff; padding: 0; } .actions { display: none; } }
</style></head><body>
<div class="card">
    <div class="card-head"><h1>SCHOOL OS</h1><p>{{ $student->school?->name ?? 'Demo Public School' }} · Student ID Card</p></div>
    <div class="card-body">
        @if($student->photo_path)<img class="photo" src="{{ asset('storage/'.$student->photo_path) }}" alt="Student photo">@endif
        <div class="meta">
            <strong>{{ $student->fullName() }}</strong>
            Student ID: {{ $student->student_id }}<br>
            Admission No.: {{ $student->admission_no }}<br>
            Class: {{ $student->schoolClass?->name ?? '—' }} {{ $student->section?->name ? '· Sec '.$student->section->name : '' }}<br>
            DOB: {{ optional($student->date_of_birth)->format('d M Y') ?? '—' }}<br>
            Blood Group: {{ $student->blood_group ?? '—' }}
        </div>
    </div>
    <div class="qr"><img src="{{ $qrDataUri }}" alt="Student QR code"><p>Scan to verify · {{ $student->student_id }}</p></div>
</div>
<div class="actions"><button onclick="window.print()">Print ID card</button> <a href="{{ route('students.show', $student) }}">Back to profile</a></div>
</body></html>
