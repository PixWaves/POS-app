<?php

namespace App\Services;

use App\Models\DocumentAttachment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class DocumentAttachmentService
{
    /**
     * @param  list<UploadedFile>  $files
     * @param  list<int|string>  $removeIds
     */
    public function sync(Model $document, array $files = [], array $removeIds = []): void
    {
        $document->loadMissing('warrantyAttachments');

        if ($removeIds !== []) {
            $document->warrantyAttachments
                ->whereIn('id', array_map('intval', $removeIds))
                ->each(fn (DocumentAttachment $attachment) => $this->delete($attachment));
        }

        $nextOrder = (int) $document->warrantyAttachments()->max('sort_order') + 1;
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                throw new RuntimeException('One of the selected warranty PDF files could not be uploaded.');
            }

            $directory = sprintf(
                'warranty-attachments/%d/%s/%d',
                (int) $document->business_id,
                Str::kebab(class_basename($document)),
                (int) $document->getKey(),
            );
            $storedName = Str::uuid().'.pdf';
            $path = $file->storeAs($directory, $storedName, 'local');

            if (! $path) {
                throw new RuntimeException('The warranty PDF could not be stored.');
            }

            $document->warrantyAttachments()->create([
                'business_id' => (int) $document->business_id,
                'original_name' => $this->safeOriginalName($file),
                'storage_path' => $path,
                'mime_type' => 'application/pdf',
                'size_bytes' => (int) ($file->getSize() ?: 0),
                'sort_order' => $nextOrder++,
                'created_by' => auth()->id(),
            ]);
        }

        $document->unsetRelation('warrantyAttachments');
    }

    public function copy(Model $source, Model $target): void
    {
        $source->loadMissing('warrantyAttachments');

        foreach ($source->warrantyAttachments as $attachment) {
            if (! Storage::disk('local')->exists($attachment->storage_path)) {
                continue;
            }

            $directory = sprintf(
                'warranty-attachments/%d/%s/%d',
                (int) $target->business_id,
                Str::kebab(class_basename($target)),
                (int) $target->getKey(),
            );
            $path = $directory.'/'.Str::uuid().'.pdf';
            Storage::disk('local')->put($path, Storage::disk('local')->get($attachment->storage_path));

            $target->warrantyAttachments()->create([
                'business_id' => (int) $target->business_id,
                'original_name' => $attachment->original_name,
                'storage_path' => $path,
                'mime_type' => 'application/pdf',
                'size_bytes' => $attachment->size_bytes,
                'sort_order' => $attachment->sort_order,
                'created_by' => auth()->id(),
            ]);
        }
    }

    public function delete(DocumentAttachment $attachment): void
    {
        Storage::disk('local')->delete($attachment->storage_path);
        $attachment->delete();
    }

    private function safeOriginalName(UploadedFile $file): string
    {
        $name = trim((string) $file->getClientOriginalName());
        $name = preg_replace('/[^A-Za-z0-9._()\- ]+/', '_', $name);

        return Str::limit($name ?: 'warranty-letter.pdf', 255, '');
    }
}
