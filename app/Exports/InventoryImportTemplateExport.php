<?php

namespace App\Exports;

use App\Models\ProductCategory;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InventoryImportTemplateExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles
{
    /** @var array<string, string> */
    private array $priceFields;

    public function __construct(private readonly int $businessId)
    {
        $available = collect(ProductCategory::PRICE_FIELDS)
            ->filter(fn (string $label, string $field) => Schema::hasColumn('products', $field));

        $categories = ProductCategory::query()
            ->where('business_id', $this->businessId)
            ->get();

        $configuredFields = $categories
            ->flatMap(fn (ProductCategory $category) => array_keys($category->enabledPriceFields()))
            ->unique();
        $configuredFields->push('purchase_price');

        $this->priceFields = $available
            ->when(
                $categories->isNotEmpty(),
                fn ($fields) => $fields->filter(fn (string $label, string $field) => $configuredFields->contains($field))
            )
            ->all();
    }

    public function headings(): array
    {
        return array_merge(
            ['Item Name', 'Model No', 'Category', 'HSN', 'GST %', 'Stock', 'Unit', 'Manufacturer'],
            array_values($this->priceFields),
            ['Preferred Vendor', 'Description', 'Invoice Group', 'Serialized Item', 'Reorder Level', 'Track Inventory', 'Status'],
        );
    }

    public function array(): array
    {
        $sample = [
            'Item Name' => 'Sample Item',
            'Model No' => 'SAMPLE-001',
            'Category' => 'Professional Equipment',
            'HSN' => '8419',
            'GST %' => 18,
            'Stock' => 10,
            'Unit' => 'Piece',
            'Manufacturer' => 'Sample Manufacturer',
            'Preferred Vendor' => '',
            'Description' => 'Delete this sample row before importing',
            'Invoice Group' => 'professional',
            'Serialized Item' => 'No',
            'Reorder Level' => 2,
            'Track Inventory' => 'Yes',
            'Status' => 'Active',
        ];

        foreach (array_keys($this->priceFields) as $field) {
            $sample[ProductCategory::PRICE_FIELDS[$field]] = match ($field) {
                'purchase_price' => 1000,
                'mrp' => 1800,
                'listing_price' => 1700,
                'dealer_price' => 1500,
                'reseller_price' => 1450,
                'price_15' => 1550,
                'price_20' => 1500,
                'price_25' => 1450,
                'price_30' => 1400,
                'price_40' => 1350,
                'price_50' => 1300,
                'price_55' => 1250,
                default => 0,
            };
        }

        return [[...collect($this->headings())->map(fn (string $heading) => $sample[$heading] ?? '')->all()]];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('A2');
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());

        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['argb' => 'FF198754']],
            ],
            2 => ['font' => ['italic' => true, 'color' => ['argb' => 'FF6C757D']]],
        ];
    }
}
