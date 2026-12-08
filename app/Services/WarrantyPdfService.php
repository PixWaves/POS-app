<?php

namespace App\Services;

use App\Models\Business;
use Barryvdh\DomPDF\Facade\Pdf;
use Dskripchenko\PhpPdf\Pdf\Merge\PdfMerger;
use Dskripchenko\PhpPdf\Pdf\Merge\PdfSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class WarrantyPdfService
{
    public function validateSelection(bool $selected, ?Business $business): void
    {
        if (! $selected) {
            return;
        }

        $warrantyPath = (string) ($business?->warranty_letter_path ?? '');
        if ($warrantyPath === '' || ! Storage::disk('public')->exists($warrantyPath)) {
            throw new RuntimeException('Warranty Letter is selected, but no valid master Warranty PDF is configured.');
        }
    }

    public function render(Model $document, string $view, array $data): string
    {
        return $this->renderWithPaper($document, $view, $data, 'a4', 'portrait');
    }

    public function renderWithPaper(
        Model $document,
        string $view,
        array $data,
        string|array $paper,
        string $orientation = 'portrait'
    ): string {
        $invoiceBytes = Pdf::loadView($view, $data)->setPaper($paper, $orientation)->output();

        $document->loadMissing(['business', 'warrantyAttachments']);
        $sources = [PdfSource::fromBytes($invoiceBytes)];

        if ((bool) ($document->attach_warranty_letter ?? false)) {
            $this->validateSelection(true, $document->business);
            $sources[] = PdfSource::fromFile(
                Storage::disk('public')->path((string) $document->business?->warranty_letter_path)
            );
        }

        foreach ($document->warrantyAttachments as $attachment) {
            if (Storage::disk('local')->exists($attachment->storage_path)) {
                $sources[] = PdfSource::fromFile(Storage::disk('local')->path($attachment->storage_path));
            }
        }

        return count($sources) === 1 ? $invoiceBytes : $this->merge($sources);
    }

    public function hasOutputAttachments(Model $document): bool
    {
        if ((bool) ($document->attach_warranty_letter ?? false)) {
            return true;
        }

        return $document->warrantyAttachments()->exists();
    }

    /** @param list<PdfSource> $sources */
    protected function merge(array $sources): string
    {
        $output = PdfMerger::create();

        foreach ($sources as $source) {
            $output->append($source);
        }

        return $output->toBytes();
    }
}
