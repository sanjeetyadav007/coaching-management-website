<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $title }}</title>
<style>
body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
h1 { font-size: 16px; margin-bottom: 2px; }
p.sub { color: #555; margin-top: 0; }
table { width: 100%; border-collapse: collapse; margin-top: 10px; }
th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; }
th { background: #eee; }
</style></head><body>
<h1>{{ $title }}</h1>
<p class="sub">SCHOOL OS · Generated {{ now()->format('d M Y H:i') }} · {{ count($rows) }} row(s)</p>
<table><thead><tr>@foreach($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
<tbody>@foreach($rows as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody></table>
</body></html>
