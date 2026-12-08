<?php

namespace App\Http\Controllers;

use App\Models\DocumentAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentAttachmentController extends Controller
{
    public function download(Request $request, DocumentAttachment $attachment)
    {
        abort_unless((int) $attachment->business_id === (int) auth()->user()->business_id, 403);
        abort_unless(Storage::disk('local')->exists($attachment->storage_path), 404);

        if ($request->boolean('inline')) {
            return response()->file(Storage::disk('local')->path($attachment->storage_path), [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$attachment->original_name.'"',
            ]);
        }

        return Storage::disk('local')->download($attachment->storage_path, $attachment->original_name, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
