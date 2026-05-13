<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\InventoryImportRequest;
use App\Imports\ProductsImport;
use App\Models\Branch;
use Illuminate\Support\Facades\File;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class InventoryImportController extends Controller
{
    protected function rolePrefix(): string
    {
        $user = auth()->user();

        if ($user->hasRole('Store Manager')) return 'store-manager';
        if ($user->hasRole('Billing')) return 'billing';
        if ($user->hasRole('Sales')) return 'sales';

        return 'admin';
    }

    protected function activeBranchId(): ?int
    {
        if (request()->route('branch')) {
            $branch = request()->route('branch');
            return is_object($branch) ? (int) $branch->id : (int) $branch;
        }

        if (session()->has('active_branch_id')) {
            return (int) session('active_branch_id');
        }

        $user = auth()->user();

        if (!empty($user->default_branch_id)) {
            return (int) $user->default_branch_id;
        }

        return Branch::where('business_id', $user->business_id)
            ->where('status', true)
            ->orderBy('id')
            ->value('id');
    }

    protected function routeParams(array $extra = []): array
    {
        if ($this->rolePrefix() === 'admin') {
            return $extra;
        }

        return array_merge(['branch' => $this->activeBranchId()], $extra);
    }

    public function create(): View
    {
        $branches = Branch::where('business_id', auth()->user()->business_id)
            ->where('status', true)
            ->orderBy('name')
            ->get();

        return view('admin.inventory.import', compact('branches'));
    }

    public function store(InventoryImportRequest $request): RedirectResponse
    {
        try {
            $rolePrefix = $this->rolePrefix();

            $branchId = $rolePrefix === 'admin'
                ? (int) ($request->branch_id ?: $this->activeBranchId())
                : (int) $this->activeBranchId();

            Excel::import(
                new ProductsImport(
                    auth()->user()->business_id,
                    auth()->id(),
                    $branchId
                ),
                $request->file('file')
            );

            return redirect()
                ->route($rolePrefix . '.inventory.items.index', $this->routeParams())
                ->with('success', 'Inventory imported successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function template(): BinaryFileResponse
    {
        $dir = storage_path('app/public/templates');

        if (!File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $path = $dir . DIRECTORY_SEPARATOR . 'inventory_import_template.csv';

        $header = [
            'S.NO',
            'Item & Description',
            'MODEL NUMBER',
            'HSN/SAC',
            'GST %',
            'PURCHASE PRICE',
            'MRP / SELLING PRICE',
            'DEALER PRICE',
            'QTY',
            'UNIT TYPE',
            'MANUFACTURER',
            'CATEGORY',
            'PREFERRED_VENDOR',
            'DESCRIPTION',
            'ITEM_CODE',
            'SKU',
            'BARCODE',
            'REORDER_LEVEL',
            'TRACK_INVENTORY',
            'STATUS',
        ];

        $sample = [
            '1',
            'ELECTRIC BOILING PAN 120L',
            'EBP-120',
            '84198120',
            '18',
            '50000',
            '75000',
            '68000',
            '10',
            'Piece',
            'ABC Manufacturing',
            'Kitchen Items',
            'Vendor A',
            'Heavy duty boiling pan',
            'ITEM-001',
            'SKU-001',
            'BAR001',
            '2',
            'Yes',
            'Active',
        ];

        $content = implode(',', $header) . PHP_EOL . implode(',', $sample) . PHP_EOL;
        file_put_contents($path, $content);

        return response()->download($path, 'inventory_import_template.csv');
    }
}
