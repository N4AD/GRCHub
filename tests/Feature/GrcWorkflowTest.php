<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PolicyDocument;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GrcWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $employee;

    private User $officer;

    protected function setUp(): void
    {
        parent::setUp();
        config(['grc.demo' => true]);
        Storage::fake('local');
        $this->seed();
        $this->employee = User::where('email', 'andi@grchub.test')->firstOrFail();
        $this->officer = User::where('email', 'nadia@grchub.test')->firstOrFail();
    }

    public function test_guests_are_redirected_to_login_for_every_private_workspace(): void
    {
        foreach (['/', '/reports', '/reports/create', '/policies', '/audit', '/guide', '/exports/reports', '/exports/backup', '/exports/audit'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $this->get('/login')->assertOk()->assertSee('Selamat datang kembali.');
    }

    public function test_login_uses_real_credentials_and_logout_ends_the_session(): void
    {
        $this->get('/reports')->assertRedirect(route('login'));
        $this->post('/login', ['email' => '  ANDI@GRCHUB.TEST  ', 'password' => 'GrcDemo!2026'])
            ->assertRedirect('/reports');
        $this->assertAuthenticatedAs($this->employee);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/reports')->assertRedirect(route('login'));
    }

    public function test_invalid_credentials_and_malformed_login_inputs_are_rejected(): void
    {
        $this->postJson('/login', ['email' => 'andi@grchub.test', 'password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->postJson('/login', ['email' => ['invalid'], 'password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest();
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/login', ['email' => 'unknown@grchub.test', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->postJson('/login', ['email' => 'unknown@grchub.test', 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_demo_credentials_are_hidden_when_demo_mode_is_disabled(): void
    {
        config(['grc.demo' => false]);
        $this->get('/login')->assertOk()->assertDontSee('GrcDemo!2026')->assertDontSee('andi@grchub.test');
    }

    public function test_employee_pages_render_with_only_their_own_reports(): void
    {
        $this->actingAs($this->employee)->get('/')
            ->assertOk()->assertViewHas('metrics', fn (array $metrics) => $metrics['total'] === 6);
        $this->get('/reports')->assertOk()->assertViewHas('reports', fn ($reports) => $reports->total() === 6 && $reports->every(fn ($report) => $report->reporter_id === $this->employee->id));
        foreach (['/reports/create', '/policies', '/guide'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach ($this->employee->reports()->get() as $report) {
            $this->get(route('reports.show', $report))->assertOk()->assertSee($report->code);
        }
        foreach (PolicyDocument::all() as $policy) {
            $this->get(route('policies.show', $policy))->assertOk()->assertSee($policy->title);
        }
    }

    public function test_grc_pages_render_all_reports_and_audit_history(): void
    {
        $this->actingAs($this->officer)->get('/')
            ->assertOk()->assertViewHas('metrics', fn (array $metrics) => $metrics['total'] === 14);
        $this->get('/reports')->assertOk()->assertViewHas('reports', fn ($reports) => $reports->total() === 14 && $reports->count() === 7);
        foreach (['/reports?scope=review', '/reports?scope=actions', '/reports?group=overdue', '/reports?page=2', '/audit', '/guide'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (Report::all() as $report) {
            $this->get(route('reports.show', $report))->assertOk()->assertSee($report->code);
        }
    }

    public function test_employees_cannot_access_other_peoples_reports_or_audit_exports(): void
    {
        $other = Report::where('reporter_id', '!=', $this->employee->id)->firstOrFail();
        $this->actingAs($this->employee)->get(route('reports.show', $other))->assertForbidden();
        $this->patch(route('reports.update', $other), [])->assertForbidden();
        $this->post(route('comments.store', $other), ['body' => 'Should never be saved'])->assertForbidden();
        $this->get('/audit')->assertForbidden();
        $this->get('/exports/audit')->assertForbidden();
        $this->assertDatabaseMissing('report_comments', ['body' => 'Should never be saved']);
    }

    public function test_internal_notes_are_hidden_from_employee_html_dashboard_and_backup(): void
    {
        $report = $this->employee->reports()->firstOrFail();
        $secret = 'GRC PRIVATE REVIEW MARKER 8321';
        $report->comments()->create(['user_id' => $this->officer->id, 'body' => $secret, 'is_internal' => true]);
        $report->activities()->create(['user_id' => $this->officer->id, 'action' => 'Catatan internal', 'detail' => $secret, 'is_internal' => true]);
        AuditLog::create(['user_id' => $this->officer->id, 'report_id' => $report->id, 'action' => 'Catatan internal', 'detail' => $secret, 'is_internal' => true]);

        $this->actingAs($this->employee)->get(route('reports.show', $report))->assertOk()->assertDontSee($secret);
        $this->get('/')->assertOk()->assertDontSee($secret);
        $response = $this->get('/exports/backup')->assertOk();
        $json = $response->streamedContent();
        $this->assertStringNotContainsString($secret, $json);
        $backup = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('my-reports', $backup['scope']);
        $this->assertCount(6, $backup['reports']);
        $this->assertStringNotContainsString('"password"', $json);
        $this->assertStringNotContainsString('"path"', $json);
        foreach ($backup['reports'] as $row) {
            $this->assertSame($this->employee->name, $row['reporter']['name']);
        }

        $this->actingAs($this->officer)->get(route('reports.show', $report))->assertOk()->assertSee($secret);
        $grcBackup = json_decode($this->get('/exports/backup')->assertOk()->streamedContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(14, $grcBackup['reports']);
        $this->assertStringContainsString($secret, json_encode($grcBackup));
    }

    public function test_csv_exports_all_filtered_records_across_pagination_and_respects_roles(): void
    {
        $this->actingAs($this->employee);
        $employeeRows = $this->csvRows($this->get('/exports/reports')->assertOk()->streamedContent());
        $this->assertCount(7, $employeeRows);
        foreach (array_slice($employeeRows, 1) as $row) {
            $this->assertSame($this->employee->name, $row[5]);
        }

        $this->actingAs($this->officer);
        $allRows = $this->csvRows($this->get('/exports/reports?page=2')->assertOk()->streamedContent());
        $this->assertCount(15, $allRows);
        $expected = Report::where('category', 'security')->where('priority', 'high')->count();
        $filteredRows = $this->csvRows($this->get('/exports/reports?category=security&priority=high')->assertOk()->streamedContent());
        $this->assertCount($expected + 1, $filteredRows);
    }

    public function test_csv_cells_do_not_execute_spreadsheet_formulas(): void
    {
        $report = $this->employee->reports()->firstOrFail();
        $report->update(['title' => '=SUM(1,2)']);
        $this->actingAs($this->employee);
        $rows = $this->csvRows($this->get('/exports/reports?q='.urlencode($report->code))->assertOk()->streamedContent());
        $this->assertCount(2, $rows);
        $this->assertSame("'=SUM(1,2)", $rows[1][1]);
    }

    public function test_audit_csv_uses_the_same_search_as_the_audit_page(): void
    {
        AuditLog::create(['user_id' => $this->officer->id, 'action' => 'Unique audit marker 6429', 'detail' => 'An isolated fixture.', 'is_internal' => true]);
        $this->actingAs($this->officer)->get('/audit?q=6429')->assertOk()->assertViewHas('audits', fn ($audits) => $audits->total() === 1);
        $rows = $this->csvRows($this->get('/exports/audit?q=6429')->assertOk()->streamedContent());
        $this->assertCount(2, $rows);
        $this->assertSame('Unique audit marker 6429', $rows[1][2]);
    }

    public function test_stored_report_and_comment_text_is_escaped_in_html(): void
    {
        $report = $this->employee->reports()->firstOrFail();
        $attack = '<script>window.grcAttack=1</script>';
        $report->update(['title' => $attack, 'description' => $attack]);
        $report->comments()->create(['user_id' => $this->employee->id, 'body' => $attack, 'is_internal' => false]);
        $this->actingAs($this->employee)->get(route('reports.show', $report))
            ->assertOk()->assertSee($attack)->assertDontSee($attack, false);
    }

    public function test_malformed_filters_and_missing_reports_do_not_crash(): void
    {
        $this->actingAs($this->employee)->get('/reports?status[]=new&q[]=oops&sort=unknown')->assertOk();
        $this->get('/reports/GRC-2099-NOT-FOUND')->assertNotFound();
    }

    public function test_reset_command_refuses_to_run_outside_demo_mode(): void
    {
        config(['grc.demo' => false]);
        $this->artisan('grc:reset-demo', ['--force' => true])->assertExitCode(1);
        $this->assertDatabaseCount('reports', 14);
    }

    /** @return list<list<string|null>> */
    private function csvRows(string $csv): array
    {
        $handle = fopen('php://temp', 'w+');
        fwrite($handle, preg_replace('/^\xEF\xBB\xBF/', '', $csv));
        rewind($handle);
        $rows = [];
        while (($row = fgetcsv($handle, null, ',', '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }
}
