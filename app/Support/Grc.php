<?php

namespace App\Support;

use App\Models\Report;
use App\Models\User;

/** Small shared vocabulary; workflow rules live in ReportService. */
final class Grc
{
    public const CATEGORIES = [
        'security' => ['label' => 'Keamanan informasi', 'description' => 'Akun, perangkat, akses, atau data yang berisiko.', 'icon' => 'shield'],
        'compliance' => ['label' => 'Kepatuhan', 'description' => 'Kebijakan atau prosedur yang belum terpenuhi.', 'icon' => 'clipboard'],
        'operational' => ['label' => 'Operasional', 'description' => 'Gangguan proses atau layanan dalam pekerjaan.', 'icon' => 'settings'],
        'governance' => ['label' => 'Tata kelola', 'description' => 'Persetujuan, tanggung jawab, atau konflik kepentingan.', 'icon' => 'briefcase'],
    ];

    public const STATUSES = ['new' => 'Baru', 'review' => 'Ditinjau', 'progress' => 'Ditindaklanjuti', 'waiting' => 'Menunggu informasi', 'resolved' => 'Selesai', 'closed' => 'Ditutup'];

    public const PRIORITIES = ['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi', 'critical' => 'Kritis'];

    public const TRANSITIONS = [
        'new' => ['new', 'review'],
        'review' => ['review', 'progress', 'waiting', 'resolved'],
        'progress' => ['progress', 'waiting', 'resolved'],
        'waiting' => ['waiting', 'review', 'progress', 'resolved'],
        'resolved' => ['resolved', 'closed', 'progress'],
        'closed' => ['closed', 'review'],
    ];

    public const DONE_STATUSES = ['resolved', 'closed'];

    public static function allowedStatuses(Report $report): array
    {
        return self::TRANSITIONS[$report->status] ?? [];
    }

    public static function authorizeReport(User $user, Report $report): void
    {
        abort_unless($user->isGrc() || (int) $report->reporter_id === (int) $user->id, 403, 'Laporan ini tidak dapat diakses.');
    }

    public static function authorizeGrc(User $user): void
    {
        abort_unless($user->isGrc(), 403, 'Fitur ini hanya tersedia untuk tim GRC.');
    }
}
