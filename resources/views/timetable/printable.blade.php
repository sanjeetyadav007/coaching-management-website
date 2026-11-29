<!DOCTYPE html><html><head><title>Timetable — {{ $section->schoolClass?->name }} {{ $section->name }}</title>
<style>body{font-family:system-ui,sans-serif;margin:24px;color:#111}table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:8px;text-align:left;font-size:14px}h1{font-size:20px}p{color:#555}@media print{.no-print{display:none}}</style></head>
<body><h1>{{ $school?->name }} — Class Timetable</h1><p>{{ $section->schoolClass?->name }} {{ $section->name }} · Session {{ $session?->name }}</p>
<button class="no-print" onclick="window.print()">Print</button>
<table><thead><tr><th>Day</th>@foreach($periods as $p)<th>{{ $p->name }}<br><small>{{ substr($p->start_time, 0, 5) }}–{{ substr($p->end_time, 0, 5) }}</small></th>@endforeach</tr></thead><tbody>
@foreach([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'] as $dow => $day)
<tr><td><strong>{{ $day }}</strong></td>@foreach($periods as $p)@php $e = $grid->get($dow)?->get($p->id)?->first(); @endphp
<td>@if($e)<strong>{{ $e->subject?->name ?? '—' }}</strong><br><small>{{ $e->teacher?->first_name }} {{ $e->teacher?->last_name }} · {{ $e->classroom?->name ?? '' }}</small>@elseif($p->type !== 'lecture'){{ ucfirst($p->type) }}@else — @endif</td>@endforeach</tr>@endforeach
</tbody></table></body></html>