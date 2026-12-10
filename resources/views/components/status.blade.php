@props(['status'])
<span class="badge status-{{ $status }}"><span class="badge-dot"></span>{{ \App\Support\Grc::STATUSES[$status] ?? $status }}</span>
