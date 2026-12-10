<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Support\Grc;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        Grc::authorizeReport($request->user(), $attachment->report);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404, 'Lampiran tidak ditemukan.');

        return Storage::disk('local')->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
