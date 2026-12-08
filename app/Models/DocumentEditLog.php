<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DocumentEditLog extends Model
{
    protected $fillable = [
        'business_id',
        'branch_id',
        'document_type',
        'document_id',
        'document_no',
        'edited_by',
        'before_values',
        'after_values',
        'changes',
    ];

    protected function casts(): array
    {
        return [
            'before_values' => 'array',
            'after_values' => 'array',
            'changes' => 'array',
        ];
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'edited_by');
    }

    public function document(): MorphTo
    {
        return $this->morphTo();
    }

    public static function snapshot(Invoice|ProformaInvoice $document): array
    {
        $document->loadMissing('items');

        return [
            'document_no' => $document->document_no,
            'customer_name' => $document->customer_name,
            'subtotal' => round((float) $document->subtotal, 2),
            'discount_total' => round((float) $document->discount_total, 2),
            'cash_discount' => round((float) ($document->cash_discount ?? 0), 2),
            'tax_total' => round((float) $document->tax_total, 2),
            'round_off' => round((float) $document->round_off, 2),
            'grand_total' => round((float) $document->grand_total, 2),
            'paid_amount' => round((float) ($document->paid_amount ?? 0), 2),
            'installation_charge' => round((float) ($document->installation_charge ?? 0), 2),
            'transport_charge' => round((float) ($document->transport_charge ?? 0), 2),
            'courier_charge' => round((float) ($document->courier_charge ?? 0), 2),
            'freight_charge' => round((float) ($document->freight_charge ?? 0), 2),
            'packing_charge' => round((float) ($document->packing_charge ?? 0), 2),
            'wooden_packing_charge' => round((float) ($document->wooden_packing_charge ?? 0), 2),
            'items' => $document->items->map(static function ($item): array {
                return [
                    'item_name' => (string) ($item->item_name ?? ''),
                    'qty' => (int) ($item->qty ?? 0),
                    'price_type' => (string) ($item->price_type ?? ''),
                    'unit_price' => round((float) ($item->unit_price ?? $item->rate ?? 0), 2),
                    'discount_percent' => round((float) ($item->discount_percent ?? 0), 2),
                    'discount_amount' => round((float) ($item->discount_amount ?? 0), 2),
                    'taxable_value' => round((float) ($item->taxable_value ?? 0), 2),
                    'tax_percent' => round((float) ($item->tax_percent ?? 0), 2),
                    'line_total' => round((float) ($item->line_total ?? 0), 2),
                ];
            })->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<int, array{field: string, before: mixed, after: mixed}>
     */
    public static function diff(array $before, array $after): array
    {
        $labels = [
            'customer_name' => 'Customer',
            'subtotal' => 'Subtotal',
            'discount_total' => 'Total Discount Amount',
            'cash_discount' => 'Cash Discount',
            'tax_total' => 'Tax Total',
            'round_off' => 'Round Off',
            'grand_total' => 'Grand Total',
            'paid_amount' => 'Received Amount',
            'installation_charge' => 'Installation Charges',
            'transport_charge' => 'Transport Charges',
            'courier_charge' => 'Courier Charge',
            'freight_charge' => 'Freight Charges',
            'packing_charge' => 'Packing Charges',
            'wooden_packing_charge' => 'Wooden Packing Charges',
        ];

        $changes = [];

        foreach ($labels as $key => $label) {
            $previous = $before[$key] ?? null;
            $current = $after[$key] ?? null;

            if (is_numeric($previous) || is_numeric($current)) {
                if (round((float) $previous, 2) === round((float) $current, 2)) {
                    continue;
                }
            } elseif ((string) $previous === (string) $current) {
                continue;
            }

            $changes[] = [
                'field' => $label,
                'before' => $previous,
                'after' => $current,
            ];
        }

        $beforeItems = $before['items'] ?? [];
        $afterItems = $after['items'] ?? [];
        $max = max(count($beforeItems), count($afterItems));

        for ($index = 0; $index < $max; $index++) {
            $previousItem = $beforeItems[$index] ?? null;
            $currentItem = $afterItems[$index] ?? null;
            $itemLabel = 'Item '.($index + 1);

            if (! $previousItem) {
                $changes[] = [
                    'field' => $itemLabel,
                    'before' => null,
                    'after' => self::itemSummary($currentItem),
                ];
                continue;
            }

            if (! $currentItem) {
                $changes[] = [
                    'field' => $itemLabel,
                    'before' => self::itemSummary($previousItem),
                    'after' => null,
                ];
                continue;
            }

            if (self::itemSummary($previousItem) !== self::itemSummary($currentItem)) {
                $changes[] = [
                    'field' => $itemLabel,
                    'before' => self::itemSummary($previousItem),
                    'after' => self::itemSummary($currentItem),
                ];
            }
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>|null  $item
     */
    public static function itemSummary(?array $item): ?string
    {
        if (! $item) {
            return null;
        }

        return sprintf(
            '%s | Qty %s | Rate %s | Disc %% %s | Taxable %s | Total %s',
            $item['item_name'] ?: 'Item',
            $item['qty'] ?? 0,
            number_format((float) ($item['unit_price'] ?? 0), 2),
            number_format((float) ($item['discount_percent'] ?? 0), 2),
            number_format((float) ($item['taxable_value'] ?? 0), 2),
            number_format((float) ($item['line_total'] ?? 0), 2),
        );
    }
}
