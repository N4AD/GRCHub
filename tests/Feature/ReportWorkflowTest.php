<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PolicyAcknowledgment;
use App\Models\PolicyDocument;
use App\Models\Report;
use App\Models\ReportActivity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $officer;

    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['grc.demo' => true]);
        Storage::fake('local');
        $this->seed();
        $this->employee = User::where('email', 'andi@grchub.test')->firstOrFail();
        $this->officer = User::where('email', 'nadia@grchub.test')->firstOrFail();
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        parent::tearDown();
    }

    public function test_employee_submission_can_be_reviewed_resolved_closed_and_reopened_with_history(): void
    {
        $this->actingAs($this->employee)->post(route('reports.store'), $this->submission([
            'reporter_id' => $this->officer->id,
            'status' => 'closed',
            'attachments' => [$this->fileWithContent('evidence.txt', "A sample observation collected for the demo.\n")],
        ]))->assertRedirect();
        $report = Report::latest('id')->firstOrFail();
        $this->assertSame($this->employee->id, $report->reporter_id);
        $this->assertSame('new', $report->status);
        $this->assertMatchesRegularExpression('/^GRC-\d{4}-\d{4,}$/', $report->code);
        $this->assertCount(1, $report->attachments);
        Storage::disk('local')->assertExists($report->attachments->first()->path);

        $this->actingAs($this->officer);
        $this->patch(route('reports.update', $report), $this->triage($report, ['status' => 'review']))->assertRedirect();
        $this->assertSame('review', $report->fresh()->status);
        $pic = User::where('email', 'raka@grchub.test')->firstOrFail();
        $this->patch(route('reports.update', $report), $this->triage($report, [
            'status' => 'progress', 'assigned_to' => $pic->id, 'due_date' => today()->addDays(3)->toDateString(),
        ]))->assertRedirect();
        $this->assertSame('progress', $report->fresh()->status);
        $resolution = 'Akses telah diperbaiki dan pemilik sistem mengonfirmasi hasil pemeriksaan.';
        $this->patch(route('reports.update', $report), $this->triage($report, ['status' => 'resolved', 'resolution' => $resolution]))->assertRedirect();
        $this->assertNotNull($report->fresh()->resolved_at);
        $this->patch(route('reports.update', $report), $this->triage($report, ['status' => 'closed']))->assertRedirect();
        $this->assertNotNull($report->fresh()->closed_at);
        $this->patch(route('reports.update', $report), $this->triage($report, ['status' => 'review']))->assertRedirect();
        $report->refresh();
        $this->assertSame('review', $report->status);
        $this->assertNull($report->resolution);
        $this->assertNull($report->resolved_at);
        $this->assertNull($report->closed_at);
        $this->assertSame(6, $report->version);
        $this->assertTrue($report->activities()->where('action', 'Laporan dibuka kembali')->where('detail', 'like', '%'.$resolution.'%')->exists());
        $this->assertTrue(AuditLog::where('report_id', $report->id)->where('action', 'Laporan dibuka kembali')->where('detail', 'like', '%'.$resolution.'%')->exists());
    }

    public function test_workflow_rejects_skips_missing_assignee_deadline_and_resolution(): void
    {
        $this->actingAs($this->officer);
        $new = Report::where('status', 'new')->firstOrFail();
        $this->patch(route('reports.update', $new), $this->triage($new, ['status' => 'closed', 'resolution' => 'Invalid shortcut.']))->assertSessionHasErrors('status');
        $this->assertSame('new', $new->fresh()->status);
        $review = Report::where('status', 'review')->firstOrFail();
        $version = $review->version;
        $this->patch(route('reports.update', $review), $this->triage($review, ['status' => 'progress', 'assigned_to' => null, 'due_date' => null]))->assertSessionHasErrors(['assigned_to', 'due_date']);
        $this->patch(route('reports.update', $review), $this->triage($review, ['status' => 'progress', 'assigned_to' => $this->officer->id, 'due_date' => null]))->assertSessionHasErrors('due_date');
        $this->patch(route('reports.update', $review), $this->triage($review, ['status' => 'resolved', 'resolution' => '']))->assertSessionHasErrors('resolution');
        $this->assertSame($version, $review->fresh()->version);
        $resolved = Report::where('status', 'resolved')->firstOrFail();
        $this->patch(route('reports.update', $resolved), $this->triage($resolved, ['status' => 'closed', 'resolution' => null]))->assertSessionHasErrors('resolution');
        $this->assertSame('resolved', $resolved->fresh()->status);
    }

    public function test_stale_update_cannot_overwrite_a_newer_change_or_add_history(): void
    {
        $report = Report::where('status', 'review')->firstOrFail();
        $stale = $this->triage($report, ['priority' => 'low']);
        $this->actingAs($this->officer)->patch(route('reports.update', $report), $this->triage($report, ['priority' => 'critical']))->assertRedirect();
        $auditCount = AuditLog::count();
        $this->patch(route('reports.update', $report), $stale)->assertSessionHasErrors('version');
        $this->assertSame('critical', $report->fresh()->priority);
        $this->assertSame(2, $report->fresh()->version);
        $this->assertSame($auditCount, AuditLog::count());
    }

    public function test_ownership_and_internal_notes_are_enforced_on_the_server(): void
    {
        $mine = Report::where('reporter_id', $this->employee->id)->where('status', 'progress')->firstOrFail();
        $other = Report::where('reporter_id', '!=', $this->employee->id)->firstOrFail();
        $this->actingAs($this->employee)->get(route('reports.show', $other))->assertForbidden();
        $this->post(route('comments.store', $other), ['body' => 'Attempted unauthorized comment.'])->assertForbidden();
        $this->patch(route('reports.update', $mine), $this->triage($mine, ['priority' => 'low']))->assertForbidden();
        $this->post(route('comments.store', $mine), ['body' => 'An employee cannot make this internal.', 'is_internal' => 1])->assertForbidden();
        $this->post(route('comments.store', $mine), ['body' => 'Informasi tambahan dari pelapor.', 'is_internal' => 0])->assertRedirect();
        $this->assertDatabaseHas('report_comments', ['report_id' => $mine->id, 'user_id' => $this->employee->id, 'body' => 'Informasi tambahan dari pelapor.', 'is_internal' => 0]);
        $secret = 'Internal marker: investigation detail restricted to GRC.';
        $this->actingAs($this->officer)->post(route('comments.store', $mine), ['body' => $secret, 'is_internal' => 1])->assertRedirect();
        $this->actingAs($this->employee)->get(route('reports.show', $mine))->assertOk()->assertDontSee($secret)->assertDontSee('Catatan internal ditambahkan');
        $this->actingAs($this->officer)->get(route('reports.show', $mine))->assertOk()->assertSee($secret);
    }

    public function test_closed_reports_reject_comments_for_both_roles_until_reopened(): void
    {
        $report = Report::where('status', 'closed')->firstOrFail();
        $owner = $report->reporter;
        $commentCount = $report->comments()->count();
        $activityCount = $report->activities()->count();
        $auditCount = AuditLog::count();

        $this->actingAs($owner)->post(route('comments.store', $report), [
            'body' => 'Tambahan informasi dari pelapor.', 'is_internal' => 0,
        ])->assertSessionHasErrors('body');
        $this->actingAs($this->officer)->post(route('comments.store', $report), [
            'body' => 'Catatan tambahan untuk tim GRC.', 'is_internal' => 1,
        ])->assertSessionHasErrors('body');
        $this->assertSame($commentCount, $report->comments()->count());
        $this->assertSame($activityCount, $report->activities()->count());
        $this->assertSame($auditCount, AuditLog::count());

        $this->patch(route('reports.update', $report), $this->triage($report, ['status' => 'review']))->assertRedirect();
        $this->assertSame('review', $report->fresh()->status);
        $this->actingAs($owner)->post(route('comments.store', $report), [
            'body' => 'Tambahan informasi setelah laporan dibuka kembali.', 'is_internal' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($this->officer)->post(route('comments.store', $report), [
            'body' => 'Catatan internal setelah laporan dibuka kembali.', 'is_internal' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($commentCount + 2, $report->comments()->count());
    }

    public function test_attachment_count_individual_size_total_size_and_mime_are_validated_before_writing(): void
    {
        $this->actingAs($this->employee);
        $reportCount = Report::count();
        $fileCount = count(Storage::disk('local')->allFiles());
        $four = array_map(fn ($number) => UploadedFile::fake()->create('file-'.$number.'.txt', 1, 'text/plain'), range(1, 4));
        $this->post(route('reports.store'), $this->submission(['attachments' => $four]))->assertSessionHasErrors('attachments');
        $this->post(route('reports.store'), $this->submission(['attachments' => [UploadedFile::fake()->create('large.txt', 1025, 'text/plain')]]))->assertSessionHasErrors('attachments.0');
        $combined = array_map(fn ($number) => UploadedFile::fake()->create('file-'.$number.'.txt', 800, 'text/plain'), range(1, 3));
        $this->post(route('reports.store'), $this->submission(['attachments' => $combined]))->assertSessionHasErrors('attachments');
        $this->post(route('reports.store'), $this->submission(['attachments' => [$this->fileWithContent('fake.png', 'This is plain text with an image filename.')]]))->assertSessionHasErrors('attachments.0');
        $this->post(route('reports.store'), $this->submission(['attachments' => [$this->fileWithContent('script.php', '<?php echo "a script";')]]))->assertSessionHasErrors('attachments.0');
        $this->post(route('reports.store'), $this->submission(['attachments' => UploadedFile::fake()->create('single.txt', 1, 'text/plain')]))->assertSessionHasErrors('attachments');
        $this->assertSame($reportCount, Report::count());
        $this->assertSame($fileCount, count(Storage::disk('local')->allFiles()));
    }

    public function test_private_attachments_can_only_be_downloaded_by_owner_or_grc(): void
    {
        $mine = Report::where('reporter_id', $this->employee->id)->whereHas('attachments')->firstOrFail();
        $attachment = $mine->attachments()->firstOrFail();
        $otherEmployee = User::where('role', 'employee')->where('id', '!=', $this->employee->id)->firstOrFail();
        $this->actingAs($otherEmployee)->get(route('attachments.download', $attachment))->assertForbidden();
        $this->actingAs($this->employee)->get(route('attachments.download', $attachment))->assertOk()->assertDownload($attachment->original_name)->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->officer)->get(route('attachments.download', $attachment))->assertOk()->assertDownload($attachment->original_name);
        Storage::disk('local')->delete($attachment->path);
        $this->actingAs($this->employee)->get(route('attachments.download', $attachment))->assertNotFound();
    }

    public function test_failed_database_transaction_cleans_up_uploaded_files_and_report(): void
    {
        $count = Report::count();
        $fileCount = count(Storage::disk('local')->allFiles());
        ReportActivity::creating(function () {
            throw new RuntimeException('Simulated activity write failure.');
        });
        try {
            $this->withoutExceptionHandling()->actingAs($this->employee)->post(route('reports.store'), $this->submission([
                'attachments' => [$this->fileWithContent('evidence.txt', 'Evidence that must roll back with the report.')],
            ]));
            $this->fail('The simulated database failure should be rethrown.');
        } catch (RuntimeException $error) {
            $this->assertSame('Simulated activity write failure.', $error->getMessage());
        } finally {
            ReportActivity::flushEventListeners();
        }
        $this->assertSame($count, Report::count());
        $this->assertSame($fileCount, count(Storage::disk('local')->allFiles()));
    }

    public function test_repeated_seeding_preserves_edited_records_passwords_and_evidence(): void
    {
        $report = Report::firstOrFail();
        $report->update(['title' => 'Judul yang sudah diubah pengguna.']);
        $policy = PolicyDocument::firstOrFail();
        $policy->update(['summary' => 'Ringkasan yang sudah diperbarui.']);
        $this->employee->update(['password' => Hash::make('A-new-demo-password!')]);
        $counts = [Report::count(), AuditLog::count(), count(Storage::disk('local')->allFiles())];
        $this->seed();
        $this->assertSame($counts, [Report::count(), AuditLog::count(), count(Storage::disk('local')->allFiles())]);
        $this->assertSame('Judul yang sudah diubah pengguna.', $report->fresh()->title);
        $this->assertSame('Ringkasan yang sudah diperbarui.', $policy->fresh()->summary);
        $this->assertTrue(Hash::check('A-new-demo-password!', $this->employee->fresh()->password));
    }

    public function test_policy_acknowledgment_is_idempotent_and_tracks_each_version(): void
    {
        $policy = PolicyDocument::where('slug', '!=', 'pol-access')->firstOrFail();
        $auditCount = AuditLog::count();
        $this->actingAs($this->employee)->post(route('policies.acknowledge', $policy))->assertRedirect();
        $this->post(route('policies.acknowledge', $policy))->assertRedirect();
        $this->assertSame(1, PolicyAcknowledgment::where('user_id', $this->employee->id)->where('policy_document_id', $policy->id)->count());
        $this->assertSame($auditCount + 1, AuditLog::count());
        $policy->update(['version' => '3.0']);
        $this->post(route('policies.acknowledge', $policy))->assertRedirect();
        $this->assertSame(2, PolicyAcknowledgment::where('user_id', $this->employee->id)->where('policy_document_id', $policy->id)->count());
        $this->assertSame($auditCount + 2, AuditLog::count());
    }

    private function submission(array $overrides = []): array
    {
        return array_replace([
            'title' => 'Temuan akses yang perlu diperiksa',
            'description' => 'Pelapor menemukan akses yang tidak sesuai dengan tugasnya dan meminta tim GRC melakukan pemeriksaan.',
            'category' => 'security', 'priority' => 'high', 'incident_date' => today()->toDateString(),
            'location' => 'Aplikasi internal', 'policy_document_id' => PolicyDocument::firstOrFail()->id,
        ], $overrides);
    }

    private function triage(Report $report, array $overrides = []): array
    {
        $report->refresh();

        return array_replace([
            'version' => $report->version, 'status' => $report->status, 'priority' => $report->priority,
            'assigned_to' => $report->assigned_to, 'due_date' => $report->due_date?->toDateString(),
            'policy_document_id' => $report->policy_document_id, 'resolution' => $report->resolution,
        ], $overrides);
    }

    private function fileWithContent(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'grc-test-');
        file_put_contents($path, $contents);
        $this->temporaryFiles[] = $path;

        return new UploadedFile($path, $name, null, null, true);
    }
}
