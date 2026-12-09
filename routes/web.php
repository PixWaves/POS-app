<?php

use App\Http\Controllers\Admin\AmcContractController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\BusinessController;
use App\Http\Controllers\Admin\BusinessProfileController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DealerController;
use App\Http\Controllers\Admin\DealerSalesReportController;
use App\Http\Controllers\Admin\DeletedInvoiceController;
use App\Http\Controllers\Admin\DeliveryChallanController;
use App\Http\Controllers\Admin\EwayBillController;
use App\Http\Controllers\Admin\InventoryImportController;
use App\Http\Controllers\Admin\InventoryItemController;
use App\Http\Controllers\Admin\InventoryTrackerController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\InvoicePaymentController;
use App\Http\Controllers\Admin\InvoiceReportController;
use App\Http\Controllers\Admin\MarketingPersonController;
use App\Http\Controllers\Admin\MarketingSalesReportController;
use App\Http\Controllers\Admin\OwnershipFinanceController;
use App\Http\Controllers\Admin\PendingCollectionController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductLookupController;
use App\Http\Controllers\Admin\ProformaInvoiceController;
use App\Http\Controllers\Admin\PurchaseNeededController;
use App\Http\Controllers\Admin\PurchaseOrderController;
use App\Http\Controllers\Admin\QuotationController;
use App\Http\Controllers\Admin\SalesReportController;
use App\Http\Controllers\Admin\StockMovementController;
use App\Http\Controllers\Admin\StockTransferController;
use App\Http\Controllers\Admin\TermConditionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoucherController;
use App\Http\Controllers\Admin\VoucherReportController;
use App\Http\Controllers\DocumentAttachmentController;
use App\Http\Controllers\PriceLabelController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SessionActivityController;
use Illuminate\Support\Facades\Route;

Route::get('/home', function () {
    return redirect()->route('home');
});

Route::get('/session-expired', [SessionActivityController::class, 'expired'])->name('session.expired');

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
    Route::post('/session/keep-alive', [SessionActivityController::class, 'keepAlive'])->name('session.keep-alive');
    Route::post('/session/expire', [SessionActivityController::class, 'expire'])->name('session.expire');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password.update');
    Route::get('/document-attachments/{attachment}/download', [DocumentAttachmentController::class, 'download'])
        ->name('document-attachments.download');
});

Route::prefix('amc-contracts')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Admin|Accounts|Sales|CRM'])
    ->name('amc-contracts.')
    ->group(function () {
        Route::get('/', [AmcContractController::class, 'index'])->name('index');
        Route::get('/report', [AmcContractController::class, 'report'])->name('report');
        Route::get('/create', [AmcContractController::class, 'create'])->name('create');
        Route::post('/', [AmcContractController::class, 'store'])->name('store');
        Route::get('/{amcContract}/edit', [AmcContractController::class, 'edit'])->name('edit');
        Route::put('/{amcContract}', [AmcContractController::class, 'update'])->name('update');
        Route::post('/{amcContract}/renew', [AmcContractController::class, 'renew'])->name('renew');
        Route::delete('/{amcContract}', [AmcContractController::class, 'destroy'])->name('destroy');
    });

/*
|--------------------------------------------------------------------------
| Price labels - created on web and printed from the mobile app
|--------------------------------------------------------------------------
*/
Route::prefix('price-labels')
    ->middleware(['auth', 'verified', 'active.user', 'business.context', 'role:Admin|Billing|Store Manager'])
    ->name('price-labels.')
    ->group(function () {
        Route::get('/', [PriceLabelController::class, 'index'])->name('index');
        Route::get('/products', [PriceLabelController::class, 'productLookup'])->name('products');
        Route::post('/', [PriceLabelController::class, 'store'])->name('store');
        Route::get('/{priceLabel}/image', [PriceLabelController::class, 'image'])->name('image');
        Route::delete('/{priceLabel}', [PriceLabelController::class, 'destroy'])->name('destroy');
    });

/*
|--------------------------------------------------------------------------
| Delivery Challans and E-Way Bills
|--------------------------------------------------------------------------
*/
Route::prefix('delivery-challans')
    ->middleware([
        'auth',
        'verified',
        'active.user',
        'business.context',
        'role:Admin|Directors|Accounts|Auditor|Store Manager|Billing|Sales|Delivery',
    ])
    ->name('delivery-challans.')
    ->group(function () {
        Route::get('/', [DeliveryChallanController::class, 'index'])->name('index');
        Route::get('/create', [DeliveryChallanController::class, 'create'])->name('create');
        Route::get('/invoice-data/{invoice}', [DeliveryChallanController::class, 'invoiceData'])->name('invoice-data');
        Route::post('/', [DeliveryChallanController::class, 'store'])->name('store');
        Route::get('/{deliveryChallan}/print', [DeliveryChallanController::class, 'print'])->name('print');
        Route::get('/{deliveryChallan}/pdf', [DeliveryChallanController::class, 'pdf'])->name('pdf');
        Route::get('/{deliveryChallan}', [DeliveryChallanController::class, 'show'])->name('show');
        Route::get('/{deliveryChallan}/edit', [DeliveryChallanController::class, 'edit'])->name('edit');
        Route::put('/{deliveryChallan}', [DeliveryChallanController::class, 'update'])->name('update');
        Route::delete('/{deliveryChallan}', [DeliveryChallanController::class, 'destroy'])->name('destroy');
    });

Route::prefix('eway-bills')
    ->middleware([
        'auth',
        'verified',
        'active.user',
        'business.context',
        'role:Admin|Directors|Accounts|Auditor|Store Manager|Billing|Sales|Delivery',
    ])
    ->name('eway-bills.')
    ->group(function () {
        Route::get('/', [EwayBillController::class, 'index'])->name('index');
        Route::get('/create', [EwayBillController::class, 'create'])->name('create');
        Route::get('/invoice-data/{invoice}', [EwayBillController::class, 'invoiceData'])->name('invoice-data');
        Route::post('/', [EwayBillController::class, 'store'])->name('store');
        Route::get('/{ewayBill}/print', [EwayBillController::class, 'print'])->name('print');
        Route::get('/{ewayBill}/pdf', [EwayBillController::class, 'pdf'])->name('pdf');
        Route::post('/{ewayBill}/generate', [EwayBillController::class, 'generate'])->name('generate');
        Route::post('/{ewayBill}/record', [EwayBillController::class, 'record'])->name('record');
        Route::get('/{ewayBill}', [EwayBillController::class, 'show'])->name('show');
        Route::get('/{ewayBill}/edit', [EwayBillController::class, 'edit'])->name('edit');
        Route::put('/{ewayBill}', [EwayBillController::class, 'update'])->name('update');
        Route::delete('/{ewayBill}', [EwayBillController::class, 'destroy'])->name('destroy');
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

        Route::get('/ownership-finance', [OwnershipFinanceController::class, 'index'])->name('ownership-finance.index');
        Route::post('/ownership-finance/shareholders', [OwnershipFinanceController::class, 'storeShareholder'])->name('ownership-finance.shareholders.store');
        Route::put('/ownership-finance/shareholders/{shareholder}', [OwnershipFinanceController::class, 'updateShareholder'])->name('ownership-finance.shareholders.update');
        Route::post('/ownership-finance/loans', [OwnershipFinanceController::class, 'storeLoan'])->name('ownership-finance.loans.store');
        Route::put('/ownership-finance/loans/{loan}', [OwnershipFinanceController::class, 'updateLoan'])->name('ownership-finance.loans.update');

        Route::resource('branches', BranchController::class);
        Route::resource('users', UserController::class)->except(['show']);
        Route::resource('term-conditions', TermConditionController::class)->except(['show']);
        Route::get('/business/profile', [BusinessProfileController::class, 'edit'])->name('business.profile');
        Route::post('/business/profile', [BusinessProfileController::class, 'update'])->name('business.profile.update');
        Route::post('/business/profile/eway-test', [BusinessProfileController::class, 'testEwayConnection'])
            ->name('business.profile.eway-test');

        Route::get('/customers/export/{format}', [CustomerController::class, 'export'])
            ->whereIn('format', ['xlsx', 'csv'])
            ->name('customers.export');
        Route::resource('customers', CustomerController::class);
        Route::patch('/customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');
        Route::patch('/marketing-people/{marketingPerson}/toggle-status', [MarketingPersonController::class, 'toggleStatus'])->name('marketing-people.toggle-status');
        Route::resource('marketing-people', MarketingPersonController::class);
        Route::resource('dealers', DealerController::class);
        Route::patch('/dealers/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('dealers.toggle-status');
        Route::resource('vendors', DealerController::class)->parameters(['vendors' => 'dealer']);
        Route::patch('/vendors/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('vendors.toggle-status');
        Route::resource('resellers', DealerController::class)->parameters(['resellers' => 'dealer']);
        Route::patch('/resellers/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('resellers.toggle-status');
        Route::get('/vouchers/{voucher}/print', [VoucherController::class, 'print'])->name('vouchers.print');
        Route::get('/vouchers/{voucher}/pdf', [VoucherController::class, 'pdf'])->name('vouchers.pdf');
        Route::get('/vouchers/{voucher}/attachment', [VoucherController::class, 'attachment'])->name('vouchers.attachment');
        Route::get('/vouchers-next-number', [VoucherController::class, 'nextNumberPreview'])->name('vouchers.next-number');
        Route::post('/vouchers/opening-balances', [VoucherController::class, 'updateOpeningBalances'])->name('vouchers.opening-balances');
        Route::resource('vouchers', VoucherController::class);
        Route::get('/invoice-payments/dealer-invoices', [InvoicePaymentController::class, 'dealerInvoicesJson'])->name('invoice-payments.dealer-invoices');
        Route::resource('invoice-payments', InvoicePaymentController::class)->parameters(['invoice-payments' => 'invoice_payment']);
        Route::get('/pending-collections', [PendingCollectionController::class, 'index'])->name('pending-collections.index');
        Route::post('/pending-collections/{invoice}/feedback', [PendingCollectionController::class, 'storeFeedback'])->name('pending-collections.feedback');

        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export/csv', [SalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/export/excel', [SalesReportController::class, 'exportExcel'])->name('reports.sales.excel');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/marketing-sales', [MarketingSalesReportController::class, 'index'])->name('reports.marketing-sales');
        Route::get('/reports/marketing-sales/export/excel', [MarketingSalesReportController::class, 'exportExcel'])->name('reports.marketing-sales.excel');
        Route::get('/reports/marketing-sales/export/csv', [MarketingSalesReportController::class, 'exportCsv'])->name('reports.marketing-sales.csv');
        Route::get('/reports/marketing-sales/export/pdf', [MarketingSalesReportController::class, 'exportPdf'])->name('reports.marketing-sales.pdf');
        Route::get('/reports/marketing-sales/print', [MarketingSalesReportController::class, 'print'])->name('reports.marketing-sales.print');

        Route::get('/reports/invoices', [InvoiceReportController::class, 'index'])->name('reports.invoices');
        Route::get('/reports/invoices/export/excel', [InvoiceReportController::class, 'exportExcel'])->name('reports.invoices.excel');
        Route::get('/reports/invoices/export/csv', [InvoiceReportController::class, 'exportCsv'])->name('reports.invoices.csv');
        Route::get('/reports/invoices/export/pdf', [InvoiceReportController::class, 'exportPdf'])->name('reports.invoices.pdf');
        Route::get('/reports/invoices/print', [InvoiceReportController::class, 'print'])->name('reports.invoices.print');

        Route::get('/reports/dealer-sales', [DealerSalesReportController::class, 'index'])->name('reports.dealer-sales');
        Route::get('/reports/dealer-sales/export/excel', [DealerSalesReportController::class, 'exportExcel'])->name('reports.dealer-sales.excel');
        Route::get('/reports/dealer-sales/export/csv', [DealerSalesReportController::class, 'exportCsv'])->name('reports.dealer-sales.csv');
        Route::get('/reports/dealer-sales/export/pdf', [DealerSalesReportController::class, 'exportPdf'])->name('reports.dealer-sales.pdf');
        Route::get('/reports/dealer-sales/print', [DealerSalesReportController::class, 'print'])->name('reports.dealer-sales.print');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/excel', [VoucherReportController::class, 'exportExcel'])->name('reports.vouchers.excel');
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

        Route::get('/deleted-invoices', [DeletedInvoiceController::class, 'index'])->name('deleted-invoices.index');
        Route::get('/deleted-invoices/{deletedInvoice}', [DeletedInvoiceController::class, 'show'])->name('deleted-invoices.show');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {});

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
        Route::get('/invoices/customer-lookup', [InvoiceController::class, 'customerLookup'])->name('invoices.customer-lookup');
        Route::get('/invoices/dealer-lookup', [InvoiceController::class, 'dealerLookup'])->name('invoices.dealer-lookup');

        Route::get('/invoices/branch-products', [InvoiceController::class, 'branchProductsJson'])
            ->name('invoices.branch-products');

        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
        Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
        Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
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

        Route::get('/ownership-finance', [OwnershipFinanceController::class, 'index'])->name('ownership-finance.index');
        Route::post('/ownership-finance/shareholders', [OwnershipFinanceController::class, 'storeShareholder'])->name('ownership-finance.shareholders.store');
        Route::put('/ownership-finance/shareholders/{shareholder}', [OwnershipFinanceController::class, 'updateShareholder'])->name('ownership-finance.shareholders.update');
        Route::post('/ownership-finance/loans', [OwnershipFinanceController::class, 'storeLoan'])->name('ownership-finance.loans.store');
        Route::put('/ownership-finance/loans/{loan}', [OwnershipFinanceController::class, 'updateLoan'])->name('ownership-finance.loans.update');

        Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
        Route::get('/branches/{branch}', [BranchController::class, 'show'])->name('branches.show');

        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export/csv', [SalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/export/excel', [SalesReportController::class, 'exportExcel'])->name('reports.sales.excel');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/excel', [VoucherReportController::class, 'exportExcel'])->name('reports.vouchers.excel');
        Route::get('/reports/vouchers/export/pdf', [VoucherReportController::class, 'exportPdf'])->name('reports.vouchers.pdf');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {
                Route::prefix('inventory')->name('inventory.')->group(function () {
                    Route::get('/categories', [ProductCategoryController::class, 'index'])->name('categories.index');
                    Route::get('/items', [InventoryItemController::class, 'index'])->name('items.index');
                    Route::get('/items/export-excel', [InventoryItemController::class, 'exportExcel'])->name('items.export-excel');
                    Route::get('/items/{item}', [InventoryItemController::class, 'show'])->name('items.show');
                    Route::get('/tracker', [InventoryTrackerController::class, 'index'])->name('tracker');
                    Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers.index');
                    Route::get('/transfers/{transfer}', [StockTransferController::class, 'show'])->name('transfers.show');
                    Route::get('/movements', [StockMovementController::class, 'index'])->name('movements.index');
                });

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
                Route::get('/dealers', [DealerController::class, 'index'])->name('dealers.index');
                Route::get('/dealers/{dealer}', [DealerController::class, 'show'])->name('dealers.show');
                Route::get('/vendors', [DealerController::class, 'index'])->name('vendors.index');
                Route::get('/vendors/{dealer}', [DealerController::class, 'show'])->name('vendors.show');
                Route::get('/resellers', [DealerController::class, 'index'])->name('resellers.index');
                Route::get('/resellers/{dealer}', [DealerController::class, 'show'])->name('resellers.show');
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

        Route::get('/ownership-finance', [OwnershipFinanceController::class, 'index'])->name('ownership-finance.index');
        Route::post('/ownership-finance/shareholders', [OwnershipFinanceController::class, 'storeShareholder'])->name('ownership-finance.shareholders.store');
        Route::put('/ownership-finance/shareholders/{shareholder}', [OwnershipFinanceController::class, 'updateShareholder'])->name('ownership-finance.shareholders.update');
        Route::post('/ownership-finance/loans', [OwnershipFinanceController::class, 'storeLoan'])->name('ownership-finance.loans.store');
        Route::put('/ownership-finance/loans/{loan}', [OwnershipFinanceController::class, 'updateLoan'])->name('ownership-finance.loans.update');

        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export/csv', [SalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/export/excel', [SalesReportController::class, 'exportExcel'])->name('reports.sales.excel');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/excel', [VoucherReportController::class, 'exportExcel'])->name('reports.vouchers.excel');
        Route::get('/reports/vouchers/export/pdf', [VoucherReportController::class, 'exportPdf'])->name('reports.vouchers.pdf');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {
                Route::prefix('inventory')->name('inventory.')->group(function () {
                    Route::get('/categories', [ProductCategoryController::class, 'index'])->name('categories.index');
                    Route::get('/items', [InventoryItemController::class, 'index'])->name('items.index');
                    Route::get('/items/export-excel', [InventoryItemController::class, 'exportExcel'])->name('items.export-excel');
                    Route::get('/items/{item}', [InventoryItemController::class, 'show'])->name('items.show');
                    Route::get('/tracker', [InventoryTrackerController::class, 'index'])->name('tracker');
                    Route::get('/transfers', [StockTransferController::class, 'index'])->name('transfers.index');
                    Route::get('/transfers/{transfer}', [StockTransferController::class, 'show'])->name('transfers.show');
                    Route::get('/movements', [StockMovementController::class, 'index'])->name('movements.index');
                });

                Route::get('/proforma-invoices', [ProformaInvoiceController::class, 'index'])->name('proforma.index');
                Route::get('/proforma-invoices/{proformaInvoice}', [ProformaInvoiceController::class, 'show'])->name('proforma.show');
                Route::get('/proforma-invoices/{proformaInvoice}/print', [ProformaInvoiceController::class, 'print'])->name('proforma.print');
                Route::get('/proforma-invoices/{proformaInvoice}/pdf', [ProformaInvoiceController::class, 'pdf'])->name('proforma.pdf');
                Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
                Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
                Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
                Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
                Route::get('/dealers', [DealerController::class, 'index'])->name('dealers.index');
                Route::get('/dealers/{dealer}', [DealerController::class, 'show'])->name('dealers.show');
                Route::get('/vendors', [DealerController::class, 'index'])->name('vendors.index');
                Route::get('/vendors/{dealer}', [DealerController::class, 'show'])->name('vendors.show');
                Route::get('/resellers', [DealerController::class, 'index'])->name('resellers.index');
                Route::get('/resellers/{dealer}', [DealerController::class, 'show'])->name('resellers.show');
                Route::get('/invoice-payments', [InvoicePaymentController::class, 'index'])->name('invoice-payments.index');
                Route::get('/invoice-payments/{invoice_payment}', [InvoicePaymentController::class, 'show'])->name('invoice-payments.show');

                Route::get('/vouchers', [VoucherController::class, 'index'])->name('vouchers.index');
                Route::get('/vouchers/create', [VoucherController::class, 'create'])->name('vouchers.create');
                Route::post('/vouchers', [VoucherController::class, 'store'])->name('vouchers.store');
                Route::get('/vouchers/{voucher}/print', [VoucherController::class, 'print'])->name('vouchers.print');
                Route::get('/vouchers/{voucher}/pdf', [VoucherController::class, 'pdf'])->name('vouchers.pdf');
                Route::get('/vouchers/{voucher}/attachment', [VoucherController::class, 'attachment'])->name('vouchers.attachment');
                Route::get('/vouchers-next-number', [VoucherController::class, 'nextNumberPreview'])->name('vouchers.next-number');
                Route::post('/vouchers/opening-balances', [VoucherController::class, 'updateOpeningBalances'])->name('vouchers.opening-balances');
                Route::get('/vouchers/{voucher}', [VoucherController::class, 'show'])->name('vouchers.show');
                Route::get('/vouchers/{voucher}/edit', [VoucherController::class, 'edit'])->name('vouchers.edit');
                Route::put('/vouchers/{voucher}', [VoucherController::class, 'update'])->name('vouchers.update');
                Route::delete('/vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('vouchers.destroy');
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
        Route::get('/reports/sales/export/excel', [SalesReportController::class, 'exportExcel'])->name('reports.sales.excel');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/excel', [VoucherReportController::class, 'exportExcel'])->name('reports.vouchers.excel');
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
                Route::post('/proforma-invoices/{proformaInvoice}/move-to-invoice', [ProformaInvoiceController::class, 'storeMovedInvoice'])
                    ->name('proforma.store-moved-invoice');
                Route::resource('proforma-invoices', ProformaInvoiceController::class)
                    ->parameters(['proforma-invoices' => 'proformaInvoice'])
                    ->except(['destroy'])
                    ->names('proforma');

                Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
                Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
                Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
                Route::get('/invoices/customer-lookup', [InvoiceController::class, 'customerLookup'])->name('invoices.customer-lookup');
                Route::get('/invoices/dealer-lookup', [InvoiceController::class, 'dealerLookup'])->name('invoices.dealer-lookup');
                Route::get('/invoices/branch-products', [InvoiceController::class, 'branchProductsJson'])->name('invoices.branch-products');
                Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
                Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
                Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
                Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
                Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
                Route::post('/invoices/{invoice}/email', [InvoiceController::class, 'email'])->name('invoices.email');
                Route::post('/invoices/{invoice}/whatsapp', [InvoiceController::class, 'sendWhatsapp'])->name('invoices.whatsapp');

                Route::get('/vouchers/{voucher}/print', [VoucherController::class, 'print'])->name('vouchers.print');
                Route::get('/vouchers/{voucher}/pdf', [VoucherController::class, 'pdf'])->name('vouchers.pdf');
                Route::get('/vouchers/{voucher}/attachment', [VoucherController::class, 'attachment'])->name('vouchers.attachment');
                Route::get('/vouchers-next-number', [VoucherController::class, 'nextNumberPreview'])->name('vouchers.next-number');
                Route::post('/vouchers/opening-balances', [VoucherController::class, 'updateOpeningBalances'])->name('vouchers.opening-balances');
                Route::resource('vouchers', VoucherController::class);
                Route::get('/invoice-payments/dealer-invoices', [InvoicePaymentController::class, 'dealerInvoicesJson'])->name('invoice-payments.dealer-invoices');
                Route::resource('invoice-payments', InvoicePaymentController::class)->parameters(['invoice-payments' => 'invoice_payment']);
                Route::resource('dealers', DealerController::class);
                Route::patch('/dealers/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('dealers.toggle-status');
                Route::resource('vendors', DealerController::class)->parameters(['vendors' => 'dealer']);
                Route::patch('/vendors/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('vendors.toggle-status');
                Route::resource('resellers', DealerController::class)->parameters(['resellers' => 'dealer']);
                Route::patch('/resellers/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('resellers.toggle-status');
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
        Route::get('/reports/sales/export/excel', [SalesReportController::class, 'exportExcel'])->name('reports.sales.excel');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/excel', [VoucherReportController::class, 'exportExcel'])->name('reports.vouchers.excel');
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
                Route::get('/invoices/branch-products', [InvoiceController::class, 'branchProductsJson'])->name('invoices.branch-products');
                Route::get('/invoices/customer-lookup', [InvoiceController::class, 'customerLookup'])->name('invoices.customer-lookup');
                Route::get('/invoices/dealer-lookup', [InvoiceController::class, 'dealerLookup'])->name('invoices.dealer-lookup');
                Route::resource('invoices', InvoiceController::class)->except(['destroy']);
                Route::resource('dealers', DealerController::class);
                Route::patch('/dealers/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('dealers.toggle-status');
                Route::resource('vendors', DealerController::class)->parameters(['vendors' => 'dealer']);
                Route::patch('/vendors/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('vendors.toggle-status');
                Route::resource('resellers', DealerController::class)->parameters(['resellers' => 'dealer']);
                Route::patch('/resellers/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('resellers.toggle-status');

                Route::get('/vouchers/{voucher}/print', [VoucherController::class, 'print'])->name('vouchers.print');
                Route::get('/vouchers/{voucher}/pdf', [VoucherController::class, 'pdf'])->name('vouchers.pdf');
                Route::get('/vouchers/{voucher}/attachment', [VoucherController::class, 'attachment'])->name('vouchers.attachment');
                Route::get('/vouchers-next-number', [VoucherController::class, 'nextNumberPreview'])->name('vouchers.next-number');
                Route::post('/vouchers/opening-balances', [VoucherController::class, 'updateOpeningBalances'])->name('vouchers.opening-balances');
                Route::resource('vouchers', VoucherController::class);
                Route::get('/invoice-payments/dealer-invoices', [InvoicePaymentController::class, 'dealerInvoicesJson'])->name('invoice-payments.dealer-invoices');
                Route::resource('invoice-payments', InvoicePaymentController::class)->parameters(['invoice-payments' => 'invoice_payment']);
                Route::get('/pending-collections', [PendingCollectionController::class, 'index'])->name('pending-collections.index');
                Route::post('/pending-collections/{invoice}/feedback', [PendingCollectionController::class, 'storeFeedback'])->name('pending-collections.feedback');

                Route::prefix('inventory')->name('inventory.')->group(function () {
                    Route::get('/categories', [ProductCategoryController::class, 'index'])->name('categories.index');
                    Route::get('/items', [InventoryItemController::class, 'index'])->name('items.index');
                    Route::get('/items/export-excel', [InventoryItemController::class, 'exportExcel'])->name('items.export-excel');
                    Route::get('/items/{item}', [InventoryItemController::class, 'show'])->name('items.show');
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

        Route::get('/ownership-finance', [OwnershipFinanceController::class, 'index'])->name('ownership-finance.index');
        Route::post('/ownership-finance/shareholders', [OwnershipFinanceController::class, 'storeShareholder'])->name('ownership-finance.shareholders.store');
        Route::put('/ownership-finance/shareholders/{shareholder}', [OwnershipFinanceController::class, 'updateShareholder'])->name('ownership-finance.shareholders.update');
        Route::post('/ownership-finance/loans', [OwnershipFinanceController::class, 'storeLoan'])->name('ownership-finance.loans.store');
        Route::put('/ownership-finance/loans/{loan}', [OwnershipFinanceController::class, 'updateLoan'])->name('ownership-finance.loans.update');

        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export/csv', [SalesReportController::class, 'exportCsv'])->name('reports.sales.csv');
        Route::get('/reports/sales/export/excel', [SalesReportController::class, 'exportExcel'])->name('reports.sales.excel');
        Route::get('/reports/sales/export/pdf', [SalesReportController::class, 'exportPdf'])->name('reports.sales.pdf');

        Route::get('/reports/vouchers', [VoucherReportController::class, 'index'])->name('reports.vouchers');
        Route::get('/reports/vouchers/export/csv', [VoucherReportController::class, 'exportCsv'])->name('reports.vouchers.csv');
        Route::get('/reports/vouchers/export/excel', [VoucherReportController::class, 'exportExcel'])->name('reports.vouchers.excel');
        Route::get('/reports/vouchers/export/pdf', [VoucherReportController::class, 'exportPdf'])->name('reports.vouchers.pdf');

        Route::prefix('branches/{branch}')
            ->middleware(['branch.access', 'branch.context'])
            ->group(function () {
                Route::prefix('inventory')->name('inventory.')->group(function () {
                    Route::get('/items', [InventoryItemController::class, 'index'])->name('items.index');
                    Route::get('/items/export-excel', [InventoryItemController::class, 'exportExcel'])->name('items.export-excel');
                    Route::get('/items/{item}', [InventoryItemController::class, 'show'])->name('items.show');
                    Route::get('/tracker', [InventoryTrackerController::class, 'index'])->name('tracker');
                    Route::get('/movements', [StockMovementController::class, 'index'])->name('movements.index');
                });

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

                Route::get('/vouchers/{voucher}/print', [VoucherController::class, 'print'])->name('vouchers.print');
                Route::get('/vouchers/{voucher}/pdf', [VoucherController::class, 'pdf'])->name('vouchers.pdf');
                Route::get('/vouchers/{voucher}/attachment', [VoucherController::class, 'attachment'])->name('vouchers.attachment');
                Route::get('/vouchers-next-number', [VoucherController::class, 'nextNumberPreview'])->name('vouchers.next-number');
                Route::post('/vouchers/opening-balances', [VoucherController::class, 'updateOpeningBalances'])->name('vouchers.opening-balances');
                Route::resource('vouchers', VoucherController::class);
                Route::get('/invoice-payments/dealer-invoices', [InvoicePaymentController::class, 'dealerInvoicesJson'])->name('invoice-payments.dealer-invoices');
                Route::resource('invoice-payments', InvoicePaymentController::class)->parameters(['invoice-payments' => 'invoice_payment']);
                Route::resource('dealers', DealerController::class);
                Route::patch('/dealers/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('dealers.toggle-status');
                Route::resource('vendors', DealerController::class)->parameters(['vendors' => 'dealer']);
                Route::patch('/vendors/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('vendors.toggle-status');
                Route::resource('resellers', DealerController::class)->parameters(['resellers' => 'dealer']);
                Route::patch('/resellers/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('resellers.toggle-status');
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
        Route::get('/reports/sales/export/excel', [SalesReportController::class, 'exportExcel'])->name('reports.sales.excel');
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
                Route::get('/invoices/branch-products', [InvoiceController::class, 'branchProductsJson'])->name('invoices.branch-products');
                Route::get('/invoices/customer-lookup', [InvoiceController::class, 'customerLookup'])->name('invoices.customer-lookup');
                Route::get('/invoices/dealer-lookup', [InvoiceController::class, 'dealerLookup'])->name('invoices.dealer-lookup');
                Route::resource('invoices', InvoiceController::class)->except(['destroy']);
                Route::resource('dealers', DealerController::class);
                Route::patch('/dealers/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('dealers.toggle-status');
                Route::resource('vendors', DealerController::class)->parameters(['vendors' => 'dealer']);
                Route::patch('/vendors/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('vendors.toggle-status');
                Route::resource('resellers', DealerController::class)->parameters(['resellers' => 'dealer']);
                Route::patch('/resellers/{dealer}/toggle-status', [DealerController::class, 'toggleStatus'])->name('resellers.toggle-status');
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
                Route::patch('/customers/{customer}/toggle-status', [CustomerController::class, 'toggleStatus'])->name('customers.toggle-status');
                Route::resource('quotations', QuotationController::class)->only(['index', 'show']);
                Route::resource('proforma-invoices', ProformaInvoiceController::class)
                    ->parameters(['proforma-invoices' => 'proformaInvoice'])
                    ->only(['index', 'show'])
                    ->names('proforma');

                Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
                Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
                Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
                Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');

                Route::get('/pending-collections', [PendingCollectionController::class, 'index'])->name('pending-collections.index');
                Route::post('/pending-collections/{invoice}/feedback', [PendingCollectionController::class, 'storeFeedback'])->name('pending-collections.feedback');
                Route::get('/invoice-payments/dealer-invoices', [InvoicePaymentController::class, 'dealerInvoicesJson'])->name('invoice-payments.dealer-invoices');
                Route::get('/invoice-payments', [InvoicePaymentController::class, 'index'])->name('invoice-payments.index');
                Route::get('/invoice-payments/create', [InvoicePaymentController::class, 'create'])->name('invoice-payments.create');
                Route::post('/invoice-payments', [InvoicePaymentController::class, 'store'])->name('invoice-payments.store');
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
