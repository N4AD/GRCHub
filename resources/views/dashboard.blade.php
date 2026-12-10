@extends('layouts.app')
@section('title', auth()->user()->isGrc() ? 'Overview' : 'Workspace saya')
@section('breadcrumb', 'Overview')
@section('content')
@php
    $isGrc = auth()->user()->isGrc();
    $firstName = explode(' ', auth()->user()->name)[0];
    $chartRows = collect($dailyCounts)->values();
    $chartMax = max(4, (int) $chartRows->max('count'));
    $chartPoints = $chartRows->map(function ($day, $index) use ($chartRows, $chartMax) {
        return ['x' => 45 + ($index * 540 / max(1, $chartRows->count() - 1)), 'y' => 190 - ($day['count'] / $chartMax * 150), 'count' => $day['count'], 'label' => $day['label']];
    });
    $chartLine = $chartPoints->map(fn ($point) => $point['x'].','.$point['y'])->implode(' ');
    $chartArea = '45,190 '.$chartLine.' 585,190';
    $statusColors = ['new' => '#b4c9df', 'review' => '#d8c797', 'progress' => '#708b9b', 'waiting' => '#dfb28b', 'resolved' => '#176957', 'closed' => '#c7d6ce'];
    $statusTotal = max(0, (int) $metrics['total']);
    $stops = [];
    $offset = 0;
    foreach (\App\Support\Grc::STATUSES as $status => $label) {
        $percentage = $statusTotal > 0 ? (($statusCounts[$status] ?? 0) / $statusTotal * 100) : 0;
        $stops[] = $statusColors[$status].' '.$offset.'% '.($offset + $percentage).'%';
        $offset += $percentage;
    }
    $donut = $statusTotal ? 'conic-gradient('.implode(', ', $stops).')' : '#edf2ee';
@endphp
<div class="page-heading">
    <div><p class="page-eyebrow">{{ $isGrc ? 'GRC MANAGEMENT' : 'YOUR COMPLIANCE WORKSPACE' }}</p><h1 class="page-title">{{ $isGrc ? 'Reporting overview' : 'Halo, '.$firstName.'.' }}</h1><p class="page-subtitle">{{ $isGrc ? 'Pantau temuan, prioritaskan risiko, dan pastikan setiap laporan ditindaklanjuti.' : 'Mulai dari temuanmu. Pantau progres laporan dan tetap terhubung dengan tim GRC.' }}</p></div>
    <div class="page-actions"><span class="date-pill"><x-icon name="calendar" />{{ now()->translatedFormat('d M Y') }}</span><a href="{{ route('reports.create') }}" class="btn btn-primary"><x-icon name="plus" />Buat laporan</a></div>
</div>
<div class="stats-grid">
    <div class="stat-card"><span class="stat-label">{{ $isGrc ? 'Total laporan' : 'Laporan saya' }}</span><span class="stat-icon"><x-icon name="report" /></span><div class="stat-value">{{ str_pad((string) $metrics['total'], 2, '0', STR_PAD_LEFT) }}</div><div class="stat-meta">Seluruh laporan {{ $isGrc ? 'yang tercatat' : 'yang kamu kirim' }}</div></div>
    <div class="stat-card warning"><span class="stat-label">Laporan aktif</span><span class="stat-icon amber"><x-icon name="clock" /></span><div class="stat-value">{{ str_pad((string) $metrics['active'], 2, '0', STR_PAD_LEFT) }}</div><div class="stat-meta"><strong>{{ $metrics['overdue'] }} melewati target</strong><span>· perlu dipantau</span></div></div>
    <div class="stat-card danger"><span class="stat-label">Prioritas tinggi & kritis</span><span class="stat-icon red"><x-icon name="alert" /></span><div class="stat-value">{{ str_pad((string) $metrics['high'], 2, '0', STR_PAD_LEFT) }}</div><div class="stat-meta">Temuan aktif dengan dampak lebih besar</div></div>
    <div class="stat-card"><span class="stat-label">Laporan selesai</span><span class="stat-icon"><x-icon name="circlecheck" /></span><div class="stat-value">{{ str_pad((string) $metrics['resolved'], 2, '0', STR_PAD_LEFT) }}</div><div class="stat-meta"><strong>{{ $metrics['total'] ? round($metrics['resolved'] / $metrics['total'] * 100) : 0 }}%</strong><span>dari keseluruhan laporan</span></div></div>
</div>
@if($isGrc && $metrics['review'])
    <div class="attention-strip"><span class="attention-icon"><x-icon name="clipboard" /></span><div><strong>{{ $metrics['review'] }} laporan menunggu peninjauan.</strong><span>Tentukan prioritas dan penanggung jawab agar penanganan berjalan jelas.</span></div><a class="text-link" href="{{ route('reports.index', ['scope' => 'review']) }}">Tinjau laporan <x-icon name="chevron" /></a></div>
@elseif(!$isGrc && ($statusCounts['waiting'] ?? 0))
    <div class="attention-strip"><span class="attention-icon"><x-icon name="message" /></span><div><strong>{{ $statusCounts['waiting'] }} laporan membutuhkan informasi tambahan.</strong><span>Buka diskusi untuk menjawab pertanyaan atau melengkapi konteks dari tim GRC.</span></div><a class="text-link" href="{{ route('reports.index', ['status' => 'waiting']) }}">Lihat laporan <x-icon name="chevron" /></a></div>
@else
    <div class="attention-strip"><span class="attention-icon"><x-icon name="shield" /></span><div><strong>Ruang kerja yang lebih baik dimulai dari kepedulian.</strong><span>Temukan potensi risiko atau ketidaksesuaian? Catat agar bisa ditangani bersama.</span></div><a class="text-link" href="{{ route('policies.index') }}">Baca kebijakan <x-icon name="chevron" /></a></div>
@endif
<div class="dashboard-grid">
    <section class="panel" aria-labelledby="trend-heading">
        <div class="panel-header"><div><h2 class="panel-title" id="trend-heading">Aktivitas pelaporan</h2><p class="panel-subtitle">Laporan baru dalam 7 hari terakhir</p></div><span class="chart-key"><span class="legend-dot"></span>Laporan masuk</span></div>
        <div class="chart-wrap">
            <svg class="line-chart" viewBox="0 0 620 235" role="img" aria-labelledby="chart-title chart-description">
                <title id="chart-title">Laporan baru per hari</title><desc id="chart-description">@foreach($chartRows as $day){{ $day['label'] }}: {{ $day['count'] }} laporan. @endforeach</desc>
                <defs><linearGradient id="chart-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#bcd8ca" stop-opacity=".5"/><stop offset="100%" stop-color="#edf5f0" stop-opacity=".2"/></linearGradient></defs>
                @for($tick = 0; $tick <= 4; $tick++)
                    <line x1="45" x2="585" y1="{{ 190 - $tick * 37.5 }}" y2="{{ 190 - $tick * 37.5 }}" stroke="#edf1ee" stroke-dasharray="4 5"/><text x="25" y="{{ 194 - $tick * 37.5 }}" font-size="11" text-anchor="end" fill="#88958e">{{ round($chartMax * $tick / 4, 1) }}</text>
                @endfor
                <polygon points="{{ $chartArea }}" fill="url(#chart-fill)"/><polyline points="{{ $chartLine }}" fill="none" stroke="#3e8066" stroke-width="2.5" stroke-linejoin="round"/>
                @foreach($chartPoints as $point)
                    <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4" fill="white" stroke="#3e8066" stroke-width="2"><title>{{ $point['label'] }}: {{ $point['count'] }} laporan</title></circle><text x="{{ $point['x'] }}" y="221" text-anchor="middle" font-size="11" fill="#88958e">{{ $point['label'] }}</text>
                @endforeach
            </svg>
        </div>
    </section>
    <section class="panel" aria-labelledby="status-heading">
        <div class="panel-header"><div><h2 class="panel-title" id="status-heading">Status laporan</h2><p class="panel-subtitle">Gambaran progres penanganan</p></div><x-icon name="activity" class="muted" /></div>
        <div class="status-chart-body"><div class="donut-wrap"><div class="donut" style="background: {{ $donut }}" aria-hidden="true"><div class="donut-center"><strong>{{ $metrics['total'] }}</strong><span>total laporan</span></div></div></div><div class="chart-legend">
            @foreach(\App\Support\Grc::STATUSES as $status => $label)<div class="legend-item"><span class="legend-dot" style="background: {{ $statusColors[$status] }}"></span><span>{{ $label }}</span><strong>{{ $statusCounts[$status] ?? 0 }}</strong><span class="legend-percent">{{ $statusTotal ? round(($statusCounts[$status] ?? 0) / $statusTotal * 100) : 0 }}%</span></div>@endforeach
        </div></div>
    </section>
</div>
<div class="dashboard-grid dashboard-bottom">
    <div class="content-stack">
        <section class="panel"><div class="panel-header"><div><h2 class="panel-title">Laporan terbaru</h2><p class="panel-subtitle">{{ $isGrc ? 'Temuan terkini dari seluruh karyawan' : 'Progres temuan yang kamu laporkan' }}</p></div><a href="{{ route('reports.index') }}" class="text-link">Lihat semua <x-icon name="chevron" /></a></div>@include('reports.table', ['items' => $recentReports, 'compact' => true])<div class="panel-footer"><x-icon name="info" />Data diperbarui setiap kali halaman dimuat.</div></section>
        <section class="panel"><div class="panel-header"><div><h2 class="panel-title">Aktivitas terakhir</h2><p class="panel-subtitle">Pembaruan penanganan di workspace kamu</p></div><x-icon name="history" class="muted" /></div><div class="panel-body"><div class="activity-feed">
            @forelse($activities as $activity)<div class="activity-row"><span class="activity-icon"><x-icon name="activity" /></span><div class="activity-copy"><strong>{{ $activity->action }}</strong><span>{{ $activity->detail }}</span><div class="activity-time">{{ $activity->user?->name ?? 'Sistem' }} · {{ $activity->created_at->diffForHumans() }}@if($activity->is_internal) · Internal GRC @endif</div></div>@if($activity->report)<a class="icon-button" href="{{ route('reports.show', $activity->report) }}" aria-label="Buka laporan {{ $activity->report->code }}"><x-icon name="chevron" /></a>@endif</div>@empty<p class="field-help">Aktivitas akan muncul setelah laporan dibuat atau ditindaklanjuti.</p>@endforelse
        </div></div></section>
    </div>
    <section class="panel"><div class="panel-header"><div><h2 class="panel-title">Kenali kebijakanmu</h2><p class="panel-subtitle">Panduan untuk keputusan sehari-hari</p></div><x-icon name="book" class="muted" /></div><div class="panel-body"><div class="policy-quick-list">
        @foreach($policies as $policy)<a href="{{ route('policies.show', $policy) }}" class="policy-quick-item"><span class="policy-icon"><x-icon :name="\App\Support\Grc::CATEGORIES[$policy->category]['icon'] ?? 'book'" /></span><span><strong>{{ $policy->title }}</strong><span>{{ $policy->code }} · Versi {{ $policy->version }}</span></span><x-icon name="chevron" /></a>@endforeach
        </div><div class="soft-note"><x-icon name="shield" /><span>Hubungkan temuan dengan kebijakan untuk memberi konteks pada proses peninjauan.</span></div></div><div class="panel-footer"><a href="{{ route('policies.index') }}" class="text-link">Buka pusat kebijakan <x-icon name="chevron" /></a></div>
    </section>
</div>
@endsection
