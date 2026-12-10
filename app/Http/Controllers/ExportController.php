<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PolicyAcknowledgment;
use App\Models\PolicyDocument;
use App\Models\Report;
use App\Services\AuditQuery;
use App\Services\ReportQuery;
use App\Support\Grc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function reports(Request $request, ReportQuery $queries): StreamedResponse
    {
        $query = $queries->query($request->user(), $queries->filters($request->query()));

        return $this->csv('grc-laporan-'.now()->format('Y-m-d').'.csv', function ($handle) use ($query) {
            $this->row($handle, ['Kode', 'Judul', 'Kategori', 'Prioritas', 'Status', 'Pelapor', 'Departemen', 'PIC', 'Tanggal kejadian', 'Tenggat', 'Kebijakan', 'Hasil penyelesaian', 'Dibuat']);
            foreach ($query->lazy(100) as $report) {
                $this->row($handle, [$report->code, $report->title, Grc::CATEGORIES[$report->category]['label'], Grc::PRIORITIES[$report->priority], Grc::STATUSES[$report->status], $report->reporter->name, $report->reporter->department, $report->assignee?->name, $report->incident_date->toDateString(), $report->due_date?->toDateString(), $report->policyDocument?->code, $report->resolution, $report->created_at->toIso8601String()]);
            }
        });
    }

    public function audit(Request $request, AuditQuery $queries): StreamedResponse
    {
        Grc::authorizeGrc($request->user());
        $query = $queries->query($queries->filters($request->query()));

        return $this->csv('grc-audit-'.now()->format('Y-m-d').'.csv', function ($handle) use ($query) {
            $this->row($handle, ['Waktu', 'Pengguna', 'Aksi', 'Detail', 'Laporan', 'Visibilitas']);
            foreach ($query->lazy(100) as $audit) {
                $this->row($handle, [$audit->created_at->toIso8601String(), $audit->user->name, $audit->action, $audit->detail, $audit->report?->code, $audit->is_internal ? 'Internal GRC' : 'Publik laporan']);
            }
        });
    }

    public function backup(Request $request): StreamedResponse
    {
        $user = $request->user();
        $reports = Report::query()->visibleTo($user)->with([
            'reporter', 'assignee', 'policyDocument', 'attachments',
            'comments' => fn ($query) => $query->with('user')->when(! $user->isGrc(), fn ($query) => $query->where('is_internal', false)),
            'activities' => fn ($query) => $query->with('user')->when(! $user->isGrc(), fn ($query) => $query->where('is_internal', false)),
        ])->orderBy('id')->get();
        $audits = AuditLog::query()->with(['user', 'report'])
            ->when(! $user->isGrc(), fn ($query) => $query->where('is_internal', false)->where(fn ($query) => $query->whereIn('report_id', $reports->pluck('id'))->orWhere(fn ($query) => $query->whereNull('report_id')->where('user_id', $user->id))))
            ->oldest()->orderBy('id')->get();
        $payload = [
            'format' => 'grc-hub-export',
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'scope' => $user->isGrc() ? 'grc' : 'my-reports',
            'exported_by' => $user->only(['name', 'email', 'role']),
            'reports' => $reports->map(fn (Report $report) => [
                'code' => $report->code, 'title' => $report->title, 'description' => $report->description,
                'category' => $report->category, 'priority' => $report->priority, 'status' => $report->status,
                'reporter' => $report->reporter->only(['name', 'department']), 'assignee' => $report->assignee?->only(['name', 'department']),
                'incident_date' => $report->incident_date->toDateString(), 'location' => $report->location,
                'due_date' => $report->due_date?->toDateString(), 'policy_code' => $report->policyDocument?->code,
                'resolution' => $report->resolution, 'resolved_at' => $report->resolved_at?->toIso8601String(), 'closed_at' => $report->closed_at?->toIso8601String(),
                'created_at' => $report->created_at->toIso8601String(), 'updated_at' => $report->updated_at->toIso8601String(), 'version' => $report->version,
                'comments' => $report->comments->map(fn ($comment) => ['author' => $comment->user->name, 'body' => $comment->body, 'is_internal' => $comment->is_internal, 'created_at' => $comment->created_at->toIso8601String()]),
                'activities' => $report->activities->map(fn ($activity) => ['actor' => $activity->user->name, 'action' => $activity->action, 'detail' => $activity->detail, 'is_internal' => $activity->is_internal, 'created_at' => $activity->created_at->toIso8601String()]),
                'attachments' => $report->attachments->map(fn ($file) => [
                    'name' => $file->original_name, 'mime_type' => $file->mime_type, 'size' => $file->size,
                    'data_url' => Storage::disk('local')->exists($file->path) ? 'data:'.$file->mime_type.';base64,'.base64_encode(Storage::disk('local')->get($file->path)) : null,
                ]),
            ]),
            'policies' => PolicyDocument::query()->orderBy('code')->get()->map(fn ($policy) => $policy->only(['slug', 'code', 'title', 'version', 'category', 'summary', 'risk', 'control', 'sections', 'published_at'])),
            'acknowledgments' => PolicyAcknowledgment::query()->with(['user', 'policyDocument'])->when(! $user->isGrc(), fn ($query) => $query->where('user_id', $user->id))->get()->map(fn ($ack) => ['user' => $ack->user->name, 'policy_code' => $ack->policyDocument->code, 'version' => $ack->version, 'acknowledged_at' => $ack->acknowledged_at->toIso8601String()]),
            'audit' => $audits->map(fn ($audit) => ['actor' => $audit->user->name, 'report' => $audit->report?->code, 'action' => $audit->action, 'detail' => $audit->detail, 'is_internal' => $audit->is_internal, 'created_at' => $audit->created_at->toIso8601String()]),
        ];

        return response()->streamDownload(function () use ($payload) {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }, 'grc-backup-'.now()->format('Y-m-d-His').'.json', ['Content-Type' => 'application/json; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function csv(string $filename, callable $writeRows): StreamedResponse
    {
        return response()->streamDownload(function () use ($writeRows) {
            $handle = fopen('php://output', 'wb');
            fwrite($handle, "\xEF\xBB\xBF");
            $writeRows($handle);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function row(mixed $handle, array $cells): void
    {
        $safeCells = array_map(function ($value): string {
            $text = (string) ($value ?? '');
            // Quotes alone do not stop spreadsheet programs from evaluating a formula.
            if (preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $text) || preg_match('/^[\t\r\n]/', $text)) {
                return "'".$text;
            }

            return $text;
        }, $cells);
        fputcsv($handle, $safeCells, ',', '"', '');
    }
}
