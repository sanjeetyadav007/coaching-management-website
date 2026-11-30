<!DOCTYPE html><html><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans, sans-serif;font-size:13px;color:#111}
.cert{border:3px double #111;padding:32px;margin:20px;text-align:center}
h1{font-size:22px;margin:0 0 4px} h2{font-size:16px;margin:0 0 16px}
.body{text-align:left;margin:20px 0;line-height:1.8}
.sig{margin-top:48px;display:flex;justify-content:space-between}
.sig div{border-top:1px solid #111;padding-top:4px;width:40%;text-align:center}
.small{font-size:11px;color:#555}
</style></head><body>
<div class="cert">
<h1>{{ $certificate->school?->name ?? 'SCHOOL OS' }}</h1>
<h2>{{ $template?->title ?? (\App\Services\CertificateService::TYPES[$certificate->type] ?? 'Certificate') }}</h2>
<div class="body">{!! nl2br(e(str_replace(
  ['{student_name}', '{class}', '{admission_no}', '{certificate_no}', '{issued_date}', '{session}'],
  [$certificate->student?->fullName(), $certificate->student?->schoolClass?->name ?? '', $certificate->student?->admission_no ?? '', $certificate->certificate_no, $certificate->issued_date->format('d M Y'), $certificate->student?->academicSession?->name ?? ''],
  $template?->body_template ?? 'This is to certify that {student_name} (Admission No. {admission_no}) is a student of this school. Certificate No. {certificate_no}, issued on {issued_date}.'
))) !!}</div>
<p><strong>Certificate No:</strong> {{ $certificate->certificate_no }} &nbsp; <strong>Verification code:</strong> {{ $certificate->verification_code }}</p>
<div class="sig"><div>{{ $template?->signature_label_1 ?? 'Principal' }}</div><div>{{ $template?->signature_label_2 ?? 'Class Teacher' }}</div></div>
<p class="small">Verify at {{ route('certificates.verify', ['number' => $certificate->certificate_no]) }}</p>
</div>
</body></html>
