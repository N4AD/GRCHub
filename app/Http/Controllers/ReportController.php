<?php

namespace App\Http\Controllers;

use App\Models\PolicyDocument;
use App\Models\Report;
use App\Models\User;
use App\Services\ReportQuery;
use App\Services\ReportService;
use App\Support\Grc;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, ReportQuery $queries): View
    {
        $filters = $queries->filters($request->query());
        $base = $queries->base($request->user(), $filters['scope']);
        $counts = [
            'all' => (clone $base)->count(),
            'active' => (clone $base)->whereNotIn('status', Grc::DONE_STATUSES)->count(),
            'done' => (clone $base)->whereIn('status', Grc::DONE_STATUSES)->count(),
            'overdue' => (clone $base)->whereNotIn('status', Grc::DONE_STATUSES)->whereDate('due_date', '<', today())->count(),
        ];
        $reports = $queries->query($request->user(), $filters)->paginate(7)->withQueryString();

        return view('reports.index', compact('reports', 'counts', 'filters'));
    }

    public function create(): View
    {
        return view('reports.create', ['policies' => PolicyDocument::query()->orderBy('code')->get()]);
    }

    public function store(Request $request, ReportService $service): RedirectResponse
    {
        $files = $request->file('attachments', []);
        if (! is_array($files)) {
            throw ValidationException::withMessages(['attachments' => 'Kirim lampiran sebagai daftar berkas.']);
        }
        $report = $service->create($request->user(), $request->all(), $files);

        return redirect()->route('reports.show', $report)->with('success', 'Laporan '.$report->code.' berhasil dikirim. Tim GRC dapat mulai meninjaunya.');
    }

    public function show(Request $request, Report $report): View
    {
        Grc::authorizeReport($request->user(), $report);
        $report->load(['reporter', 'assignee', 'policyDocument', 'attachments.uploader']);
        $comments = $report->comments()->with('user')->when(! $request->user()->isGrc(), fn ($query) => $query->where('is_internal', false))->oldest()->orderBy('id')->get();
        $activities = $report->activities()->with('user')->when(! $request->user()->isGrc(), fn ($query) => $query->where('is_internal', false))->latest()->orderByDesc('id')->get();
        $assignees = $request->user()->isGrc() ? User::query()->where('can_be_assigned', true)->orderBy('name')->get() : collect();
        $policies = PolicyDocument::query()->orderBy('code')->get();
        $allowedStatuses = Grc::allowedStatuses($report);

        return view('reports.show', compact('report', 'comments', 'activities', 'assignees', 'policies', 'allowedStatuses'));
    }

    public function update(Request $request, Report $report, ReportService $service): RedirectResponse
    {
        $service->update($request->user(), $report, $request->all());

        return redirect()->route('reports.show', $report)->with('success', 'Penanganan laporan berhasil disimpan.');
    }
}
