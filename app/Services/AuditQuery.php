<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;

class AuditQuery
{
    public function filters(array $input): array
    {
        return ['q' => is_string($input['q'] ?? null) ? mb_substr(trim($input['q']), 0, 120) : ''];
    }

    public function query(array $filters): Builder
    {
        return AuditLog::query()->with(['user', 'report'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters) {
                $term = '%'.$filters['q'].'%';
                $query->where(fn (Builder $search) => $search->where('action', 'like', $term)
                    ->orWhere('detail', 'like', $term)
                    ->orWhereHas('user', fn (Builder $person) => $person->where('name', 'like', $term))
                    ->orWhereHas('report', fn (Builder $report) => $report->where('code', 'like', $term)));
            })->latest()->orderByDesc('id');
    }
}
