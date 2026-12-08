<?php

namespace App\Imports;

use App\Models\Manufacturer;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Services\ProductItemCodeService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;

class ProductsImport implements ToCollection
{
    protected array $imported = [];

    protected array $skipped = [];

    protected array $failed = [];

    protected array $duplicateModelNumbers = [];

    public function __construct(
        protected int $businessId,
        protected int $userId,
        protected int $branchId,
        protected ?string $forcedInvoiceGroup = null,
    ) {}

    public function collection(Collection $rows): void
    {
        $headerMap = $this->headerMap($rows->first()?->toArray() ?? []);
        $requiredHeaders = [
            'Item name' => ['ITEM DESCRIPTION', 'ITEM NAME', 'PRODUCT NAME'],
            'Model number' => ['MODEL NUMBER', 'MODEL NO'],
            'Purchase price' => ['PURCHASE PRICE'],
            'Category' => ['CATEGORY'],
        ];
        $missingHeaders = collect($requiredHeaders)
            ->reject(fn (array $aliases) => collect($aliases)->contains(fn (string $alias) => isset($headerMap[$alias])))
            ->keys()
            ->values();

        if ($missingHeaders->isNotEmpty()) {
            throw new \RuntimeException('Missing mandatory column(s): '.$missingHeaders->implode(', ').'. Download and use the sample template.');
        }
        $hasSeparatePriceColumns = isset($headerMap['MRP'])
            && collect([
                'LISTING SELLING PRICE',
                'LISTING PRICE',
                'SELLING PRICE',
                'SALES PRICE',
            ])->contains(fn (string $header): bool => isset($headerMap[$header]));
        $hasListingPrice = Schema::hasColumn('products', 'listing_price');
        $hasResellerPrice = Schema::hasColumn('products', 'reseller_price');
        $hasExtendedPrices = Schema::hasColumn('products', 'price_15');
        $seenModels = [];

        DB::transaction(function () use (
            $rows,
            $headerMap,
            $hasSeparatePriceColumns,
            $hasListingPrice,
            $hasResellerPrice,
            $hasExtendedPrices,
            &$seenModels,
        ) {
            foreach ($rows as $index => $row) {
                $excelRow = $index + 1;
                $modelNo = '';

                try {
                    $row = array_values($row->toArray());

                    if ($index === 0) {
                        continue;
                    }

                    if ($this->isRowEmpty($row)) {
                        continue;
                    }

                    $shift = $hasSeparatePriceColumns ? 1 : 0;
                    $rawPurchasePrice = $this->cell($row, $headerMap, ['PURCHASE PRICE'], 5, '');
                    $name = $this->clean($this->cell(
                        $row,
                        $headerMap,
                        ['ITEM DESCRIPTION', 'ITEM NAME', 'PRODUCT NAME'],
                        1
                    ));
                    $modelNo = strtoupper($this->clean($this->cell(
                        $row,
                        $headerMap,
                        ['MODEL NUMBER', 'MODEL NO'],
                        2
                    )));
                    if ($invalidPrice = $this->invalidPriceMessage($row, $headerMap)) {
                        $this->failed[] = [
                            'row' => $excelRow,
                            'model_no' => $modelNo ?: null,
                            'reason' => $invalidPrice,
                        ];

                        continue;
                    }
                    $prices = $this->priceValues($row, $headerMap, $hasSeparatePriceColumns);
                    $hsn = $this->clean($this->cell(
                        $row,
                        $headerMap,
                        ['HSN SAC', 'HSN SAC CODE', 'HSN'],
                        3
                    ));
                    $taxPercent = $this->toFloat($this->cell(
                        $row,
                        $headerMap,
                        ['GST', 'GST PERCENT', 'TAX PERCENT'],
                        4,
                        0
                    ));
                    $purchasePrice = $prices['purchase_price'];
                    $mrp = $prices['mrp'];
                    $listingPrice = $prices['listing_price'];
                    $dealerPrice = $prices['dealer_price'];
                    $resellerPrice = $hasResellerPrice
                        ? $prices['reseller_price']
                        : 0;
                    $price15 = $prices['price_15'];
                    $price20 = $prices['price_20'];
                    $price25 = $prices['price_25'];
                    $price30 = $prices['price_30'];
                    $price40 = $prices['price_40'];
                    $price50 = $prices['price_50'];
                    $price55 = $prices['price_55'];
                    $qty = $this->toInt($this->cell($row, $headerMap, ['QTY', 'QUANTITY', 'STOCK', 'STOCK QUANTITY'], 9 + $shift, 0));
                    $unitName = $this->clean($this->cell(
                        $row,
                        $headerMap,
                        ['UNIT TYPE', 'UNIT'],
                        10 + $shift,
                        'Piece'
                    ));
                    $manufacturer = $this->clean($this->cell(
                        $row,
                        $headerMap,
                        ['MANUFACTURER'],
                        11 + $shift
                    ));
                    $category = $this->clean($this->cell($row, $headerMap, ['CATEGORY'], 12 + $shift));
                    $preferredVendor = $this->clean($this->cell(
                        $row,
                        $headerMap,
                        ['PREFERRED VENDOR'],
                        13 + $shift
                    ));
                    $description = $this->clean($this->cell(
                        $row,
                        $headerMap,
                        ['DESCRIPTION'],
                        14 + $shift
                    ));
                    $invoiceGroup = strtolower($this->clean($this->cell(
                        $row,
                        $headerMap,
                        ['INVOICE GROUP', 'PRODUCT GROUP'],
                        null,
                        ''
                    )));
                    $isSerialized = $this->toBool($this->cell(
                        $row,
                        $headerMap,
                        ['SERIALIZED ITEM', 'SERIALISED ITEM', 'IS SERIALIZED'],
                        null,
                        'No'
                    ));
                    $reorderLevel = $this->toInt($this->cell(
                        $row,
                        $headerMap,
                        ['REORDER LEVEL'],
                        null,
                        0
                    ));
                    $trackInventory = $this->toBool($this->cell(
                        $row,
                        $headerMap,
                        ['TRACK INVENTORY'],
                        null,
                        'Yes'
                    ));
                    $status = $this->toBool($this->cell(
                        $row,
                        $headerMap,
                        ['STATUS'],
                        null,
                        'Active'
                    ));

                    if ($modelNo === '') {
                        $this->failed[] = [
                            'row' => $excelRow,
                            'model_no' => null,
                            'reason' => 'Model Number is required.',
                        ];

                        continue;
                    }

                    if ($name === '') {
                        $this->failed[] = [
                            'row' => $excelRow,
                            'model_no' => $modelNo,
                            'reason' => 'Product name is required.',
                        ];

                        continue;
                    }

                    if ($category === '') {
                        $this->failed[] = [
                            'row' => $excelRow,
                            'model_no' => $modelNo,
                            'reason' => 'Category is required.',
                        ];

                        continue;
                    }

                    if (trim((string) $rawPurchasePrice) === '' || ! is_numeric(str_replace(',', '', (string) $rawPurchasePrice))) {
                        $this->failed[] = [
                            'row' => $excelRow,
                            'model_no' => $modelNo,
                            'reason' => 'Purchase Price is required and must be numeric.',
                        ];

                        continue;
                    }

                    // Duplicates are only rejected within the same import branch.
                    if (isset($seenModels[$modelNo])) {
                        $this->recordSkipped($excelRow, $modelNo, 'Duplicate Model Number in the import file for this branch.');

                        continue;
                    }

                    $seenModels[$modelNo] = true;

                    $product = Product::where('business_id', $this->businessId)
                        ->where('branch_id', $this->branchId)
                        ->whereRaw('UPPER(TRIM(model_no)) = ?', [$modelNo])
                        ->first();

                    if ($product) {
                        $this->recordSkipped($excelRow, $modelNo, 'A product with this Model Number already exists in this branch.');

                        continue;
                    }

                    $categoryId = $this->resolveCategoryId($category);
                    $manufacturerId = $this->resolveManufacturerId($manufacturer);
                    $unitId = $this->resolveUnitId($unitName);

                    $product = new Product;
                    $product->business_id = $this->businessId;
                    $product->branch_id = $this->branchId;
                    $product->created_by = $this->userId;
                    $newCurrentStock = $qty;
                    $newOpeningStock = $qty;

                    $product->name = Str::upper($name);
                    $product->type = 'goods';
                    $product->item_type = 'single';
                    $product->item_code = app(ProductItemCodeService::class)->generate(
                        $this->businessId,
                        $this->branchId
                    );
                    $product->sku = null;
                    $product->barcode = null;
                    $product->hsn_sac_code = $hsn ?: null;
                    $product->tax_preference = 'Taxable';
                    $product->tax_percent = $taxPercent;
                    $product->model_no = $modelNo;
                    $product->purchase_price = $purchasePrice;
                    $product->dealer_price = $dealerPrice;
                    if ($hasResellerPrice) {
                        $product->reseller_price = $resellerPrice;
                    }
                    if ($hasListingPrice) {
                        $product->listing_price = $listingPrice;
                    }
                    if ($hasExtendedPrices) {
                        $product->price_15 = $price15;
                        $product->price_20 = $price20;
                        $product->price_25 = $price25;
                        if (Schema::hasColumn('products', 'price_30')) {
                            $product->price_30 = $price30;
                        }
                        if (Schema::hasColumn('products', 'price_40')) {
                            $product->price_40 = $price40;
                        }
                        if (Schema::hasColumn('products', 'price_50')) {
                            $product->price_50 = $price50;
                        }
                        if (Schema::hasColumn('products', 'price_55')) {
                            $product->price_55 = $price55;
                        }
                        $product->invoice_group = in_array($this->forcedInvoiceGroup, ['domestic', 'professional'], true)
                            ? $this->forcedInvoiceGroup
                            : (in_array($invoiceGroup, ['domestic', 'professional'], true)
                                ? $invoiceGroup
                                : $this->inferInvoiceGroup($category));
                    }
                    $product->sales_price = $listingPrice;
                    $product->mrp = $mrp;
                    $product->preferred_vendor = $preferredVendor ?: null;
                    $product->opening_stock = $newOpeningStock;
                    $product->current_stock = $newCurrentStock;
                    $product->reorder_level = $reorderLevel;
                    $product->track_inventory = $trackInventory ? 1 : 0;
                    $product->is_serialized = $isSerialized ? 1 : 0;
                    $product->returnable_item = 1;
                    $product->description = $description ?: null;
                    $product->status = $status ? 1 : 0;
                    $product->category_id = $categoryId;
                    $product->manufacturer_id = $manufacturerId;
                    $product->unit_id = $unitId;
                    $product->save();

                    if ($qty > 0) {
                        StockMovement::create([
                            'business_id' => $this->businessId,
                            'product_id' => $product->id,
                            'branch_id' => $this->branchId,
                            'movement_date' => now()->toDateString(),
                            'movement_at' => now(),
                            'movement_type' => 'received',
                            'qty' => $qty,
                            'balance_qty' => $newCurrentStock,
                            'unit_cost' => $purchasePrice,
                            'amount' => round($qty * $purchasePrice, 2),
                            'reference_type' => 'import',
                            'reference_id' => $product->id,
                            'notes' => 'Imported opening stock',
                            'created_by' => $this->userId,
                            'performed_by' => $this->userId,
                        ]);
                    }

                    ProductBranchStock::updateOrCreate(
                        [
                            'business_id' => $this->businessId,
                            'product_id' => $product->id,
                            'branch_id' => $this->branchId,
                        ],
                        [
                            'opening_qty' => $newOpeningStock,
                            'opening_value' => round($newOpeningStock * $purchasePrice, 2),
                            'closing_qty' => $newCurrentStock,
                            'closing_value' => round($newCurrentStock * $purchasePrice, 2),
                            'updated_by' => $this->userId,
                            'last_movement_at' => now(),
                        ]
                    );

                    $this->imported[] = [
                        'row' => $excelRow,
                        'model_no' => $modelNo,
                        'name' => $product->name,
                    ];
                } catch (QueryException $exception) {
                    if ((string) $exception->getCode() === '23000') {
                        $this->recordSkipped($excelRow, $modelNo, 'A product with this Model Number already exists in this branch.');

                        continue;
                    }

                    $this->failed[] = [
                        'row' => $excelRow,
                        'model_no' => $modelNo ?: null,
                        'reason' => $exception->getMessage(),
                    ];
                } catch (\Throwable $exception) {
                    $this->failed[] = [
                        'row' => $excelRow,
                        'model_no' => $modelNo ?: null,
                        'reason' => $exception->getMessage(),
                    ];
                }
            }
        });
    }

    public function summary(): array
    {
        return [
            'imported' => $this->imported,
            'skipped' => $this->skipped,
            'duplicate_model_numbers' => array_values(array_unique($this->duplicateModelNumbers)),
            'failed' => $this->failed,
            'counts' => [
                'imported' => count($this->imported),
                'skipped' => count($this->skipped),
                'failed' => count($this->failed),
            ],
        ];
    }

    protected function recordSkipped(int $row, string $modelNo, string $reason): void
    {
        $this->skipped[] = [
            'row' => $row,
            'model_no' => $modelNo,
            'reason' => $reason,
        ];
        $this->duplicateModelNumbers[] = $modelNo;
    }

    protected function isRowEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    protected function headerMap(array $headerRow): array
    {
        $map = [];

        foreach (array_values($headerRow) as $index => $header) {
            $normalized = $this->normalizeHeader($header);

            if ($normalized !== '' && ! isset($map[$normalized])) {
                $map[$normalized] = $index;
            }
        }

        return $map;
    }

    protected function priceValues(
        array $row,
        array $headerMap,
        bool $hasSeparatePriceColumns
    ): array {
        $shift = $hasSeparatePriceColumns ? 1 : 0;
        $combinedPrice = $this->cell($row, $headerMap, ['MRP SELLING PRICE'], 6, 0);

        $purchasePrice = $this->toFloat($this->cell(
            $row,
            $headerMap,
            ['PURCHASE PRICE'],
            5,
            0
        ));
        $mrp = $this->toFloat($this->cell(
            $row,
            $headerMap,
            ['MRP', 'MRP LIST PRICE 30', 'MRP LIST PRICE'],
            null,
            $combinedPrice
        ));
        $listingPrice = $this->toFloat($this->cell(
            $row,
            $headerMap,
            ['LISTING SELLING PRICE', 'LISTING PRICE', 'SELLING PRICE', 'SALES PRICE', 'MRP LIST PRICE 30'],
            null,
            $combinedPrice
        ));

        return [
            'purchase_price' => $purchasePrice,
            'mrp' => $mrp > 0 ? $mrp : round($purchasePrice * 1.30, 2),
            'listing_price' => $listingPrice > 0 ? $listingPrice : round($purchasePrice * 1.30, 2),
            'dealer_price' => $this->toFloat($this->cell(
                $row,
                $headerMap,
                ['DEALER PRICE'],
                7 + $shift,
                0
            )),
            'reseller_price' => $this->toFloat($this->cell(
                $row,
                $headerMap,
                ['RESELLER PRICE'],
                8 + $shift,
                0
            )),
            'price_15' => $this->percentageRate($row, $headerMap, ['PRICE 15', 'PRICE 15 PERCENT', 'PURCHASE 15', '15 RATE']),
            'price_20' => $this->percentageRate($row, $headerMap, ['PRICE 20', 'PRICE 20 PERCENT', 'PURCHASE 20', '20 RATE']),
            'price_25' => $this->percentageRate($row, $headerMap, ['PRICE 25', 'PRICE 25 PERCENT', 'PURCHASE 25', '25 RATE']),
            'price_30' => $this->percentageRate($row, $headerMap, ['PRICE 30', 'PRICE 30 PERCENT', '30 RATE']),
            'price_40' => $this->percentageRate($row, $headerMap, ['PRICE 40', 'PRICE 40 PERCENT', '40 RATE']),
            'price_50' => $this->percentageRate($row, $headerMap, ['PRICE 50', 'PRICE 50 PERCENT', '50 RATE']),
            'price_55' => $this->percentageRate($row, $headerMap, ['PRICE 55', 'PRICE 55 PERCENT', '55 RATE']),
        ];
    }

    protected function invalidPriceMessage(array $row, array $headerMap): ?string
    {
        $priceHeaders = [
            'PURCHASE PRICE',
            'MRP',
            'LISTING PRICE',
            'LISTING SELLING PRICE',
            'SELLING PRICE',
            'SALES PRICE',
            'DEALER PRICE',
            'RESELLER PRICE',
            'PRICE 15', '15 RATE',
            'PRICE 20', '20 RATE',
            'PRICE 25', '25 RATE',
            'PRICE 30', '30 RATE',
            'PRICE 40', '40 RATE',
            'PRICE 50', '50 RATE',
            'PRICE 55', '55 RATE',
        ];

        foreach ($priceHeaders as $header) {
            if (! isset($headerMap[$header])) {
                continue;
            }

            $value = $row[$headerMap[$header]] ?? '';
            if (trim((string) $value) !== '' && ! is_numeric(str_replace(',', '', (string) $value))) {
                return ucwords(strtolower($header)).' must be numeric.';
            }
        }

        return null;
    }

    protected function percentageRate(array $row, array $headerMap, array $headers): float
    {
        return $this->toFloat($this->cell($row, $headerMap, $headers, null, 0));
    }

    protected function inferInvoiceGroup(?string $category): string
    {
        $category = strtoupper((string) $category);

        return str_contains($category, 'DOMESTIC')
            || str_contains($category, 'COOKWARE')
            || str_contains($category, 'HOTPOT')
                ? 'domestic'
                : 'professional';
    }

    protected function cell(
        array $row,
        array $headerMap,
        array $headers,
        ?int $fallbackIndex = null,
        mixed $default = ''
    ): mixed {
        foreach ($headers as $header) {
            if (isset($headerMap[$header])) {
                return $row[$headerMap[$header]] ?? $default;
            }
        }

        return $fallbackIndex === null
            ? $default
            : ($row[$fallbackIndex] ?? $default);
    }

    protected function normalizeHeader(mixed $value): string
    {
        $header = Str::upper($this->clean($value));

        return trim((string) preg_replace('/[^A-Z0-9]+/', ' ', $header));
    }

    protected function clean($value): string
    {
        $text = (string) $value;
        $text = str_replace(["\r\n", "\r", "\n"], ' ', $text);
        $text = preg_replace('/\s+/', ' ', $text);

        return trim($text);
    }

    protected function toFloat($value): float
    {
        $value = str_replace(',', '', (string) $value);

        return is_numeric($value) ? (float) $value : 0.0;
    }

    protected function toInt($value): int
    {
        return (int) round($this->toFloat($value));
    }

    protected function toBool($value): bool
    {
        $value = strtolower(trim((string) $value));

        return in_array($value, ['yes', 'y', '1', 'true', 'active'], true);
    }

    protected function resolveCategoryId(?string $name): ?int
    {
        if (! $name) {
            return null;
        }

        return ProductCategory::firstOrCreate(
            ['business_id' => $this->businessId, 'name' => $name],
            ['status' => 1]
        )->id;
    }

    protected function resolveManufacturerId(?string $name): ?int
    {
        if (! $name) {
            return null;
        }

        return Manufacturer::firstOrCreate(
            ['business_id' => $this->businessId, 'name' => $name],
            ['status' => 1]
        )->id;
    }

    protected function resolveUnitId(?string $name): ?int
    {
        if (! $name) {
            return null;
        }

        return Unit::firstOrCreate(
            ['business_id' => $this->businessId, 'name' => $name],
            ['short_name' => substr($name, 0, 5), 'status' => 1]
        )->id;
    }
}
