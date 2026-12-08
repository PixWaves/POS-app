<?php

namespace App\Services;

use App\Models\DocumentEditLog;
use App\Models\Invoice;
use App\Models\ProformaInvoice;
use Illuminate\Support\Facades\Schema;

class DocumentEditLogService
{
    public function record(Invoice|ProformaInvoice $document, array $before, ?int $editorId = null): ?DocumentEditLog
    {
        if (! Schema::hasTable('document_edit_logs')) {
            return null;
        }

        $document->refresh();
        $document->load('items');
        $after = DocumentEditLog::snapshot($document);
        $changes = DocumentEditLog::diff($before, $after);

        if ($changes === []) {
            return null;
        }

        return DocumentEditLog::query()->create([
            'business_id' => $document->business_id,
            'branch_id' => $document->branch_id,
            'document_type' => $document instanceof Invoice ? Invoice::class : ProformaInvoice::class,
            'document_id' => $document->id,
            'document_no' => $document->document_no,
            'edited_by' => $editorId,
            'before_values' => $before,
            'after_values' => $after,
            'changes' => $changes,
        ]);
    }
}
