@extends('layouts.app')
@section('title', 'Pusat kebijakan')
@section('breadcrumb', 'Pusat kebijakan')
@section('content')
@php($acknowledgedCount = $policies->filter(fn ($policy) => $policy->acknowledgments->contains(fn ($ack) => $ack->user_id === auth()->id() && $ack->version === $policy->version))->count())
<div class="page-heading"><div><p class="page-eyebrow">KNOW YOUR POLICIES</p><h1 class="page-title">Pusat kebijakan</h1><p class="page-subtitle">Pahami panduan kerja, kenali risikonya, dan hubungkan temuan dengan kebijakan yang relevan.</p></div><div class="page-actions"><span class="date-pill"><x-icon name="circlecheck" />{{ $acknowledgedCount }} dari {{ $policies->count() }} sudah dipahami</span></div></div>
<div class="callout policy-intro"><span class="callout-icon"><x-icon name="book" /></span><div><strong>Kebijakan yang dekat dengan pekerjaan sehari-hari.</strong><p>Baca dokumen lalu konfirmasikan pemahamanmu. Status konfirmasi tercatat untuk setiap versi kebijakan.</p></div></div>
<div class="policy-grid">
    @forelse($policies as $policy)
        @php($isAcknowledged = $policy->acknowledgments->contains(fn ($ack) => $ack->user_id === auth()->id() && $ack->version === $policy->version))
        <article class="policy-card"><div class="policy-card-top"><span class="policy-icon"><x-icon :name="\App\Support\Grc::CATEGORIES[$policy->category]['icon'] ?? 'book'" /></span>@if($isAcknowledged)<span class="badge status-resolved"><x-icon name="check" />Sudah dipahami</span>@else<span class="badge status-review">Perlu dibaca</span>@endif</div><div class="policy-content"><span class="policy-code mono">{{ $policy->code }} · V{{ $policy->version }}</span><h2><a href="{{ route('policies.show', $policy) }}">{{ $policy->title }}</a></h2><p>{{ $policy->summary }}</p></div><div class="policy-meta"><span>{{ \App\Support\Grc::CATEGORIES[$policy->category]['label'] ?? $policy->category }}</span><a href="{{ route('policies.show', $policy) }}" class="text-link">Baca kebijakan <x-icon name="chevron" /></a></div></article>
    @empty
        <div class="panel empty-state"><span class="empty-icon"><x-icon name="book" /></span><h3>Belum ada kebijakan</h3><p>Kebijakan yang sudah diterbitkan akan tersedia di sini.</p></div>
    @endforelse
</div>
@endsection
