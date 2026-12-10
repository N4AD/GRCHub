<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PolicyAcknowledgment;
use App\Models\PolicyDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PolicyController extends Controller
{
    public function index(Request $request): View
    {
        $policies = PolicyDocument::query()->with(['acknowledgments' => fn ($query) => $query->where('user_id', $request->user()->id)])->orderBy('code')->get();

        return view('policies.index', compact('policies'));
    }

    public function show(Request $request, PolicyDocument $policy): View
    {
        $acknowledgment = $policy->acknowledgments()->where('user_id', $request->user()->id)->where('version', $policy->version)->first();
        $relatedReports = $policy->reports()->visibleTo($request->user())->with('reporter')->latest()->limit(8)->get();

        return view('policies.show', compact('policy', 'acknowledgment', 'relatedReports'));
    }

    public function acknowledge(Request $request, PolicyDocument $policy): RedirectResponse
    {
        DB::transaction(function () use ($request, $policy) {
            $acknowledgment = PolicyAcknowledgment::firstOrCreate([
                'user_id' => $request->user()->id,
                'policy_document_id' => $policy->id,
                'version' => $policy->version,
            ], ['acknowledged_at' => now()]);
            if ($acknowledgment->wasRecentlyCreated) {
                AuditLog::create(['user_id' => $request->user()->id, 'action' => 'Kebijakan diakui', 'detail' => $policy->code.' — '.$policy->title.' versi '.$policy->version, 'is_internal' => false]);
            }
        });

        return redirect()->route('policies.show', $policy)->with('success', 'Konfirmasi pemahaman kebijakan berhasil dicatat.');
    }
}
