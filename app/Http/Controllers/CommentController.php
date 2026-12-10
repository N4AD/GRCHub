<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request, Report $report, ReportService $service): RedirectResponse
    {
        $service->addComment($request->user(), $report, $request->all());

        return redirect()->route('reports.show', $report)->with('success', 'Komentar berhasil ditambahkan.');
    }
}
