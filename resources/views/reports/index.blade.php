@extends('layouts.app')
@section('title', request('scope') === 'review' ? 'Perlu ditinjau' : (request('scope') === 'actions' ? 'Tindak lanjut' : (auth()->user()->isGrc() ? 'Semua laporan' : 'Laporan saya')))
@section('breadcrumb', 'Laporan')
@section('content')
@php
    $currentGroup = $filters['group'] ?? '';
    $scope = $filters['scope'] ?? '';
    $title = $scope === 'review' ? 'Perlu ditinjau' : ($scope === 'actions' ? 'Tindak lanjut' : (auth()->user()->isGrc() ? 'Semua laporan' : 'Laporan saya'));
    $tabParams = request()->except('page', 'group');
@endphp
<div class="page-heading"><div><p class="page-eyebrow">REPORTING WORKSPACE</p><h1 class="page-title">{{ $title }}</h1><p class="page-subtitle">{{ $scope === 'review' ? 'Tinjau laporan masuk, tentukan prioritas, dan siapkan langkah penanganan.' : ($scope === 'actions' ? 'Pantau laporan aktif, penanggung jawab, dan target penyelesaiannya.' : 'Satu tempat untuk melihat temuan dan mengikuti progres penanganannya.') }}</p></div><div class="page-actions"><a href="{{ route('exports.reports', request()->except('page')) }}" class="btn btn-secondary"><x-icon name="download" />Ekspor CSV</a><a href="{{ route('reports.create') }}" class="btn btn-primary"><x-icon name="plus" />Buat laporan</a></div></div>
<section class="panel" aria-label="Daftar laporan">
    <nav class="tabs" aria-label="Kelompok laporan">
        @foreach(['' => ['Semua', 'all'], 'active' => ['Aktif', 'active'], 'done' => ['Selesai', 'done'], 'overdue' => ['Melewati target', 'overdue']] as $key => $tab)
            <a href="{{ route('reports.index', array_merge($tabParams, ['group' => $key])) }}" class="tab {{ $currentGroup === $key || ($key === '' && $currentGroup === 'all') ? 'active' : '' }}" @if($currentGroup === $key || ($key === '' && $currentGroup === 'all')) aria-current="page" @endif>{{ $tab[0] }}<span class="nav-count">{{ $counts[$tab[1]] }}</span></a>
        @endforeach
    </nav>
    <form action="{{ route('reports.index') }}" method="GET" class="toolbar report-filters" role="search">
        @if($scope)<input type="hidden" name="scope" value="{{ $scope }}">@endif
        @if($currentGroup)<input type="hidden" name="group" value="{{ $currentGroup }}">@endif
        <div class="search-box"><x-icon name="search" /><label class="sr-only" for="report-search">Cari judul, ID, atau isi laporan</label><input id="report-search" class="search-input" type="search" name="q" placeholder="Cari judul, ID, atau isi..." value="{{ $filters['q'] ?? '' }}"></div>
        <div class="filter-row">
            <label class="sr-only" for="filter-category">Kategori</label><select id="filter-category" name="category" class="field-control"><option value="">Semua kategori</option>@foreach(\App\Support\Grc::CATEGORIES as $id => $category)<option value="{{ $id }}" @selected(($filters['category'] ?? '') === $id)>{{ $category['label'] }}</option>@endforeach</select>
            <label class="sr-only" for="filter-priority">Prioritas</label><select id="filter-priority" name="priority" class="field-control"><option value="">Semua prioritas</option>@foreach(\App\Support\Grc::PRIORITIES as $id => $label)<option value="{{ $id }}" @selected(($filters['priority'] ?? '') === $id)>{{ $label }}</option>@endforeach</select>
            <label class="sr-only" for="filter-status">Status</label><select id="filter-status" name="status" class="field-control"><option value="">Semua status</option>@foreach(\App\Support\Grc::STATUSES as $id => $label)<option value="{{ $id }}" @selected(($filters['status'] ?? '') === $id)>{{ $label }}</option>@endforeach</select>
            <label class="sr-only" for="filter-sort">Urutkan laporan</label><select id="filter-sort" name="sort" class="field-control">@foreach(['newest' => 'Terbaru', 'oldest' => 'Terlama', 'priority' => 'Prioritas tertinggi', 'due' => 'Target terdekat'] as $id => $label)<option value="{{ $id }}" @selected(($filters['sort'] ?? 'newest') === $id)>{{ $label }}</option>@endforeach</select>
            <button class="btn btn-primary btn-sm" type="submit"><x-icon name="filter" />Terapkan</button><a class="btn btn-ghost btn-sm" href="{{ route('reports.index', array_filter(['scope' => $scope])) }}">Reset</a>
        </div>
    </form>
    @include('reports.table', ['items' => $reports])
    <div class="panel-footer"><span>{{ $reports->total() ? $reports->firstItem().'–'.$reports->lastItem() : 0 }} dari {{ $reports->total() }} laporan</span>@include('partials.pagination', ['paginator' => $reports])</div>
</section>
@endsection
