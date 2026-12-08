<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\MarketingPerson;
use App\Models\ProformaInvoice;
use App\Services\DocumentAttachmentService;
use App\Services\ProformaConversionService;
use App\Services\WarrantyPdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use Dskripchenko\PhpPdf\Pdf\Document as ModernPdfDocument;
use Dskripchenko\PhpPdf\Pdf\Reader\ReaderDocument;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class WarrantyAttachmentServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_multiple_warranty_pdfs_are_stored_ordered_merged_and_removable(): void
    {
        Storage::fake('local');
        $invoice = Invoice::query()->with(['items.product', 'business', 'branch', 'marketingPerson'])->first();
        if (! $invoice) {
            $this->markTestSkipped('The warranty integration test requires one invoice.');
        }

        $invoice->attach_warranty_letter = false;
        $modernPdf = new ModernPdfDocument;
        $modernPdf->useObjectStreams(true);
        $modernPdf->addPage();
        $onePagePdf = $modernPdf->toBytes();
        $this->assertStringContainsString('/Type /ObjStm', $onePagePdf);
        $files = [
            UploadedFile::fake()->createWithContent('Warranty Letter 1.pdf', $onePagePdf),
            UploadedFile::fake()->createWithContent('Product Warranty.pdf', $onePagePdf),
        ];

        $attachments = app(DocumentAttachmentService::class);
        $attachments->sync($invoice, $files);
        $invoice->refresh()->load(['items.product', 'business', 'branch', 'marketingPerson', 'warrantyAttachments']);

        $this->assertCount(2, $invoice->warrantyAttachments);
        $this->assertSame(['Warranty Letter 1.pdf', 'Product Warranty.pdf'], $invoice->warrantyAttachments->pluck('original_name')->all());
        foreach ($invoice->warrantyAttachments as $attachment) {
            Storage::disk('local')->assertExists($attachment->storage_path);
        }

        $baseBytes = Pdf::loadView('documents.invoice.pdf', ['invoice' => $invoice])->setPaper('a4', 'portrait')->output();
        $mergedBytes = app(WarrantyPdfService::class)->render($invoice, 'documents.invoice.pdf', ['invoice' => $invoice]);
        $this->assertSame($this->pageCount($baseBytes) + 2, $this->pageCount($mergedBytes));

        $removed = $invoice->warrantyAttachments->first();
        $attachments->sync($invoice, [], [$removed->id]);
        $this->assertCount(1, $invoice->fresh()->warrantyAttachments);
        Storage::disk('local')->assertMissing($removed->storage_path);
    }

    public function test_proforma_conversion_prefill_uses_selected_marketing_person(): void
    {
        $proforma = new ProformaInvoice([
            'marketing_person_id' => 73,
            'marketing_person_name' => 'Old Snapshot',
        ]);
        $proforma->setRelation('marketingPerson', new MarketingPerson(['name' => 'Arun Kumar']));
        $proforma->setRelation('items', new Collection);

        $prefill = app(ProformaConversionService::class)->buildInvoicePrefill($proforma, 'IGST');

        $this->assertSame(73, $prefill['marketing_person_id']);
        $this->assertSame('Arun Kumar', $prefill['sales_person_name']);
        $this->assertSame('Arun Kumar', $prefill['marketing_person_name']);
    }

    public function test_proforma_warranty_files_are_copied_to_the_converted_invoice(): void
    {
        Storage::fake('local');
        $proforma = ProformaInvoice::query()->first();
        $invoice = $proforma
            ? Invoice::query()->where('business_id', $proforma->business_id)->first()
            : null;

        if (! $proforma || ! $invoice) {
            $this->markTestSkipped('The conversion attachment test requires a proforma and invoice in the same business.');
        }

        $name = 'Conversion Warranty '.Str::uuid().'.pdf';
        $bytes = Pdf::loadHTML('<html><body>Conversion warranty</body></html>')->output();
        $attachments = app(DocumentAttachmentService::class);
        $attachments->sync($proforma, [UploadedFile::fake()->createWithContent($name, $bytes)]);
        $source = $proforma->warrantyAttachments()->where('original_name', $name)->firstOrFail();

        $attachments->copy($proforma, $invoice);
        $target = $invoice->warrantyAttachments()->where('original_name', $name)->firstOrFail();

        $this->assertNotSame($source->storage_path, $target->storage_path);
        Storage::disk('local')->assertExists($source->storage_path);
        Storage::disk('local')->assertExists($target->storage_path);
        $this->assertSame(
            Storage::disk('local')->get($source->storage_path),
            Storage::disk('local')->get($target->storage_path),
        );
    }

    private function pageCount(string $bytes): int
    {
        return ReaderDocument::fromBytes($bytes)->pageCount();
    }
}
