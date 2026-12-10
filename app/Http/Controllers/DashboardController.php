<?php

namespace App\Http\Controllers;

use App\Models\PolicyDocument;
use App\Models\Report;
use App\Models\ReportActivity;
use App\Support\Grc;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $base = Report::query()->visibleTo($user);
        $metrics = [
            'total' => (clone $base)->count(),
            'active' => (clone $base)->whereNotIn('status', Grc::DONE_STATUSES)->count(),
            'high' => (clone $base)->whereNotIn('status', Grc::DONE_STATUSES)->whereIn('priority', ['high', 'critical'])->count(),
            'resolved' => (clone $base)->whereIn('status', Grc::DONE_STATUSES)->count(),
            'overdue' => (clone $base)->whereNotIn('status', Grc::DONE_STATUSES)->whereDate('due_date', '<', today())->count(),
            'review' => (clone $base)->whereIn('status', ['new', 'review'])->count(),
        ];
        $statusCounts = array_fill_keys(array_keys(Grc::STATUSES), 0);
        foreach ((clone $base)->selectRaw('status, COUNT(*) as total')->groupBy('status')->get() as $row) {
            $statusCounts[$row->status] = (int) $row->total;
        }
        $dailyCounts = [];
        $days = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        for ($offset = 6; $offset >= 0; $offset--) {
            $date = today()->subDays($offset);
            $dailyCounts[] = ['label' => $days[$date->dayOfWeek], 'date' => $date->toDateString(), 'count' => (clone $base)->whereDate('created_at', $date)->count()];
        }
        $recentReports = (clone $base)->with(['reporter', 'assignee'])->latest('updated_at')->limit(5)->get();
        $activities = ReportActivity::query()->with(['user', 'report'])
            ->whereHas('report', fn ($query) => $query->visibleTo($user))
            ->when(! $user->isGrc(), fn ($query) => $query->where('is_internal', false))
            ->latest()->orderByDesc('id')->limit(5)->get();
        $policies = PolicyDocument::query()->with(['acknowledgments' => fn ($query) => $query->where('user_id', $user->id)])->orderBy('code')->get();

        return view('dashboard', compact('metrics', 'recentReports', 'statusCounts', 'dailyCounts', 'activities', 'policies'));
    }
}
