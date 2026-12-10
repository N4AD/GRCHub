<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Report;
use App\Models\ReportComment;
use App\Models\User;
use App\Support\Grc;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/** All report writes and their history are committed together. */
class ReportService
{
    public function create(User $actor, array $input, array $files = []): Report
    {
        $validator = Validator::make(array_merge($input, ['attachments' => $files]), [
            'title' => ['required', 'string', 'min:8', 'max:140'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'category' => ['required', Rule::in(array_keys(Grc::CATEGORIES))],
            'priority' => ['required', Rule::in(array_keys(Grc::PRIORITIES))],
            'incident_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'location' => ['nullable', 'string', 'max:250'],
            'policy_document_id' => ['nullable', 'integer', 'exists:policy_documents,id'],
            'attachments' => ['array', 'max:3'],
            'attachments.*' => ['file', 'max:1024', 'mimes:pdf,png,jpg,jpeg,txt', 'extensions:pdf,png,jpg,jpeg,txt'],
        ], [
            'incident_date.before_or_equal' => 'Tanggal kejadian tidak boleh berada di masa depan.',
            'attachments.max' => 'Maksimal 3 lampiran per laporan.',
            'attachments.*.max' => 'Setiap lampiran maksimal 1 MB.',
            'attachments.*.mimes' => 'Lampiran harus berupa PDF, PNG, JPG, atau TXT.',
            'attachments.*.extensions' => 'Ekstensi lampiran harus PDF, PNG, JPG, atau TXT.',
        ]);
        $validator->after(function ($validator) use ($files) {
            $total = 0;
            $types = ['pdf' => ['application/pdf'], 'png' => ['image/png'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'txt' => ['text/plain']];
            foreach ($files as $index => $file) {
                if (! $file instanceof UploadedFile || ! $file->isValid()) {
                    continue;
                }
                $total += $file->getSize();
                $extension = strtolower($file->getClientOriginalExtension());
                if (! in_array($file->getMimeType(), $types[$extension] ?? [], true)) {
                    $validator->errors()->add("attachments.$index", 'Isi berkas tidak sesuai dengan ekstensi yang diizinkan.');
                }
            }
            if ($total > 2 * 1024 * 1024) {
                $validator->errors()->add('attachments', 'Ukuran gabungan lampiran maksimal 2 MB.');
            }
        });
        $data = $validator->validate();
        unset($data['attachments']);
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($actor, $data, $files, &$storedPaths) {
                // The database allocates the ID, so simultaneous submissions cannot reuse a code.
                $report = Report::create(array_merge($data, [
                    'code' => 'pending-'.Str::uuid(),
                    'reporter_id' => $actor->id,
                    'status' => 'new',
                    'version' => 1,
                ]));
                $report->update(['code' => 'GRC-'.now()->year.'-'.str_pad((string) $report->id, 4, '0', STR_PAD_LEFT)]);

                foreach ($files as $file) {
                    $path = $file->store('report-attachments', 'local');
                    if (! $path) {
                        throw new \RuntimeException('Lampiran tidak dapat disimpan.');
                    }
                    $storedPaths[] = $path;
                    $name = mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 220);
                    $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?: 'lampiran';
                    $report->attachments()->create([
                        'uploaded_by' => $actor->id,
                        'original_name' => $name,
                        'path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                    ]);
                }
                $this->record($report, $actor, 'Laporan dibuat', 'Laporan dikirim untuk ditinjau oleh tim GRC.');

                return $report;
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($storedPaths);
            throw $error;
        }
    }

    public function update(User $actor, Report $report, array $input): Report
    {
        Grc::authorizeGrc($actor);
        $data = Validator::make($input, [
            'version' => ['required', 'integer', 'min:1'],
            'status' => ['required', Rule::in(array_keys(Grc::STATUSES))],
            'priority' => ['required', Rule::in(array_keys(Grc::PRIORITIES))],
            'assigned_to' => ['nullable', 'integer', Rule::exists('users', 'id')->where('can_be_assigned', true)],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'policy_document_id' => ['nullable', 'integer', 'exists:policy_documents,id'],
            'resolution' => ['nullable', 'string', 'max:5000'],
        ])->validate();

        return DB::transaction(function () use ($actor, $report, $data) {
            $current = Report::query()->lockForUpdate()->findOrFail($report->id);
            if ((int) $data['version'] !== (int) $current->version) {
                throw ValidationException::withMessages(['version' => 'Laporan sudah diperbarui oleh pengguna lain. Muat ulang halaman sebelum menyimpan kembali.']);
            }
            if (! in_array($data['status'], Grc::allowedStatuses($current), true)) {
                throw ValidationException::withMessages(['status' => 'Perubahan status ini tidak diizinkan. Ikuti alur penanganan laporan.']);
            }
            // The form represents the complete triage state, including explicit nullable fields.
            foreach (['assigned_to', 'due_date', 'policy_document_id', 'resolution'] as $field) {
                $data[$field] = $data[$field] ?? null;
            }
            if ($data['status'] === 'progress') {
                $errors = [];
                if (! $data['assigned_to']) {
                    $errors['assigned_to'] = 'Tentukan PIC sebelum laporan ditindaklanjuti.';
                }
                if (! $data['due_date']) {
                    $errors['due_date'] = 'Tentukan tenggat sebelum laporan ditindaklanjuti.';
                }
                if ($errors) {
                    throw ValidationException::withMessages($errors);
                }
            }
            if (in_array($data['status'], Grc::DONE_STATUSES, true) && trim((string) $data['resolution']) === '') {
                throw ValidationException::withMessages(['resolution' => 'Tuliskan hasil penyelesaian sebelum menyelesaikan atau menutup laporan.']);
            }

            $oldStatus = $current->status;
            $oldResolution = $current->resolution;
            $reopened = in_array($oldStatus, Grc::DONE_STATUSES, true) && ! in_array($data['status'], Grc::DONE_STATUSES, true);
            if ($reopened) {
                $data['resolution'] = null;
                $data['resolved_at'] = null;
                $data['closed_at'] = null;
            } else {
                if ($data['status'] === 'resolved' && $oldStatus !== 'resolved') {
                    $data['resolved_at'] = now();
                }
                if ($data['status'] === 'closed' && $oldStatus !== 'closed') {
                    $data['closed_at'] = now();
                }
            }

            unset($data['version']);
            $current->fill($data);
            if (! $current->isDirty()) {
                return $current;
            }
            $changes = [];
            $labels = ['status' => 'Status', 'priority' => 'Prioritas', 'assigned_to' => 'PIC', 'due_date' => 'Tenggat', 'policy_document_id' => 'Kebijakan', 'resolution' => 'Hasil penyelesaian'];
            foreach ($labels as $field => $label) {
                if ($current->isDirty($field)) {
                    $changes[] = $label;
                }
            }
            // A conditional write also guards SQLite, whose row locks differ from server databases.
            $expectedVersion = $current->version;
            $dirty = $current->getDirty();
            $dirty['version'] = $expectedVersion + 1;
            $dirty['updated_at'] = now();
            $updated = Report::query()->whereKey($current->id)->where('version', $expectedVersion)->update($dirty);
            if ($updated !== 1) {
                throw ValidationException::withMessages(['version' => 'Laporan sudah berubah. Muat ulang halaman untuk melihat data terbaru.']);
            }
            $current->refresh();
            if ($reopened) {
                $this->record($current, $actor, 'Laporan dibuka kembali',
                    'Status: '.Grc::STATUSES[$oldStatus].' → '.Grc::STATUSES[$current->status].'. Hasil sebelumnya: '.($oldResolution ?: '(belum diisi)'));
            } else {
                $detail = implode(', ', $changes).' diperbarui.';
                if ($oldStatus !== $current->status) {
                    $detail .= ' Status: '.Grc::STATUSES[$oldStatus].' → '.Grc::STATUSES[$current->status].'.';
                }
                if (in_array('Hasil penyelesaian', $changes, true) && $current->resolution) {
                    $detail .= ' Hasil: '.$current->resolution;
                }
                $this->record($current, $actor, 'Penanganan diperbarui', $detail);
            }

            return $current;
        });
    }

    public function addComment(User $actor, Report $report, array $input): ReportComment
    {
        Grc::authorizeReport($actor, $report);
        $data = Validator::make($input, [
            'body' => ['required', 'string', 'min:2', 'max:3000'],
            'is_internal' => ['sometimes', 'boolean'],
        ])->validate();
        $internal = (bool) ($data['is_internal'] ?? false);
        abort_if($internal && ! $actor->isGrc(), 403, 'Catatan internal hanya untuk tim GRC.');

        return DB::transaction(function () use ($actor, $report, $data, $internal) {
            $current = Report::query()->lockForUpdate()->findOrFail($report->id);
            Grc::authorizeReport($actor, $current);
            if ($current->status === 'closed') {
                throw ValidationException::withMessages(['body' => 'Laporan sudah ditutup. Tim GRC perlu membuka kembali laporan sebelum diskusi dilanjutkan.']);
            }
            $comment = $current->comments()->create(['user_id' => $actor->id, 'body' => $data['body'], 'is_internal' => $internal]);
            $this->record($current, $actor, $internal ? 'Catatan internal ditambahkan' : 'Komentar ditambahkan',
                $internal ? 'Catatan hanya terlihat oleh tim GRC.' : 'Komentar baru pada diskusi laporan.', $internal);

            return $comment;
        });
    }

    public function record(Report $report, User $actor, string $action, string $detail, bool $internal = false): void
    {
        $attributes = ['user_id' => $actor->id, 'action' => $action, 'detail' => $detail, 'is_internal' => $internal];
        $report->activities()->create($attributes);
        AuditLog::create(array_merge($attributes, ['report_id' => $report->id]));
    }
}
