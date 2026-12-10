@extends('layouts.app')
@section('title', $policy->title)
@section('breadcrumb', $policy->code)
@section('content')
<a href="{{ route('policies.index') }}" class="back-link"><x-icon name="chevron" />Kembali ke pusat kebijakan</a>
<div class="page-heading"><div><p class="page-eyebrow">{{ $policy->code }} <span class="metadata-dot">·</span> VERSI {{ $policy->version }}</p><h1 class="page-title">{{ $policy->title }}</h1><p class="page-subtitle">{{ \App\Support\Grc::CATEGORIES[$policy->category]['label'] ?? $policy->category }} · Diterbitkan {{ $policy->published_at->translatedFormat('d M Y') }}</p></div><div class="page-actions"><a href="{{ route('reports.create', ['policy_document_id' => $policy->id]) }}" class="btn btn-secondary"><x-icon name="plus" />Laporkan temuan terkait</a></div></div>
<div class="detail-grid">
    <div class="detail-main">
        <article class="panel"><div class="panel-header"><h2 class="panel-title">Dokumen kebijakan</h2><span class="tag">{{ $policy->code }}</span></div><div class="panel-body policy-document"><p class="policy-summary">{{ $policy->summary }}</p>@foreach($policy->sections ?? [] as $section)<section class="policy-section"><h3>{{ $loop->iteration }}. {{ $section['heading'] }}</h3><p>{{ $section['body'] }}</p></section>@endforeach</div>
            <div class="ack-panel">@if($acknowledgment)<div><strong><x-icon name="circlecheck" />Pemahamanmu sudah tercatat.</strong><p>{{ $acknowledgment->acknowledged_at->translatedFormat('d M Y, H:i') }} · Versi {{ $policy->version }}</p></div><span class="badge status-resolved">Sudah dipahami</span>@else<div><strong>Sudah membaca kebijakan ini?</strong><p>Konfirmasikan bahwa kamu telah membaca dan memahami versi {{ $policy->version }}.</p></div><form method="POST" action="{{ route('policies.acknowledge', $policy) }}">@csrf<button type="submit" class="btn btn-primary"><x-icon name="check" />Saya sudah memahami</button></form>@endif</div>
        </article>
    </div>
    <aside class="detail-aside" aria-label="Konteks kebijakan">
        <section class="panel"><div class="panel-header"><h2 class="panel-title">Konteks risiko & kontrol</h2><x-icon name="shield" class="muted" /></div><div class="panel-body"><div class="policy-context-block"><span class="meta-label">Risiko yang dikendalikan</span><p>{{ $policy->risk }}</p></div><div class="policy-context-block"><span class="meta-label">Kontrol yang diterapkan</span><p>{{ $policy->control }}</p></div><div class="soft-note"><x-icon name="info" /><span>Gunakan konteks ini untuk memahami hubungan antara kebijakan dan temuan.</span></div></div></section>
        <section class="panel"><div class="panel-header"><h2 class="panel-title">Laporan terkait</h2><span class="nav-count">{{ $relatedReports->count() }}</span></div><div class="panel-body">@forelse($relatedReports as $relatedReport)<a class="linked-report" href="{{ route('reports.show', $relatedReport) }}"><span class="report-id">{{ $relatedReport->code }}</span><strong>{{ $relatedReport->title }}</strong><x-status :status="$relatedReport->status" /></a>@empty<p class="field-help">Belum ada laporan terkait yang bisa kamu akses.</p>@endforelse</div></section>
    </aside>
</div>
@endsection
