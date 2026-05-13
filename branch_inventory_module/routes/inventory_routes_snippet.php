<?php

// Add these routes inside admin inventory group
Route::get('/items/export/excel', [InventoryItemController::class, 'exportExcel'])->name('items.export-excel');
Route::get('/items/price-lookup', [InventoryItemController::class, 'priceLookup'])->name('items.price-lookup');

// Ensure show and toggle status routes exist
Route::get('/items/{item}', [InventoryItemController::class, 'show'])->name('items.show');
Route::patch('/items/{item}/toggle-status', [InventoryItemController::class, 'toggleStatus'])->name('items.toggle-status');

// Add same price lookup route inside admin, billing, sales and store-manager route groups if Proforma/Quotation/Invoice pages use it:
Route::get('/inventory/items/price-lookup', [InventoryItemController::class, 'priceLookup'])->name('inventory.items.price-lookup');
