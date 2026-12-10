@props(['priority'])
<span class="priority priority-{{ $priority }}"><span class="priority-dot"></span>{{ \App\Support\Grc::PRIORITIES[$priority] ?? $priority }}</span>
