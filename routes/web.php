<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Mail;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BusinessController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\BusinessProfileController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\InventoryItemController;
use App\Http\Controllers\Admin\InventoryImportController;
use App\Http\Controllers\Admin\InventoryTrackerController;
use App\Http\Controllers\Admin\ProductLookupController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\QuotationController;
use App\Http\Controllers\Admin\ProformaInvoiceController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\InvoicePaymentController;
use App\Http\Controllers\Admin\SalesReportController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\Admin\VoucherReportController;
use App\Http\Controllers\Admin\StockTransferController;
use App\Http\Controllers\Admin\StockMovementController;
use App\Http\Controllers\Admin\PurchaseNeededController;
use App\Http\Controllers\Admin\PurchaseOrderController;
use App\Http\Controllers\Admin\DealerController;
use App\Http\Controllers\Admin\ProductCategoryController;

Route::get('/home', function () {
    return redirect()->route('home');
});

Route::get('/shared/invoices/{invoice}/pdf', [InvoiceController::class, 'sharedPdf'])
    ->middleware('signed')
    ->name('shared.invoices.pdf');

/*
|--------------------------------------------------------------------------
| Home Redirect
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();

        if ($user->hasRole('Super Admin')) {
            return redirect()->route('super-admin.dashboard');
        }

        if ($user->hasRole('Admin')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole('Directors')) {
            return redirect()->route('directors.dashboard');
        }

        if ($user->hasRole('Accounts')) {
            return redirect()->route('accounts.dashboard');
        }

        if ($user->hasRole('Auditor')) {
            return redirect()->route('auditor.dashboard');
        }

        if ($user->hasRole('Store Manager')) {
            return redirect()->route('store-manager.dashboard');
        }

        if ($user->hasRole('Billing')) {
            return redirect()->route('billing.dashboard');
        }

        if ($user->hasRole('Sales')) {
            return redirect()->route('sales.dashboard');
        }

        if ($user->hasRole('CRM')) {
            return redirect()->route('crm.dashboard');
        }

        if ($user->hasRole('Delivery')) {
            return redirect()->route('delivery.dashboard');
        }
    }

    return redirect()->route('login');
})->name('home');

/*
|--------------------------------------------------------------------------
| Profile
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password.update');
});

/*
|--------------------------------------------------------------------------
| Super Admin
|--------------------------------------------------------------------------
*/
Route::prefix('super-admin')
    ->middleware(['auth', 'verified', 'active.user', 'role:Super Admin'])
    ->name('super-admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'superAdmin'])->name('dashboard');

        Route::get('/businesses', [BusinessController::class, 'index'])->name('businesses.index');
        Route::get('/businesses/create', [BusinessController::class, 'create'])->name('businesses.create');
        Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
        Route::get('/businesses/{business}', [BusinessController::class, 'show'])->name('businesses.show');
        Route::get('/businesses/{business}/edit', [BusinessController::class, 'edit'])->name('businesses.edit');
        Route::put('/businesses/{business}', [BusinessController::class, 'update'])->name('businesses.update');
        Route::delete('/businesses/{business}', [BusinessController::class, 'destroy'])->name('businesses.destroy');
    });

/*
|--------------------------------------------------------------------------
| Admin - All Features
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Admin'])
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        Route::resource('branches', BranchController::class);
        Route::resource('users', UserController::class)->except(['show']);
       Route::get('/business/profile', [BusinessProfileController::class, 'edit'])->name('business.profile');
        Route::post('/business/profile', [BusinessProfileController::class, 'update'])->name('business.profile.update');

        Route::resource('customers', CustomerController::class);
        Route::resource('dealers', DealerController::class);
        Route::get('/vouchers/{voucher}/pdf', [VoucherController::class, 'pdf'])->name('vouchers.pdf');
        Route::post('/vouchers/opening-balances', [VoucherController::class, 'updateOpeningBalances'])->name('vouchers.opening-balances');
        Route::resource('vouchers', VoucherController::class);
        Route::get('/invoice-payments/dealer-invoices', [InvoicePaymentController::class, 'dealerInvoicesJson'])->name('invoice-payments.dealer-invoices');
        Route::resource('invoice-payments', InvoicePaymentController::class)->parameters(['invoice-payments' => 'invoice_payment']);

        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export/csv', [SalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/pdf', [VoucherReportController::class, 'exportPdf'])->name('reports.vouchers.pdf');

        Route::prefix('inventory')->name('inventory.')->group(function () {
            Route::resource('categories', ProductCategoryController::class)->except(['show']);
            Route::get('/items', [InventoryItemController::class, 'index'])->name('items.index');
            Route::get('/items/create', [InventoryItemController::class, 'create'])->name('items.create');
            Route::post('/items', [InventoryItemController::class, 'store'])->name('items.store');
            Route::get('/items/export-excel', [InventoryItemController::class, 'exportExcel'])->name('items.export-excel');
            Route::get('/items/{item}', [InventoryItemController::class, 'show'])->name('items.show');
            Route::get('/items/{item}/edit', [InventoryItemController::class, 'edit'])->name('items.edit');
            Route::put('/items/{item}', [InventoryItemController::class, 'update'])->name('items.update');
            Route::delete('/items/{item}', [InventoryItemController::class, 'destroy'])->name('items.destroy');
            Route::patch('/items/{item}/toggle-status', [InventoryItemController::class, 'toggleStatus'])->name('items.toggle-status');

            Route::get('/import', [InventoryImportController::class, 'create'])->name('import.create');
            Route::post('/import', [InventoryImportController::class, 'store'])->name('import.store');
            Route::get('/import/template', [InventoryImportController::class, 'template'])->name('import.template');

            Route::get('/tracker', [InventoryTrackerController::class, 'index'])->name('tracker');

            Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers.index');
            Route::get('/transfers/create', [StockTransferController::class, 'create'])->name('transfers.create');
            Route::get('/transfers/source-products', [StockTransferController::class, 'branchProductsJson'])->name('transfers.source-products');
            Route::post('/transfers', [StockTransferController::class, 'store'])->name('transfers.store');
            Route::get('/transfers/{transfer}', [StockTransferController::class, 'show'])->name('transfers.show');

            Route::get('/movements', [StockMovementController::class, 'index'])->name('movements.index');

            Route::get('/purchase-needed', [PurchaseNeededController::class, 'index'])->name('purchase-needed.index');
            Route::post('/purchase-needed/generate-po', [PurchaseNeededController::class, 'generatePo'])->name('purchase-needed.generate-po');

            Route::resource('purchase-orders', PurchaseOrderController::class);
            Route::post('/purchase-orders/{purchaseOrder}/receive', [PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');
        });

        Route::get('/product-lookup/search', [ProductLookupController::class, 'search'])->name('product.lookup.search');
        Route::get('/products/check-duplicate-model', [ProductController::class, 'checkDuplicateModel'])->name('products.check-duplicate-model');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {

            });

            Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])->name('quotations.print');
            Route::get('/quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])->name('quotations.pdf');
            Route::post('/quotations/{quotation}/email', [QuotationController::class, 'email'])->name('quotations.email');
            Route::resource('quotations', QuotationController::class);

            Route::get('/proforma-invoices/{proformaInvoice}/print', [ProformaInvoiceController::class, 'print'])->name('proforma.print');
            Route::get('/proforma-invoices/{proformaInvoice}/pdf', [ProformaInvoiceController::class, 'pdf'])->name('proforma.pdf');
            Route::post('/proforma-invoices/{proformaInvoice}/email', [ProformaInvoiceController::class, 'email'])->name('proforma.email');
            Route::get('/proforma-invoices/{proformaInvoice}/move-to-invoice', [ProformaInvoiceController::class, 'moveToInvoice'])->name('proforma.move-to-invoice');
            Route::post('/proforma-invoices/{proformaInvoice}/move-to-invoice', [ProformaInvoiceController::class, 'storeMovedInvoice'])->name('proforma.store-moved-invoice');
            Route::resource('proforma-invoices', ProformaInvoiceController::class)
                ->parameters(['proforma-invoices' => 'proformaInvoice'])
                ->names('proforma');


            Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
            Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
            Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');

            Route::get('/invoices/branch-products', [InvoiceController::class, 'branchProductsJson'])
            ->name('invoices.branch-products');

            Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
            Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
            Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
            Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
            Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
            Route::post('/invoices/{invoice}/email', [InvoiceController::class, 'email'])->name('invoices.email');
            Route::post('/invoices/{invoice}/whatsapp', [InvoiceController::class, 'sendWhatsapp'])->name('invoices.whatsapp');
          });
/*
|--------------------------------------------------------------------------
| Directors - All Reports + Branch Details + Export
|--------------------------------------------------------------------------
*/
Route::prefix('directors')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Directors'])
    ->name('directors.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::get('/branches/{branch}', [BranchController::class, 'show'])->name('branches.show');

        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export/csv', [SalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/pdf', [VoucherReportController::class, 'exportPdf'])->name('reports.vouchers.pdf');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {
                Route::prefix('inventory')->name('inventory.')->group(function () {
                    Route::get('/categories', [ProductCategoryController::class, 'index'])->name('categories.index');
                    Route::get('/items', [InventoryItemController::class, 'index'])->name('items.index');
                    Route::get('/items/export-excel', [InventoryItemController::class, 'exportExcel'])->name('items.export-excel');
                    Route::get('/tracker', [InventoryTrackerController::class, 'index'])->name('tracker');
                    Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers.index');
                    Route::get('/transfers/{transfer}', [StockTransferController::class, 'show'])->name('transfers.show');
                    Route::get('/movements', [StockMovementController::class, 'index'])->name('movements.index');
                });

                Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
                Route::get('/proforma-invoices', [ProformaInvoiceController::class, 'index'])->name('proforma.index');
                Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
                Route::get('/dealers', [DealerController::class, 'index'])->name('dealers.index');
                Route::get('/dealers/{dealer}', [DealerController::class, 'show'])->name('dealers.show');
                Route::get('/invoice-payments', [InvoicePaymentController::class, 'index'])->name('invoice-payments.index');
                Route::get('/invoice-payments/{invoice_payment}', [InvoicePaymentController::class, 'show'])->name('invoice-payments.show');
            });
    });

/*
|--------------------------------------------------------------------------
| Accounts - Financial Reports + Stock Reports
|--------------------------------------------------------------------------
*/
Route::prefix('accounts')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Accounts'])
    ->name('accounts.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export/csv', [SalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/pdf', [VoucherReportController::class, 'exportPdf'])->name('reports.vouchers.pdf');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {
                Route::prefix('inventory')->name('inventory.')->group(function () {
                    Route::get('/categories', [ProductCategoryController::class, 'index'])->name('categories.index');
                    Route::get('/items', [InventoryItemController::class, 'index'])->name('items.index');
                    Route::get('/items/export-excel', [InventoryItemController::class, 'exportExcel'])->name('items.export-excel');
                    Route::get('/tracker', [InventoryTrackerController::class, 'index'])->name('tracker');
                    Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers.index');
                    Route::get('/transfers/{transfer}', [StockTransferController::class, 'show'])->name('transfers.show');
                    Route::get('/movements', [StockMovementController::class, 'index'])->name('movements.index');
                });

                Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
                Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
                Route::get('/dealers', [DealerController::class, 'index'])->name('dealers.index');
                Route::get('/dealers/{dealer}', [DealerController::class, 'show'])->name('dealers.show');
                Route::get('/invoice-payments', [InvoicePaymentController::class, 'index'])->name('invoice-payments.index');
                Route::get('/invoice-payments/{invoice_payment}', [InvoicePaymentController::class, 'show'])->name('invoice-payments.show');

                Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
                Route::get('/vouchers/{voucher}/pdf', [VoucherController::class, 'pdf'])->name('vouchers.pdf');
                Route::get('/vouchers/{voucher}', [VoucherController::class, 'show'])->name('vouchers.show');
            });
    });

/*
|--------------------------------------------------------------------------
| Store Manager - Branch Wise Full Operation
|--------------------------------------------------------------------------
*/
Route::prefix('store-manager')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Store Manager'])
    ->name('store-manager.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export/csv', [SalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/pdf', [VoucherReportController::class, 'exportPdf'])->name('reports.vouchers.pdf');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {
                Route::resource('customers', CustomerController::class)->only(['index', 'show']);

                Route::prefix('inventory')->name('inventory.')->group(function () {
                    Route::resource('categories', ProductCategoryController::class)->except(['show']);
                    Route::get('/items', [InventoryItemController::class, 'index'])->name('items.index');
                    Route::get('/items/create', [InventoryItemController::class, 'create'])->name('items.create');
                    Route::post('/items', [InventoryItemController::class, 'store'])->name('items.store');
                    Route::get('/items/export-excel', [InventoryItemController::class, 'exportExcel'])->name('items.export-excel');
                    Route::get('/items/{item}', [InventoryItemController::class, 'show'])->name('items.show');
                    Route::get('/items/{item}/edit', [InventoryItemController::class, 'edit'])->name('items.edit');
                    Route::put('/items/{item}', [InventoryItemController::class, 'update'])->name('items.update');
                    Route::delete('/items/{item}', [InventoryItemController::class, 'destroy'])->name('items.destroy');
                    Route::patch('/items/{item}/toggle-status', [InventoryItemController::class, 'toggleStatus'])->name('items.toggle-status');

                    Route::get('/import', [InventoryImportController::class, 'create'])->name('import.create');
                    Route::post('/import', [InventoryImportController::class, 'store'])->name('import.store');
                    Route::get('/import/template', [InventoryImportController::class, 'template'])->name('import.template');

                    Route::get('/tracker', [InventoryTrackerController::class, 'index'])->name('tracker');

                    Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers.index');
                    Route::get('/transfers/create', [StockTransferController::class, 'create'])->name('transfers.create');
                    Route::get('/transfers/source-products', [StockTransferController::class, 'branchProductsJson'])->name('transfers.source-products');
                    Route::post('/transfers', [StockTransferController::class, 'store'])->name('transfers.store');
                    Route::get('/transfers/{transfer}', [StockTransferController::class, 'show'])->name('transfers.show');

                    Route::get('/movements', [StockMovementController::class, 'index'])->name('movements.index');
                });

                Route::get('/product-lookup/search', [ProductLookupController::class, 'search'])->name('product.lookup.search');
                Route::get('/products/check-duplicate-model', [ProductController::class, 'checkDuplicateModel'])->name('products.check-duplicate-model');

                Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])->name('quotations.print');
                Route::get('/quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])->name('quotations.pdf');
                Route::post('/quotations/{quotation}/email', [QuotationController::class, 'email'])->name('quotations.email');
                Route::resource('quotations', QuotationController::class)->except(['destroy']);

                Route::get('/proforma-invoices/{proformaInvoice}/print', [ProformaInvoiceController::class, 'print'])->name('proforma.print');
                Route::get('/proforma-invoices/{proformaInvoice}/pdf', [ProformaInvoiceController::class, 'pdf'])->name('proforma.pdf');
                Route::post('/proforma-invoices/{proformaInvoice}/email', [ProformaInvoiceController::class, 'email'])
    ->name('proforma.email');
                Route::get('/proforma-invoices/{proformaInvoice}/move-to-invoice', [ProformaInvoiceController::class, 'moveToInvoice'])->name('proforma.move-to-invoice');
                Route::post('/proforma-invoices/{proformaInvoice}/move-to-invoice', [ProformaInvoiceController::class, 'moveToInvoice'])
    ->name('proforma.move-to-invoice');
                Route::resource('proforma-invoices', ProformaInvoiceController::class)
                    ->parameters(['proforma-invoices' => 'proformaInvoice'])
                    ->except(['destroy'])
                    ->names('proforma');

                Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
                Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
                Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
                Route::get('/invoices/branch-products', [InvoiceController::class, 'branchProductsJson'])->name('invoices.branch-products');
                Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
                Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
                Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
                Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
                Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
                Route::post('/invoices/{invoice}/email', [InvoiceController::class, 'email'])->name('invoices.email');
                Route::post('/invoices/{invoice}/whatsapp', [InvoiceController::class, 'sendWhatsapp'])->name('invoices.whatsapp');

                Route::get('/vouchers/{voucher}/pdf', [VoucherController::class, 'pdf'])->name('vouchers.pdf');
                Route::post('/vouchers/opening-balances', [VoucherController::class, 'updateOpeningBalances'])->name('vouchers.opening-balances');
                Route::resource('vouchers', VoucherController::class);
                Route::get('/invoice-payments/dealer-invoices', [InvoicePaymentController::class, 'dealerInvoicesJson'])->name('invoice-payments.dealer-invoices');
                Route::resource('invoice-payments', InvoicePaymentController::class)->parameters(['invoice-payments' => 'invoice_payment']);
                Route::resource('dealers', DealerController::class);
            });
    });

/*
|--------------------------------------------------------------------------
| Billing - Invoice / Proforma / Quotation / Print / Expense
|--------------------------------------------------------------------------
*/
Route::prefix('billing')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Billing'])
    ->name('billing.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export/csv', [SalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/pdf', [VoucherReportController::class, 'exportPdf'])->name('reports.vouchers.pdf');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {
                Route::resource('customers', CustomerController::class)->only(['index', 'show']);
                Route::get('/product-lookup/search', [ProductLookupController::class, 'search'])->name('product.lookup.search');

                Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])->name('quotations.print');
                Route::get('/quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])->name('quotations.pdf');
                Route::post('/quotations/{quotation}/email', [QuotationController::class, 'email'])->name('quotations.email');
                Route::resource('quotations', QuotationController::class)->except(['destroy']);

                Route::get('/proforma-invoices/{proformaInvoice}/print', [ProformaInvoiceController::class, 'print'])->name('proforma.print');
                Route::get('/proforma-invoices/{proformaInvoice}/pdf', [ProformaInvoiceController::class, 'pdf'])->name('proforma.pdf');
                Route::post('/proforma-invoices/{proformaInvoice}/email', [ProformaInvoiceController::class, 'email'])->name('proforma.email');
                Route::get('/proforma-invoices/{proformaInvoice}/move-to-invoice', [ProformaInvoiceController::class, 'moveToInvoice'])->name('proforma.move-to-invoice');
                Route::post('/proforma-invoices/{proformaInvoice}/move-to-invoice', [ProformaInvoiceController::class, 'storeMovedInvoice'])->name('proforma.store-moved-invoice');
                Route::resource('proforma-invoices', ProformaInvoiceController::class)
                    ->parameters(['proforma-invoices' => 'proformaInvoice'])
                    ->except(['destroy'])
                    ->names('proforma');

                Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
                Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
                Route::post('/invoices/{invoice}/email', [InvoiceController::class, 'email'])->name('invoices.email');
                Route::post('/invoices/{invoice}/whatsapp', [InvoiceController::class, 'sendWhatsapp'])->name('invoices.whatsapp');
                Route::resource('invoices', InvoiceController::class)->except(['destroy']);
                Route::resource('dealers', DealerController::class);

                Route::get('/vouchers/{voucher}/pdf', [VoucherController::class, 'pdf'])->name('vouchers.pdf');
                Route::post('/vouchers/opening-balances', [VoucherController::class, 'updateOpeningBalances'])->name('vouchers.opening-balances');
                Route::resource('vouchers', VoucherController::class);
                Route::get('/invoice-payments/dealer-invoices', [InvoicePaymentController::class, 'dealerInvoicesJson'])->name('invoice-payments.dealer-invoices');
                Route::resource('invoice-payments', InvoicePaymentController::class)->parameters(['invoice-payments' => 'invoice_payment']);

                Route::prefix('inventory')->name('inventory.')->group(function () {
                    Route::get('/categories', [ProductCategoryController::class, 'index'])->name('categories.index');
                    Route::get('/items', [InventoryItemController::class, 'index'])->name('items.index');
                    Route::get('/tracker', [InventoryTrackerController::class, 'index'])->name('tracker');
                    Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers.index');
                    Route::get('/transfers/{transfer}', [StockTransferController::class, 'show'])->name('transfers.show');
                    Route::get('/movements', [StockMovementController::class, 'index'])->name('movements.index');
                });
            });
    });

/*
|--------------------------------------------------------------------------
| Auditor - Finance, GST, Voucher & Invoice Audit
|--------------------------------------------------------------------------
*/
Route::prefix('auditor')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Auditor'])
    ->name('auditor.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export/csv', [SalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/pdf', [VoucherReportController::class, 'exportPdf'])->name('reports.vouchers.pdf');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {
                Route::get('/quotations', [QuotationController::class, 'index'])->name('quotations.index');
                Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])->name('quotations.show');
                Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])->name('quotations.print');
                Route::get('/quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])->name('quotations.pdf');

                Route::get('/proforma-invoices', [ProformaInvoiceController::class, 'index'])->name('proforma.index');
                Route::get('/proforma-invoices/{proformaInvoice}', [ProformaInvoiceController::class, 'show'])->name('proforma.show');
                Route::get('/proforma-invoices/{proformaInvoice}/print', [ProformaInvoiceController::class, 'print'])->name('proforma.print');
                Route::get('/proforma-invoices/{proformaInvoice}/pdf', [ProformaInvoiceController::class, 'pdf'])->name('proforma.pdf');

                Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
                Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
                Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
                Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
                Route::post('/invoices/{invoice}/whatsapp', [InvoiceController::class, 'sendWhatsapp'])->name('invoices.whatsapp');

                Route::get('/vouchers/{voucher}/pdf', [VoucherController::class, 'pdf'])->name('vouchers.pdf');
                Route::post('/vouchers/opening-balances', [VoucherController::class, 'updateOpeningBalances'])->name('vouchers.opening-balances');
                Route::resource('vouchers', VoucherController::class);
                Route::get('/invoice-payments/dealer-invoices', [InvoicePaymentController::class, 'dealerInvoicesJson'])->name('invoice-payments.dealer-invoices');
                Route::resource('invoice-payments', InvoicePaymentController::class)->parameters(['invoice-payments' => 'invoice_payment']);
                Route::resource('dealers', DealerController::class);
            });
    });

/*
|--------------------------------------------------------------------------
| Sales - Invoice / Proforma / Quotation
|--------------------------------------------------------------------------
*/
Route::prefix('sales')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Sales'])
    ->name('sales.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export/csv', [SalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {
                Route::resource('customers', CustomerController::class)->only(['index', 'show']);
                Route::get('/product-lookup/search', [ProductLookupController::class, 'search'])->name('product.lookup.search');

                Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])->name('quotations.print');
                Route::get('/quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])->name('quotations.pdf');
                Route::post('/quotations/{quotation}/email', [QuotationController::class, 'email'])->name('quotations.email');
                Route::resource('quotations', QuotationController::class)->except(['destroy']);

                Route::get('/proforma-invoices/{proformaInvoice}/print', [ProformaInvoiceController::class, 'print'])->name('proforma.print');
                Route::get('/proforma-invoices/{proformaInvoice}/pdf', [ProformaInvoiceController::class, 'pdf'])->name('proforma.pdf');
                Route::post('/proforma-invoices/{proformaInvoice}/email', [ProformaInvoiceController::class, 'email'])->name('proforma.email');
                Route::get('/proforma-invoices/{proformaInvoice}/move-to-invoice', [ProformaInvoiceController::class, 'moveToInvoice'])->name('proforma.move-to-invoice');
                Route::post('/proforma-invoices/{proformaInvoice}/move-to-invoice', [ProformaInvoiceController::class, 'storeMovedInvoice'])->name('proforma.store-moved-invoice');
                Route::resource('proforma-invoices', ProformaInvoiceController::class)
                    ->parameters(['proforma-invoices' => 'proformaInvoice'])
                    ->except(['destroy'])
                    ->names('proforma');

                Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
                Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
                Route::post('/invoices/{invoice}/email', [InvoiceController::class, 'email'])->name('invoices.email');
                Route::post('/invoices/{invoice}/whatsapp', [InvoiceController::class, 'sendWhatsapp'])->name('invoices.whatsapp');
                Route::resource('invoices', InvoiceController::class)->except(['destroy']);
                Route::resource('dealers', DealerController::class);
                Route::get('/invoice-payments/dealer-invoices', [InvoicePaymentController::class, 'dealerInvoicesJson'])->name('invoice-payments.dealer-invoices');
                Route::resource('invoice-payments', InvoicePaymentController::class)->parameters(['invoice-payments' => 'invoice_payment']);

                Route::prefix('inventory')->name('inventory.')->group(function () {
                    Route::get('/categories', [ProductCategoryController::class, 'index'])->name('categories.index');
                    Route::get('/items', [InventoryItemController::class, 'index'])->name('items.index');
                    Route::get('/tracker', [InventoryTrackerController::class, 'index'])->name('tracker');
                    Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers.index');
                    Route::get('/transfers/{transfer}', [StockTransferController::class, 'show'])->name('transfers.show');
                    Route::get('/movements', [StockMovementController::class, 'index'])->name('movements.index');
                });
            });
    });

/*
|--------------------------------------------------------------------------
| CRM - Customer / Quotation / Proforma Followup
|--------------------------------------------------------------------------
*/
Route::prefix('crm')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:CRM'])
    ->name('crm.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {
                Route::resource('customers', CustomerController::class)->only(['index', 'show', 'edit', 'update']);
                Route::resource('quotations', QuotationController::class)->only(['index', 'show']);
                Route::resource('proforma-invoices', ProformaInvoiceController::class)
                    ->parameters(['proforma-invoices' => 'proformaInvoice'])
                    ->only(['index', 'show'])
                    ->names('proforma');
            });
    });

/*
|--------------------------------------------------------------------------
| Delivery - Delivery Side Invoice Access
|--------------------------------------------------------------------------
*/
Route::prefix('delivery')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Delivery'])
    ->name('delivery.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {
                Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
                Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
                Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
                Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
            });
    });
