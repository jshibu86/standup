<meta charset="utf-8">
<style>
    @page { margin: 36px 40px 60px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.5; }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: middle; border-bottom: 3px solid #4f46e5; padding-bottom: 10px; }
    .title { background: #4f46e5; color: #fff; padding: 16px 20px; margin: 16px 0; }
    .title h1 { margin: 0; font-size: 20px; }
    .stats td { width: 25%; text-align: center; background: #eef2ff; border: 4px solid #fff; padding: 8px; }
    .stats b { display: block; font-size: 18px; color: #4f46e5; }
    h2 { font-size: 12px; text-transform: uppercase; color: #3730a3; border-left: 4px solid #4f46e5; padding-left: 8px; margin: 18px 0 6px; }
    ul { margin: 0; padding-left: 20px; }
    li { margin-bottom: 3px; }
    .foot { position: fixed; bottom: -35px; left: 0; right: 0; border-top: 1px solid #cbd5e1; padding-top: 6px; font-size: 9px; color: #64748b; }
    .page:after { content: counter(page); }
</style>

<div class="foot">
    {{ $siteName }} · Generated {{ now()->format('d M Y, h:i A') }} · Page <span class="page"></span>
</div>

<table class="head"><tr>
    <td>@if ($logo) <img src="{{ $logo }}" style="max-height:48px; max-width:200px"> @else <b style="font-size:20px">{{ $siteName }}</b> @endif</td>
    <td style="text-align:right"><b>{{ $siteName }}</b><br>Weekly team report</td>
</tr></table>

<div class="title">
    <h1>{{ $report->team->name }}</h1>
    Week of {{ \Carbon\Carbon::parse($report->week_start)->format('d M Y') }} · Lead: {{ $report->team->lead?->name }}
</div>

<table class="stats"><tr>
    @foreach ($report->stats() as $label => $value) <td><b>{{ $value }}</b>{{ $label }}</td> @endforeach
</tr></table>

@foreach ($report->sections() as $title => $points)
    <h2>{{ $title }}</h2>
    <ul>
        @foreach ($points as $point) <li>{{ $point }}</li> @endforeach
    </ul>
@endforeach