<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceItemSerial;
use App\Models\Product;
use Illuminate\Support\Str;
use RuntimeException;

class SerialNumberService
{
    /** @return list<string> */
    public function parse(?string $value): array
    {
        return collect(preg_split('/[\r\n,;|]+/', (string) $value) ?: [])
            ->map(fn ($serial) => trim((string) $serial))
            ->filter()
            ->unique(fn (string $serial) => $this->normalize($serial))
            ->values()
            ->all();
    }

    public function normalize(string $serial): string
    {
        return Str::upper(preg_replace('/\s+/', '', trim($serial)) ?? '');
    }

    /** @return list<string> */
    public function validateForProduct(Product $product, int $quantity, ?string $value): array
    {
        $serials = $this->parse($value);

        if (! $product->is_serialized) {
            return $serials;
        }

        if (count($serials) !== $quantity) {
            throw new RuntimeException(
                "{$product->name} requires exactly {$quantity} unique serial number(s).",
            );
        }

        $masterSerials = $this->parse((string) ($product->serial_no ?? ''));
        if ($masterSerials !== []) {
            $allowed = array_map(fn (string $serial) => $this->normalize($serial), $masterSerials);
            foreach ($serials as $serial) {
                if (! in_array($this->normalize($serial), $allowed, true)) {
                    throw new RuntimeException("Serial number {$serial} does not belong to {$product->name}.");
                }
            }
        }

        return $serials;
    }

    /** @param list<string> $serials */
    public function allocate(Invoice $invoice, InvoiceItem $item, Product $product, array $serials): void
    {
        foreach ($serials as $serial) {
            $normalized = $this->normalize($serial);
            if ($normalized === '') {
                continue;
            }

            if (InvoiceItemSerial::query()
                ->where('business_id', $invoice->business_id)
                ->where('serial_number_normalized', $normalized)
                ->exists()) {
                throw new RuntimeException("Serial number {$serial} has already been sold.");
            }

            InvoiceItemSerial::create([
                'business_id' => $invoice->business_id,
                'branch_id' => $invoice->branch_id,
                'invoice_id' => $invoice->id,
                'invoice_item_id' => $item->id,
                'product_id' => $product->id,
                'serial_number' => $serial,
                'serial_number_normalized' => $normalized,
            ]);
        }
    }

    public function releaseForInvoice(Invoice $invoice): void
    {
        InvoiceItemSerial::query()->where('invoice_id', $invoice->id)->delete();
    }
}
