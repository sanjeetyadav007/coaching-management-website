<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Fee report — {{ $type }}</title>
<style>body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1a1a1a; } h1 { font-size: 18px; color: #1a3a5c; } table { width: 100%; border-collapse: collapse; margin: 10px 0; } th, td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; } th { background: #f0f2f5; }</style></head><body>
<h1>Fee report — {{ ucfirst(str_replace('-', ' ', $type)) }}</h1>
<p>Generated {{ now()->format('d M Y H:i') }}</p>
<table><thead><tr>@foreach($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>
@forelse($rows as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($headings) }}">No records.</td></tr>@endforelse
</tbody></table>
</body></html>
