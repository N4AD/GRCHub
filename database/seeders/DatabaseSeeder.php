<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\PolicyAcknowledgment;
use App\Models\PolicyDocument;
use App\Models\Report;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class DatabaseSeeder extends Seeder
{
    /** Re-running this seeder adds missing demo accounts/policies without overwriting user changes. */
    public function run(): void
    {
        if (! config('grc.demo', false)) {
            return;
        }

        $data = json_decode(file_get_contents(__DIR__.'/demo-data.json'), true, 512, JSON_THROW_ON_ERROR);
        $paths = [];
        try {
            DB::transaction(function () use ($data, &$paths) {
                $people = [];
                foreach (array_merge(array_values($data['users']), $data['assignees'], array_column($data['reports'], 'reporter')) as $person) {
                    $people[$person['id']] = $person;
                }
                $assigneeIds = array_column($data['assignees'], 'id');
                $users = [];
                $usersByName = [];
                foreach ($people as $oldId => $person) {
                    $email = Str::after($oldId, 'usr-').'@grchub.test';
                    $user = User::query()->where('email', $email)->first();
                    if (! $user) {
                        $user = User::create([
                            'name' => $person['name'],
                            'email' => $email,
                            'password' => Hash::make(in_array($oldId, ['usr-andi', 'usr-nadia'], true) ? 'GrcDemo!2026' : Str::random(48)),
                            'role' => $oldId === 'usr-nadia' ? 'grc' : 'employee',
                            'department' => $person['department'],
                            'can_be_assigned' => in_array($oldId, $assigneeIds, true),
                        ]);
                    }
                    $users[$oldId] = $user;
                    $usersByName[$person['name']] = $user;
                }
                $policies = [];
                foreach ($data['policies'] as $item) {
                    $policies[$item['id']] = PolicyDocument::firstOrCreate(['slug' => $item['id']], [
                        'code' => $item['code'], 'title' => $item['title'], 'version' => $item['version'],
                        'category' => $item['category'], 'summary' => $item['summary'],
                        'risk' => $item['risk'], 'control' => $item['control'], 'sections' => $item['sections'],
                        'published_at' => $item['updatedAt'],
                    ]);
                }
                if (Report::query()->exists()) {
                    return;
                }
                $reports = [];
                foreach ($data['reports'] as $item) {
                    $resolvedAt = null;
                    $closedAt = null;
                    foreach ($item['activity'] as $event) {
                        if ($event['action'] === 'Laporan diselesaikan') {
                            $resolvedAt = $this->timestamp($event['createdAt']);
                        }
                        if ($event['action'] === 'Laporan ditutup') {
                            $closedAt = $this->timestamp($event['createdAt']);
                        }
                    }
                    $report = Report::create([
                        'code' => $item['id'], 'title' => $item['title'], 'description' => $item['description'],
                        'category' => $item['category'], 'priority' => $item['priority'], 'status' => $item['status'],
                        'reporter_id' => $users[$item['reporter']['id']]->id,
                        'assigned_to' => ($users[$item['assignedTo']] ?? null)?->id,
                        'incident_date' => $item['incidentDate'], 'location' => $item['location'] ?: null,
                        'due_date' => $item['dueDate'] ?: null, 'policy_document_id' => ($policies[$item['policyId']] ?? null)?->id,
                        'resolution' => $item['resolution'] ?: null, 'resolved_at' => $resolvedAt, 'closed_at' => $closedAt,
                        'version' => 1,
                    ]);
                    $report->forceFill(['created_at' => $this->timestamp($item['createdAt']), 'updated_at' => $this->timestamp($item['updatedAt'])])->saveQuietly();
                    $reports[$item['id']] = $report;
                    foreach ($item['comments'] as $comment) {
                        $created = $report->comments()->create([
                            'user_id' => $usersByName[$comment['author']]->id,
                            'body' => $comment['body'], 'is_internal' => (bool) $comment['internal'],
                        ]);
                        $created->forceFill(['created_at' => $this->timestamp($comment['createdAt']), 'updated_at' => $this->timestamp($comment['createdAt'])])->saveQuietly();
                    }
                    foreach ($item['activity'] as $event) {
                        $activity = $report->activities()->create([
                            'user_id' => $usersByName[$event['actor']]->id,
                            'action' => $event['action'], 'detail' => $event['detail'],
                            'is_internal' => $this->isInternal($event),
                        ]);
                        $activity->forceFill(['created_at' => $this->timestamp($event['createdAt']), 'updated_at' => $this->timestamp($event['createdAt'])])->saveQuietly();
                    }
                    foreach ($item['attachments'] as $file) {
                        $parts = explode(',', $file['dataUrl'], 2);
                        if (count($parts) !== 2) {
                            continue;
                        }
                        $contents = str_contains($parts[0], ';base64') ? base64_decode($parts[1], true) : rawurldecode($parts[1]);
                        if ($contents === false) {
                            continue;
                        }
                        $path = 'report-attachments/'.Str::uuid().'.'.pathinfo($file['name'], PATHINFO_EXTENSION);
                        if (! Storage::disk('local')->put($path, $contents)) {
                            throw new \RuntimeException('Lampiran demo tidak dapat disimpan.');
                        }
                        $paths[] = $path;
                        $attachment = $report->attachments()->create([
                            'uploaded_by' => $report->reporter_id, 'original_name' => basename($file['name']), 'path' => $path,
                            'mime_type' => $file['type'], 'size' => strlen($contents),
                        ]);
                        $attachment->forceFill(['created_at' => $report->created_at, 'updated_at' => $report->created_at])->saveQuietly();
                    }
                }
                foreach ($data['acknowledgments'] as $ack) {
                    PolicyAcknowledgment::firstOrCreate([
                        'user_id' => $users[$ack['userId']]->id,
                        'policy_document_id' => $policies[$ack['policyId']]->id,
                        'version' => $ack['version'],
                    ], ['acknowledged_at' => $this->timestamp($ack['createdAt'])]);
                }
                foreach ($data['audit'] as $event) {
                    $audit = AuditLog::create([
                        'user_id' => $usersByName[$event['actor']]->id,
                        'report_id' => ($reports[$event['reportId'] ?? ''] ?? null)?->id,
                        'action' => $event['action'], 'detail' => $event['detail'], 'is_internal' => $this->isInternal($event),
                    ]);
                    $audit->forceFill(['created_at' => $this->timestamp($event['createdAt']), 'updated_at' => $this->timestamp($event['createdAt'])])->saveQuietly();
                }
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($paths);
            throw $error;
        }
    }

    private function timestamp(string $value): string
    {
        return Carbon::parse($value)->timezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }

    private function isInternal(array $event): bool
    {
        return (bool) ($event['internal'] ?? false) || str_contains(mb_strtolower($event['action']), 'internal');
    }
}
