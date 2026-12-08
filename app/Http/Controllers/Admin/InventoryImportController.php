<?php

namespace App\Http\Controllers\Admin;

use App\Exports\InventoryImportTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\InventoryImportRequest;
use App\Imports\ProductsImport;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InventoryImportController extends Controller
{
    protected function rolePrefix(): string
    {
        $user = auth()->user();

        if ($user->hasRole('Store Manager')) {
            return 'store-manager';
        }
        if ($user->hasRole('Billing')) {
            return 'billing';
        }
        if ($user->hasRole('Sales')) {
            return 'sales';
        }

        return 'admin';
    }

    protected function activeBranchId(): ?int
    {
        if (request()->route('branch')) {
            $branch = request()->route('branch');

            return is_object($branch) ? (int) $branch->id : (int) $branch;
        }

        $user = auth()->user();

        if ($user) {
            return $user->preferredBranchId(session()->has('active_branch_id') ? (int) session('active_branch_id') : null);
        }

        return Branch::where('business_id', auth()->user()?->business_id)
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

        $invoiceGroup = in_array(request()->query('invoice_group'), ['domestic', 'professional'], true)
            ? request()->query('invoice_group')
            : null;

        return view('admin.inventory.import', compact('branches', 'invoiceGroup'));
    }

    public function store(InventoryImportRequest $request): RedirectResponse
    {
        try {
            $rolePrefix = $this->rolePrefix();

            $branchId = $rolePrefix === 'admin'
                ? (int) ($request->branch_id ?: $this->activeBranchId())
                : (int) $this->activeBranchId();

            abort_unless(
                Branch::query()
                    ->where('business_id', auth()->user()->business_id)
                    ->whereKey($branchId)
                    ->where('status', true)
                    ->exists(),
                422,
                'Select an active branch for this business.'
            );

            $import = new ProductsImport(
                auth()->user()->business_id,
                auth()->id(),
                $branchId,
                $request->input('invoice_group'),
            );

            Excel::import($import, $request->file('file'));
            $summary = $import->summary();

            return redirect()
                ->route($rolePrefix.'.inventory.import.create', $this->routeParams(array_filter([
                    'invoice_group' => $request->input('invoice_group'),
                ])))
                ->with('import_summary', $summary)
                ->with(
                    'success',
                    "Import completed: {$summary['counts']['imported']} imported, {$summary['counts']['skipped']} skipped, {$summary['counts']['failed']} failed."
                );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Import failed: '.$e->getMessage());
        }
    }

    public function template(): BinaryFileResponse
    {
        $response = Excel::download(
            new InventoryImportTemplateExport((int) auth()->user()->business_id),
            'inventory_import_template.xlsx',
            ExcelWriter::XLSX,
            [
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]
        );

        $response->setPrivate();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('no-store');
        $response->headers->addCacheControlDirective('no-cache');
        $response->headers->addCacheControlDirective('must-revalidate');

        return $response;
    }
}
