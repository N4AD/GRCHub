<?php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use App\Support\Grc;
use Illuminate\Database\Eloquent\Builder;

/** The list and its CSV export intentionally use the same filters. */
class ReportQuery
{
    public function filters(array $input): array
    {
        $string = fn (string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';

        return [
            'q' => mb_substr($string('q'), 0, 120),
            'scope' => in_array($string('scope'), ['review', 'actions'], true) ? $string('scope') : '',
            'category' => array_key_exists($string('category'), Grc::CATEGORIES) ? $string('category') : '',
            'priority' => array_key_exists($string('priority'), Grc::PRIORITIES) ? $string('priority') : '',
            'status' => array_key_exists($string('status'), Grc::STATUSES) ? $string('status') : '',
            'group' => in_array($string('group'), ['active', 'done', 'overdue'], true) ? $string('group') : '',
            'sort' => in_array($string('sort'), ['newest', 'oldest', 'priority', 'due'], true) ? $string('sort') : 'newest',
        ];
    }

    public function base(User $user, string $scope = ''): Builder
    {
        return Report::query()->visibleTo($user)
            ->when($scope === 'review', fn (Builder $query) => $query->whereIn('status', ['new', 'review']))
            ->when($scope === 'actions', fn (Builder $query) => $query->whereNotIn('status', Grc::DONE_STATUSES));
    }

    public function query(User $user, array $filters): Builder
    {
        $query = $this->base($user, $filters['scope'])
            ->with(['reporter', 'assignee', 'policyDocument'])
            ->when($filters['q'] !== '', function (Builder $query) use ($filters) {
                $term = '%'.$filters['q'].'%';
                $query->where(fn (Builder $search) => $search->where('code', 'like', $term)->orWhere('title', 'like', $term)->orWhere('description', 'like', $term)->orWhereHas('reporter', fn (Builder $person) => $person->where('name', 'like', $term)));
            });
        foreach (['category', 'priority', 'status'] as $field) {
            if ($filters[$field] !== '') {
                $query->where($field, $filters[$field]);
            }
        }
        if ($filters['group'] === 'active') {
            $query->whereNotIn('status', Grc::DONE_STATUSES);
        } elseif ($filters['group'] === 'done') {
            $query->whereIn('status', Grc::DONE_STATUSES);
        } elseif ($filters['group'] === 'overdue') {
            $query->whereNotIn('status', Grc::DONE_STATUSES)->whereDate('due_date', '<', today());
        }

        return match ($filters['sort']) {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'priority' => $query->orderByRaw("CASE priority WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")->latest('created_at')->orderByDesc('id'),
            'due' => $query->orderByRaw('due_date IS NULL')->orderBy('due_date')->latest('created_at')->orderByDesc('id'),
            default => $query->latest('created_at')->orderByDesc('id'),
        };
    }
}
