<?php

namespace App\Http\Controllers;

use App\Services\AuditQuery;
use App\Support\Grc;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request, AuditQuery $queries): View
    {
        Grc::authorizeGrc($request->user());
        $filters = $queries->filters($request->query());
        $audits = $queries->query($filters)->paginate(15)->withQueryString();

        return view('audit.index', compact('audits', 'filters'));
    }
}
