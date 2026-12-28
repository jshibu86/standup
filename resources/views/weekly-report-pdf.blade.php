<meta charset="utf-8">
<style>body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }</style>
<h2>{{ $report->team->name }}: week of {{ \Carbon\Carbon::parse($report->week_start)->format('d M Y') }}</h2>
<div>{!! nl2br(e($report->content)) !!}</div>