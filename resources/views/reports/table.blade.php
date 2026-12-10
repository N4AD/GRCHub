@php($compact = $compact ?? false)
@if($items->isEmpty())
    <div class="empty-state"><span class="empty-icon"><x-icon name="report" /></span><h3>Belum ada laporan di sini</h3><p>Hasil akan muncul setelah ada laporan yang sesuai. Coba ubah filter atau buat laporan baru.</p><a href="{{ route('reports.create') }}" class="btn btn-primary"><x-icon name="plus" />Buat laporan</a></div>
@else
    <div class="table-wrap"><table class="data-table">
        <thead><tr><th scope="col">Laporan</th>@unless($compact)<th scope="col">Kategori</th>@endunless<th scope="col">Prioritas</th><th scope="col">Status</th>@unless($compact)<th scope="col">Penanggung jawab</th>@endunless<th scope="col">{{ $compact ? 'Dibuat' : 'Target selesai' }}</th><th scope="col"><span class="sr-only">Buka laporan</span></th></tr></thead>
        <tbody>
        @foreach($items as $item)
            <tr>
                <td><a class="row-link" href="{{ route('reports.show', $item) }}"><span class="table-title">{{ $item->title }}</span><span class="table-subtitle"><span class="mono">{{ $item->code }}</span>@if(!$compact && auth()->user()->isGrc())<span class="metadata-dot">·</span>{{ $item->reporter?->name ?? 'Pengguna' }}@endif</span></a></td>
                @unless($compact)<td><span class="category-table-label"><x-icon :name="\App\Support\Grc::CATEGORIES[$item->category]['icon'] ?? 'report'" />{{ \App\Support\Grc::CATEGORIES[$item->category]['label'] ?? $item->category }}</span></td>@endunless
                <td><x-priority :priority="$item->priority" /></td>
                <td><x-status :status="$item->status" /></td>
                @unless($compact)<td>@if($item->assignee)<span class="owner-inline"><span class="avatar avatar-tiny">{{ $item->assignee->initials }}</span>{{ $item->assignee->name }}</span>@else<span class="muted">Belum ditugaskan</span>@endif</td>@endunless
                <td class="table-date">{{ $compact ? $item->created_at->translatedFormat('d M Y') : ($item->due_date?->translatedFormat('d M Y') ?? 'Belum ditentukan') }}@if(!$compact && $item->is_overdue)<span class="overdue-label">Melewati target</span>@endif</td>
                <td><a class="icon-button" href="{{ route('reports.show', $item) }}" aria-label="Buka {{ $item->code }}"><x-icon name="chevron" /></a></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
@endif
