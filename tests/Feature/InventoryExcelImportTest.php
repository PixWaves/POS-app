<?php

namespace Tests\Feature;

use App\Exports\InventoryImportTemplateExport;
use App\Imports\ProductsImport;
use App\Models\Branch;
use App\Models\Product;
use App\Models\ProductBranchStock;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class InventoryExcelImportTest extends TestCase
{
    use DatabaseTransactions;

    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            File::delete($path);
        }

        parent::tearDown();
    }

    public function test_dynamic_template_contains_every_configured_price_type(): void
    {
        [$user] = $this->importContext();

        ProductCategory::create([
            'business_id' => $user->business_id,
            'name' => 'Template Test '.Str::uuid(),
            'status' => true,
            ...collect(array_keys(ProductCategory::PRICE_FIELDS))
                ->mapWithKeys(fn (string $field) => ['enable_'.$field => true])
                ->all(),
        ]);

        $bytes = Excel::raw(new InventoryImportTemplateExport((int) $user->business_id), ExcelWriter::XLSX);
        $path = $this->temporaryPath('dynamic-template.xlsx');
        File::put($path, $bytes);
        $headings = IOFactory::load($path)->getActiveSheet()->toArray()[0];

        $this->assertContains('Purchase Price', $headings);
        $this->assertContains('MRP', $headings);
        $this->assertContains('Dealer Price', $headings);
        $this->assertContains('Reseller Price', $headings);
        foreach (['15% Rate', '20% Rate', '25% Rate', '30% Rate', '40% Rate', '50% Rate', '55% Rate'] as $price) {
            $this->assertContains($price, $headings);
        }

        $unconfiguredBytes = Excel::raw(new InventoryImportTemplateExport(PHP_INT_MAX), ExcelWriter::XLSX);
        $unconfiguredPath = $this->temporaryPath('unconfigured-dynamic-template.xlsx');
        File::put($unconfiguredPath, $unconfiguredBytes);
        $unconfiguredHeadings = IOFactory::load($unconfiguredPath)->getActiveSheet()->toArray()[0];

        foreach (array_values(ProductCategory::PRICE_FIELDS) as $price) {
            $this->assertContains($price, $unconfiguredHeadings);
        }
    }

    public function test_real_xlsx_import_maps_prices_category_type_stock_duplicates_and_errors(): void
    {
        [$user, $branch] = $this->importContext();
        $token = strtoupper(Str::random(8));
        $model = 'IMP-'.$token;
        $categoryName = 'Import Category '.$token;
        $headers = $this->headers();
        $valid = $this->row($headers, [
            'Item Name' => 'Imported Item '.$token,
            'Model No' => $model,
            'Category' => $categoryName,
            'Invoice Group' => 'professional',
        ]);
        $duplicate = $valid;
        $missingModel = $this->row($headers, ['Item Name' => 'Missing model', 'Model No' => '', 'Category' => $categoryName]);
        $invalidPrice = $this->row($headers, ['Item Name' => 'Bad price', 'Model No' => 'BAD-'.$token, 'Category' => $categoryName, 'Dealer Price' => 'not-a-number']);
        $path = $this->workbook([$headers, $valid, $duplicate, $missingModel, $invalidPrice]);

        $import = new ProductsImport((int) $user->business_id, (int) $user->id, (int) $branch->id);
        Excel::import($import, $path);
        $summary = $import->summary();

        $this->assertSame(['imported' => 1, 'skipped' => 1, 'failed' => 2], $summary['counts']);
        $this->assertStringContainsString('Duplicate Model Number', $summary['skipped'][0]['reason']);
        $this->assertStringContainsString('Model Number is required', $summary['failed'][0]['reason']);
        $this->assertStringContainsString('Dealer Price must be numeric', $summary['failed'][1]['reason']);

        $product = Product::query()
            ->where('business_id', $user->business_id)
            ->where('branch_id', $branch->id)
            ->where('model_no', $model)
            ->firstOrFail();

        $this->assertSame($categoryName, $product->category?->name);
        $this->assertSame('professional', $product->invoice_group);
        $this->assertSame(12, (int) $product->current_stock);
        $this->assertEquals(1000, $product->purchase_price);
        $this->assertEquals(1800, $product->mrp);
        $this->assertEquals(1500, $product->dealer_price);
        $this->assertEquals(1450, $product->reseller_price);
        $this->assertEquals(1550, $product->price_15);
        $this->assertEquals(1500, $product->price_20);
        $this->assertEquals(1450, $product->price_25);
        $this->assertEquals(1400, $product->price_30);
        $this->assertEquals(1350, $product->price_40);
        $this->assertEquals(1300, $product->price_50);
        $this->assertEquals(1250, $product->price_55);
        $this->assertSame(12, (int) ProductBranchStock::where('product_id', $product->id)->where('branch_id', $branch->id)->value('closing_qty'));

        $existingImport = new ProductsImport((int) $user->business_id, (int) $user->id, (int) $branch->id);
        Excel::import($existingImport, $this->workbook([$headers, $valid]));
        $this->assertSame(1, $existingImport->summary()['counts']['skipped']);
        $this->assertStringContainsString('already exists', $existingImport->summary()['skipped'][0]['reason']);

        $domesticModel = 'DOM-'.$token;
        $domesticRow = $this->row($headers, ['Item Name' => 'Domestic override', 'Model No' => $domesticModel, 'Category' => $categoryName, 'Invoice Group' => 'professional']);
        $forcedDomestic = new ProductsImport((int) $user->business_id, (int) $user->id, (int) $branch->id, 'domestic');
        Excel::import($forcedDomestic, $this->workbook([$headers, $domesticRow]));
        $this->assertSame('domestic', Product::where('model_no', $domesticModel)->where('branch_id', $branch->id)->value('invoice_group'));
    }

    public function test_authenticated_xlsx_upload_imports_the_file_and_returns_a_summary(): void
    {
        [$user, $branch] = $this->importContext();
        $user->forceFill(['status' => true, 'email_verified_at' => now()])->save();
        if (! $user->hasRole('Admin')) {
            $user->assignRole('Admin');
        }

        $token = strtoupper(Str::random(8));
        $model = 'UPLOAD-'.$token;
        $headers = $this->headers();
        $path = $this->workbook([
            $headers,
            $this->row($headers, [
                'Item Name' => 'Uploaded Item '.$token,
                'Model No' => $model,
                'Category' => 'Upload Category '.$token,
                'Invoice Group' => 'professional',
            ]),
        ]);

        $response = $this
            ->withSession(['business_id' => $user->business_id])
            ->actingAs($user)
            ->post(route('admin.inventory.import.store'), [
                'branch_id' => $branch->id,
                'invoice_group' => 'professional',
                'file' => new UploadedFile(
                    $path,
                    'inventory-upload.xlsx',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    null,
                    true,
                ),
            ]);

        $response->assertRedirectToRoute('admin.inventory.import.create', ['invoice_group' => 'professional']);
        $response->assertSessionHas('success', fn (string $message) => str_contains($message, '1 imported'));
        $response->assertSessionHas('import_summary', fn (array $summary) => $summary['counts'] === [
            'imported' => 1,
            'skipped' => 0,
            'failed' => 0,
        ]);
        $this->assertDatabaseHas('products', [
            'business_id' => $user->business_id,
            'branch_id' => $branch->id,
            'model_no' => $model,
            'invoice_group' => 'professional',
        ]);
    }

    public function test_template_download_is_dynamic_and_not_browser_cached(): void
    {
        [$user] = $this->importContext();
        $user->forceFill(['status' => true, 'email_verified_at' => now()])->save();
        if (! $user->hasRole('Admin')) {
            $user->assignRole('Admin');
        }

        ProductCategory::create([
            'business_id' => $user->business_id,
            'name' => 'Download Template '.Str::uuid(),
            'status' => true,
            ...collect(array_keys(ProductCategory::PRICE_FIELDS))
                ->mapWithKeys(fn (string $field) => ['enable_'.$field => true])
                ->all(),
        ]);

        $response = $this
            ->withSession(['business_id' => $user->business_id])
            ->actingAs($user)
            ->get(route('admin.inventory.import.template'));

        $response->assertOk();
        $response->assertDownload('inventory_import_template.xlsx');
        $cacheControl = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringNotContainsString('public', $cacheControl);

        $path = $response->baseResponse->getFile()->getPathname();
        $headings = IOFactory::load($path)->getActiveSheet()->toArray()[0];

        foreach (['MRP', 'Dealer Price', 'Reseller Price', '15% Rate', '20% Rate', '25% Rate', '30% Rate', '40% Rate', '50% Rate', '55% Rate'] as $price) {
            $this->assertContains($price, $headings);
        }
    }

    private function importContext(): array
    {
        $branch = Branch::query()->where('status', true)->first();
        $user = $branch
            ? User::query()->where('business_id', $branch->business_id)->first()
            : null;

        if (! $user || ! $branch) {
            $this->markTestSkipped('The import integration test requires one business user and active branch.');
        }

        return [$user, $branch];
    }

    private function headers(): array
    {
        return [
            'Item Name', 'Model No', 'Category', 'HSN', 'GST %', 'Stock', 'Unit', 'Manufacturer',
            'Purchase Price', 'MRP', 'Listing Price', 'Dealer Price', 'Reseller Price',
            '15% Rate', '20% Rate', '25% Rate', '30% Rate', '40% Rate', '50% Rate', '55% Rate',
            'Preferred Vendor', 'Description', 'Invoice Group', 'Serialized Item', 'Reorder Level',
            'Track Inventory', 'Status',
        ];
    }

    private function row(array $headers, array $overrides): array
    {
        $values = [
            'Item Name' => 'Imported Test Item', 'Model No' => 'MODEL-TEST', 'Category' => 'Import Test',
            'HSN' => '8419', 'GST %' => 18, 'Stock' => 12, 'Unit' => 'Piece', 'Manufacturer' => 'Import Test Manufacturer',
            'Purchase Price' => 1000, 'MRP' => 1800, 'Listing Price' => 1700, 'Dealer Price' => 1500,
            'Reseller Price' => 1450, '15% Rate' => 1550, '20% Rate' => 1500, '25% Rate' => 1450,
            '30% Rate' => 1400, '40% Rate' => 1350, '50% Rate' => 1300, '55% Rate' => 1250,
            'Preferred Vendor' => '', 'Description' => 'Integration test row', 'Invoice Group' => 'professional',
            'Serialized Item' => 'No', 'Reorder Level' => 2, 'Track Inventory' => 'Yes', 'Status' => 'Active',
            ...$overrides,
        ];

        return array_map(fn (string $heading) => $values[$heading] ?? '', $headers);
    }

    private function workbook(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows);
        $path = $this->temporaryPath(Str::uuid().'.xlsx');
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    private function temporaryPath(string $name): string
    {
        $directory = storage_path('app/private/testing');
        File::ensureDirectoryExists($directory);
        $path = $directory.'/'.$name;
        $this->temporaryFiles[] = $path;

        return $path;
    }
}
