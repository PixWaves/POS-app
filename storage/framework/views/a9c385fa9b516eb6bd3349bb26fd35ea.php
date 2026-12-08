<?php $__env->startSection('title', ! empty($isEdit) ? 'Edit Proforma Invoice' : 'Create Proforma Invoice'); ?>

<?php $__env->startSection('vendor-style'); ?>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/animate-css/animate.scss', 'resources/assets/vendor/libs/sweetalert2/sweetalert2.scss']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('vendor-script'); ?>
  <?php echo app('Illuminate\Foundation\Vite')(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js']); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-style'); ?>
  <style>
    .invoice-like-table .table-wrap {
      overflow-x: auto;
      position: relative;
      overscroll-behavior-inline: contain;
      border: 1px solid #d9dde3;
      border-radius: 10px;
      background: #fff;
    }

    .invoice-like-table .table-wrap > table {
      width: 100%;
      min-width: 1220px;
      border-collapse: collapse;
      table-layout: fixed;
    }

    .invoice-like-table th,
    .invoice-like-table td {
      border-right: 1px solid #d9dde3;
      border-bottom: 1px solid #d9dde3;
      vertical-align: top;
      padding: 0;
    }

    .invoice-like-table th:last-child,
    .invoice-like-table td:last-child {
      border-right: 0;
    }

    .invoice-like-table thead th {
      background: #f4f5f7;
      color: #2f3349;
      font-size: 13px;
      font-weight: 700;
      text-transform: uppercase;
      padding: 14px 12px;
      white-space: nowrap;
      position: sticky;
      top: 0;
      z-index: 8;
    }

    .invoice-like-table .col-no {
      width: 60px;
      text-align: center;
    }

    .invoice-like-table .col-items {
      width: 420px;
    }

    .invoice-like-table .col-qty {
      width: 190px;
    }

    .invoice-like-table .col-discount {
      width: 165px;
    }

    #items-table.hide-line-discounts .line-discount-fields {
      display: none !important;
    }

    #items-table tr.professional-row .line-discount-fields {
      visibility: hidden;
      pointer-events: none;
    }

    .invoice-like-table .col-tax {
      width: 105px;
    }

    .invoice-like-table .col-amount {
      width: 140px;
    }

    .invoice-like-table .col-action {
      width: 80px;
      text-align: center;
    }

    .invoice-like-table .cell-pad {
      padding: 8px;
    }

    .invoice-like-table .row-no {
      font-size: 15px;
      font-weight: 600;
      text-align: center;
      padding-top: 18px;
    }

    .invoice-like-table .inline-box {
      display: flex;
      gap: 8px;
      align-items: center;
    }

    .invoice-like-table .unit-badge {
      min-width: 48px;
      height: 38px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 1px solid #d9dde3;
      border-radius: 6px;
      background: #fff;
      font-size: 13px;
      font-weight: 600;
      color: #5d6278;
    }

    .invoice-like-table .stack-field {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .invoice-like-table .tax-note {
      font-size: 13px;
      color: #2f3349;
      margin-top: 4px;
    }

    .amount-prefix {
      width: 38px;
      min-width: 38px;
      height: 38px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      border: 1px solid #d9dde3;
      border-radius: 6px;
      background: #fff;
      font-weight: 700;
      color: #4b5563;
    }

    .action-btn {
      width: 38px;
      height: 38px;
      border-radius: 8px;
      border: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .action-btn-remove {
      background: #fff0f0;
      color: #ea5455;
    }

    .add-top-btn {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      border: 0;
      background: #8f96a3;
      color: #fff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 26px;
      line-height: 1;
    }

    .add-bottom {
      border: 2px dashed #7c9df5;
      border-radius: 8px;
      background: #f8fbff;
      padding: 14px;
      text-align: center;
      color: #5b7be0;
      font-weight: 600;
      cursor: pointer;
    }

    .summary-card {
      border: 1px solid #d9dde3;
      border-radius: 10px;
      overflow: hidden;
      background: #fff;
    }

    .summary-card table {
      width: 100%;
      table-layout: fixed;
    }

    .summary-card th {
      width: 58%;
    }

    .summary-card td {
      width: 42%;
    }

    .summary-card table {
      min-width: auto;
    }

    .summary-card td,
    .summary-card th {
      padding: 12px 14px;
      border-bottom: 1px solid #e8ebf0;
      font-size: 14px;
    }

    .summary-card tr:last-child td,
    .summary-card tr:last-child th {
      border-bottom: 0;
    }

    .item-badges {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin-top: 8px;
      align-items: center;
    }

    .stock-badge,
    .invoice-group-badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
    }

    .stock-badge {
      background: #fff1f2;
      color: #dc2626;
      border: 1px solid #fecaca;
    }

    .stock-badge.low-stock {
      background: #fef2f2;
      color: #b91c1c;
    }

    .stock-badge.out-stock {
      background: #7f1d1d;
      color: #fff;
      border-color: #7f1d1d;
    }

    .invoice-group-badge.is-professional {
      background: #eef2ff;
      color: #3730a3;
      border: 1px solid #c7d2fe;
    }

    .invoice-group-badge.is-domestic {
      background: #fff7ed;
      color: #c2410c;
      border: 1px solid #fdba74;
    }

    #items-table th.col-no,
    #items-table td:first-child { position: sticky; left: 0; z-index: 6; background: #fff; }
    #items-table th.col-items,
    #items-table td:nth-child(2) { position: sticky; left: 60px; z-index: 5; background: #fff; box-shadow: 6px 0 10px -10px #111827; }
    #items-table th.col-action,
    #items-table td:last-child { position: sticky; right: 0; z-index: 6; background: #fff; box-shadow: -6px 0 10px -10px #111827; }
    #items-table thead th.col-no,
    #items-table thead th.col-items,
    #items-table thead th.col-action { background: #f4f5f7; z-index: 10; }
    #items-table .form-control,
    #items-table .form-select { width: 100%; min-width: 0; }
    #items-table .product-select { min-width: 100%; text-overflow: ellipsis; }
    #items-table tbody td { height: auto; }
  </style>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
  <?php
    if (auth()->user()->hasRole('Auditor')) {
        $rolePrefix = 'auditor';
    } elseif (auth()->user()->hasRole('Billing')) {
        $rolePrefix = 'billing';
    } elseif (auth()->user()->hasRole('Sales')) {
        $rolePrefix = 'sales';
    } elseif (auth()->user()->hasRole('Store Manager')) {
        $rolePrefix = 'store-manager';
    } elseif (auth()->user()->hasRole('Directors')) {
        $rolePrefix = 'directors';
    } elseif (auth()->user()->hasRole('Accounts')) {
        $rolePrefix = 'accounts';
    } elseif (auth()->user()->hasRole('CRM')) {
        $rolePrefix = 'crm';
    } elseif (auth()->user()->hasRole('Delivery')) {
        $rolePrefix = 'delivery';
    } else {
        $rolePrefix = 'admin';
    }
    $currencySymbol = auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8');
    $routeBranch = request()->route('branch');
    $routeParams = $routeBranch
        ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
        : [];

    $isEdit = ! empty($isEdit);
    $editingProforma = $editingProforma ?? null;
    $proformaPrefill = is_array($proformaPrefill ?? null) ? $proformaPrefill : [];
    if ($isEdit && $editingProforma) {
        $editingProforma->loadMissing('items.product');
        $proformaPrefill = array_replace([
            'branch_id' => $editingProforma->branch_id,
            'dealer_id' => $editingProforma->dealer_id,
            'document_date' => optional($editingProforma->document_date)->format('Y-m-d'),
            'expiry_date' => optional($editingProforma->expiry_date)->format('Y-m-d'),
            'status' => $editingProforma->status,
            'tax_label' => $editingProforma->tax_label,
            'customer_name' => $editingProforma->customer_name,
            'customer_email' => $editingProforma->customer_email,
            'customer_phone' => $editingProforma->customer_phone,
            'customer_gstin' => $editingProforma->customer_gstin,
            'customer_state' => $editingProforma->customer_state,
            'customer_pan' => $editingProforma->customer_pan,
            'marketer_id' => $editingProforma->marketer_id,
            'lead_source' => $editingProforma->lead_source,
            'sales_person_name' => $editingProforma->sales_person_name,
            'marketing_person_name' => $editingProforma->marketing_person_name,
            'billing_address' => $editingProforma->billing_address,
            'shipping_address' => $editingProforma->shipping_address,
            'dispatch_address' => $editingProforma->dispatch_address,
            'dispatch_from_address' => $editingProforma->dispatch_from_address,
            'notes' => $editingProforma->notes,
            'terms' => $editingProforma->terms,
            'payment_mode' => $editingProforma->payment_mode,
            'payment_type' => $editingProforma->payment_type,
            'lead_time' => $editingProforma->lead_time,
            'paid_amount' => $editingProforma->paid_amount,
            'payment_details' => $editingProforma->payment_details,
            'installation_charge' => $editingProforma->installation_charge,
            'transport_charge' => $editingProforma->transport_charge,
            'courier_charge' => $editingProforma->courier_charge,
            'freight_charge' => $editingProforma->freight_charge,
            'packing_charge' => $editingProforma->packing_charge,
            'wooden_packing_charge' => $editingProforma->wooden_packing_charge,
            'cash_discount' => $editingProforma->cash_discount,
            'subtotal' => $editingProforma->subtotal,
            'discount_total' => $editingProforma->discount_total,
            'tax_total' => $editingProforma->tax_total,
            'round_off' => $editingProforma->round_off,
            'grand_total' => $editingProforma->grand_total,
        ], $proformaPrefill);
        if (empty($proformaPrefill['items'])) {
            $proformaPrefill['items'] = \App\Support\DocumentFormInput::snapshotDocumentItems($editingProforma->items, false);
        }
    }
    $prefillValue = fn($key, $default = null) => data_get($proformaPrefill, $key, $default);
    $proformaRouteParams = $isEdit
        ? array_merge($routeParams, ['proformaInvoice' => $editingProforma->id])
        : $routeParams;
    $formAction = $isEdit
        ? route($rolePrefix . '.proforma.update', $proformaRouteParams)
        : route($rolePrefix . '.proforma.store', $routeParams);

    $prefillItems = \App\Support\DocumentFormInput::restoreItems(
        old('items'),
        old('items_payload'),
        $prefillValue('items', [])
    );
    $itemRows = $prefillItems !== [] ? $prefillItems : [[
        'qty' => 1,
        'price_type' => 'mrp',
        'unit_price' => 0,
        'discount_percent' => 0,
        'discount_amount' => 0,
        'taxable_value' => 0,
        'tax_percent' => 0,
    ]];

    $branchProductsJson = collect($products ?? [])
        ->map(function ($product) {
            if (is_array($product)) {
                return $product;
            }

            return [
                'id' => (int) $product->id,
                'name' => $product->name,
                'description' => (string) ($product->description ?? ''),
                'sales_price' => (float) ($product->sales_price ?? 0),
                'listing_price' => (float) ($product->listing_price ?? $product->sales_price ?? 0),
                'mrp' => (float) ($product->mrp ?? 0),
                'dealer_price' => (float) ($product->dealer_price ?? 0),
                'reseller_price' => (float) ($product->reseller_price ?? 0),
                'price_15' => (float) ($product->price_15 ?? 0),
                'price_20' => (float) ($product->price_20 ?? 0),
                'price_25' => (float) ($product->price_25 ?? 0),
                'price_30' => (float) ($product->price_30 ?? 0),
                'price_40' => (float) ($product->price_40 ?? 0),
                'price_50' => (float) ($product->price_50 ?? 0),
                'price_55' => (float) ($product->price_55 ?? 0),
                'invoice_group' => $product->invoice_group ?? 'professional',
                'is_serialized' => (bool) $product->is_serialized,
                'tax_percent' => (float) ($product->tax_percent ?? 0),
                'hsn_sac_code' => $product->hsn_sac_code ?? '',
                'model_no' => $product->model_no ?? '',
                'unit_name' => $product->unit?->name ?? 'PCS',
                'current_stock' => (int) ($product->current_stock ?? 0),
            ];
        })
        ->values()
        ->all();
  ?>

  <div class="row invoice-like-table">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

      <form method="POST" action="<?php echo e($formAction); ?>" id="proformaForm" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <?php if($isEdit): ?>
          <?php echo method_field('PUT'); ?>
        <?php endif; ?>
        <input type="hidden" name="items_payload" id="items_payload" value="">
        <input type="hidden" name="confirm_credit_invoice" id="confirm_credit_invoice" value="0">

        <!-- Header + Customer / Office Details (same clean layout as Invoice) -->
        <div class="card mb-6">
          <div class="card-body p-6 p-md-8">
            <div class="d-flex flex-column flex-xl-row justify-content-between gap-6">
              <div>
                <h4 class="mb-2"><?php echo e($isEdit ? 'Edit Proforma Invoice' : 'Create Proforma Invoice'); ?></h4>
                <p class="mb-0 text-body-secondary">
                  <?php if($isEdit): ?>
                    Document No: <strong><?php echo e($editingProforma->document_no); ?></strong>
                    <a href="#edit-history" class="ms-2">View edit history</a>
                  <?php else: ?>
                    Proforma invoice item table updated.
                  <?php endif; ?>
                </p>
              </div>
              <div class="row g-4" style="min-width: 520px;">
                <div class="col-md-6">
                  <label class="form-label required-label">Document Date <span class="star">*</span></label>
                  <input type="date" name="document_date" class="form-control"
                    value="<?php echo e(old('document_date', $prefillValue('document_date', now()->format('Y-m-d')))); ?>" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Expiry Date</label>
                  <input type="date" name="expiry_date" class="form-control" value="<?php echo e(old('expiry_date', $prefillValue('expiry_date'))); ?>">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-select">
                    <option value="draft" <?php echo e(old('status', $prefillValue('status', 'draft')) == 'draft' ? 'selected' : ''); ?>>Draft</option>
                    <option value="sent" <?php echo e(old('status', $prefillValue('status')) == 'sent' ? 'selected' : ''); ?>>Sent</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label required-label">Branch <span class="star">*</span></label>
                  <?php if(in_array($rolePrefix, ['billing', 'sales', 'store-manager', 'crm', 'delivery'], true)): ?>
                    <input type="hidden" name="branch_id" id="branch_id" value="<?php echo e(old('branch_id', $selectedBranchId ?? ($branches->first()->id ?? ''))); ?>">
                    <input type="text" class="form-control" value="<?php echo e(optional($branches->firstWhere('id', (int) old('branch_id', $selectedBranchId ?? 0)))->name ?: optional($branches->first())->name); ?>" readonly>
                  <?php else: ?>
                    <select name="branch_id" id="branch_id" class="form-select" required>
                      <option value="">Select Branch</option>
                      <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $branch): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($branch->id); ?>"
                          <?php echo e((string) old('branch_id', $selectedBranchId ?? null) === (string) $branch->id ? 'selected' : ''); ?>>
                          <?php echo e($branch->name); ?>

                        </option>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                  <?php endif; ?>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Tax Type</label>
                  <select name="tax_label" class="form-select" id="tax_label">
                    <option value="IGST" <?php echo e(old('tax_label', $prefillValue('tax_label', 'IGST')) == 'IGST' ? 'selected' : ''); ?>>IGST</option>
                    <option value="GST" <?php echo e(old('tax_label', $prefillValue('tax_label')) == 'GST' ? 'selected' : ''); ?>>GST</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">GST on Additional Charges</label>
                  <input type="number" name="overall_tax_percent" class="form-control bg-light" value="18" readonly>
                  <small class="text-muted">Fixed at 18% on all supported additional charges.</small>
                </div>
              </div>
            </div>

            <hr class="my-6">

            <div class="row g-6">
              <!-- Customer Details -->
              <div class="col-lg-6">
                <div class="card border shadow-none h-100">
                  <div class="card-body">
                    <div class="section-title">Customer Details</div>
                    <div class="row g-4">
                      <div class="col-md-12">
                        <label class="form-label required-label">Customer Name <span class="star">*</span></label>
                        <input type="text" name="customer_name" class="form-control" value="<?php echo e(old('customer_name', $prefillValue('customer_name'))); ?>"
                          required>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label required-label">Customer Phone <span class="star">*</span></label>
                        <input type="text" name="customer_phone" class="form-control"
                          value="<?php echo e(old('customer_phone', $prefillValue('customer_phone'))); ?>" required>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">Customer Email</label>
                        <input type="email" name="customer_email" class="form-control"
                          value="<?php echo e(old('customer_email', $prefillValue('customer_email'))); ?>">
                      </div>
                      <div class="col-md-12">
                        <?php echo $__env->make('admin.partials.dealer-selector', [
                            'dealers' => $dealers ?? collect(),
                            'dealerSelectorId' => 'proforma-create',
                            'selectedDealerId' => old('dealer_id', $prefillValue('dealer_id')),
                        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">Marketing Person <span class="text-muted">(Sales Person on output)</span></label>
                        <select name="marketing_person_id" class="form-select">
                          <option value="">Select Marketing Person</option>
                          <?php $__currentLoopData = $marketingPeople ?? collect(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($person->id); ?>" <?php if((string) old('marketing_person_id', $prefillValue('marketing_person_id')) === (string) $person->id): echo 'selected'; endif; ?>>
                              <?php echo e($person->name); ?> (<?php echo e($person->employee_id); ?>)<?php echo e($person->team ? ' · '.$person->team : ''); ?>

                            </option>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">Lead Source</label>
                        <input type="text" name="lead_source" class="form-control"
                          value="<?php echo e(old('lead_source', $prefillValue('lead_source'))); ?>" placeholder="Facebook / Instagram / Google">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">GSTIN</label>
                        <input type="text" name="customer_gstin" class="form-control"
                          value="<?php echo e(old('customer_gstin', $prefillValue('customer_gstin'))); ?>">
                      </div>
                      <div class="col-md-6">
                        <label class="form-label">State</label>
                        <input type="text" name="customer_state" id="customer_state" class="form-control"
                          value="<?php echo e(old('customer_state', $prefillValue('customer_state'))); ?>">
                      </div>
                      <div class="col-md-12">
                        <label class="form-label">Billing Address</label>
                        <textarea name="billing_address" class="form-control" rows="3"><?php echo e(old('billing_address', $prefillValue('billing_address'))); ?></textarea>
                      </div>
                      <div class="col-md-12">
                        <label class="form-label">Shipping Address</label>
                        <textarea name="shipping_address" class="form-control" rows="3"><?php echo e(old('shipping_address', $prefillValue('shipping_address'))); ?></textarea>
                      </div>
                      <div class="col-md-12">
                        <label class="form-label">Dispatch From Address</label>
                        <textarea name="dispatch_from_address" class="form-control" rows="3" placeholder="Warehouse / branch address goods are sent from"><?php echo e(old('dispatch_from_address', $prefillValue('dispatch_from_address'))); ?></textarea>
                      </div>
                      <div class="col-md-12">
                        <label class="form-label">Dispatch To Address</label>
                        <textarea name="dispatch_address" class="form-control" rows="3" placeholder="Delivery / destination address"><?php echo e(old('dispatch_address', $prefillValue('dispatch_address'))); ?></textarea>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Office Details -->
              <div class="col-lg-6">
                <div class="card border shadow-none h-100">
                  <div class="card-body">
                    <div class="section-title">Office Details</div>
                    <div class="row g-4">
                      <div class="col-md-12">
                        <label class="form-label">Office / Company Name</label>
                        <input type="text" class="form-control" value="NEXTGEN PRO KITCHEN SOLUTIONS PRIVATE LIMITED"
                          readonly>
                      </div>
                      <div class="col-md-12">
                        <div class="highlight-box">
                          <h6>Default Bank Details</h6>
                          <small class="text-muted d-block mb-2">Read only. Update these from Business Profile.</small>
                          <div class="row g-4">
                            <div class="col-md-12"><label>Bank Name</label><input type="text" name="bank_name"
                                class="form-control" value="<?php echo e(auth()->user()->business?->bank_name); ?>" readonly></div>
                            <div class="col-md-12"><label>Account Name</label><input type="text"
                                name="bank_account_name" class="form-control"
                                value="<?php echo e(auth()->user()->business?->bank_account_name); ?>" readonly>
                            </div>
                            <div class="col-md-6"><label>Account No</label><input type="text" name="bank_account_no"
                                class="form-control" value="<?php echo e(auth()->user()->business?->bank_account_number); ?>" readonly></div>
                            <div class="col-md-6"><label>IFSC</label><input type="text" name="bank_ifsc"
                                class="form-control" value="<?php echo e(auth()->user()->business?->bank_ifsc); ?>" readonly></div>
                            <div class="col-md-12"><label>UPI ID</label><input type="text" name="upi_id"
                                class="form-control" value="<?php echo e(auth()->user()->business?->upi_id); ?>" readonly></div>
                          </div>
                        </div>
                      </div>
                      <div class="col-md-12">
                        <label>Notes</label>
                        <textarea name="notes" class="form-control" rows="3"><?php echo e(old('notes', $prefillValue('notes'))); ?></textarea>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Items Table (Modern Compact Style) -->
        <div class="card mb-6">
          <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
              <h5 class="mb-1">Proforma Items</h5>
              <small class="text-body-secondary">Select product â†’ all data auto-fills</small>
            </div>
            <button type="button" class="add-top-btn" id="add-row" title="Add Item">+</button>
          </div>

          <div class="card-body pt-0">
            <div class="table-wrap">
              <table id="items-table">
                <thead>
                  <tr>
                    <th class="col-no">No</th>
                    <th class="col-items">Items <span class="star">*</span></th>
                    <th class="col-qty">Qty &amp; Price (<?php echo e($currencySymbol); ?>) <span class="star">*</span></th>
                    <th class="col-discount">Discount % &amp; Taxable Value</th>
                    <th class="col-tax">Tax</th>
                    <th class="col-amount">Amount (<?php echo e($currencySymbol); ?>)</th>
                    <th class="col-action text-center">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <?php $__currentLoopData = $itemRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <?php
                    $selectedProductId = (string) ($item['product_id'] ?? '');
                    $selectedProduct = collect($branchProductsJson)->first(function ($product) use ($selectedProductId, $item) {
                        if ($selectedProductId !== '' && (string) $product['id'] === $selectedProductId) {
                            return true;
                        }

                        $model = strtoupper(trim((string) ($item['model_number'] ?? '')));

                        return $model !== '' && strtoupper(trim((string) ($product['model_no'] ?? ''))) === $model;
                    });
                    if ($selectedProduct && $selectedProductId === '') {
                        $selectedProductId = (string) $selectedProduct['id'];
                    }
                    $rowLineTotal = \App\Support\DocumentFormInput::lineAmount($item);
                    $rowGrossAmount = round(max(1, (int) ($item['qty'] ?? 1)) * (float) ($item['unit_price'] ?? 0), 2);
                  ?>
                  <tr data-line-amount="<?php echo e(number_format($rowGrossAmount, 2, '.', '')); ?>"
                    data-discount-amount="<?php echo e(number_format((float) ($item['discount_amount'] ?? 0), 2, '.', '')); ?>"
                    data-taxable-value="<?php echo e(number_format((float) ($item['taxable_value'] ?? 0), 2, '.', '')); ?>"
                    data-tax-amount="<?php echo e(number_format((float) ($item['tax_amount'] ?? 0), 2, '.', '')); ?>"
                    data-line-total="<?php echo e(number_format($rowLineTotal, 2, '.', '')); ?>">
                    <td class="row-no row-number"><?php echo e($index + 1); ?></td>
                    <td class="cell-pad">
                      <div class="item-title-wrap">
                        <select name="items[<?php echo e($index); ?>][product_id]" class="form-select product-select mb-2"
                          data-saved-name="<?php echo e($item['item_name'] ?? ($selectedProduct['name'] ?? '')); ?>">
                          <option value="">Select Product</option>
                          <?php $__currentLoopData = $branchProductsJson; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($product['id']); ?>"
                              data-name="<?php echo e($product['name']); ?>"
                              data-mrp="<?php echo e($product['mrp'] ?? 0); ?>"
                              data-listing-price="<?php echo e($product['listing_price'] ?? $product['sales_price'] ?? 0); ?>"
                              data-price="<?php echo e($product['listing_price'] ?? $product['sales_price'] ?? 0); ?>"
                              data-dealer-price="<?php echo e($product['dealer_price'] ?? 0); ?>"
                              data-reseller-price="<?php echo e($product['reseller_price'] ?? 0); ?>"
                              data-price15="<?php echo e($product['price_15'] ?? 0); ?>"
                              data-price20="<?php echo e($product['price_20'] ?? 0); ?>"
                              data-price25="<?php echo e($product['price_25'] ?? 0); ?>"
                              data-price30="<?php echo e($product['price_30'] ?? 0); ?>"
                              data-price40="<?php echo e($product['price_40'] ?? 0); ?>"
                              data-price50="<?php echo e($product['price_50'] ?? 0); ?>"
                              data-price55="<?php echo e($product['price_55'] ?? 0); ?>"
                              data-invoice-group="<?php echo e($product['invoice_group'] ?? 'professional'); ?>"
                              data-serialized="<?php echo e(!empty($product['is_serialized']) ? '1' : '0'); ?>"
                              data-tax="<?php echo e($product['tax_percent'] ?? 0); ?>"
                              data-hsn="<?php echo e($product['hsn_sac_code'] ?? ''); ?>"
                              data-model="<?php echo e($product['model_no'] ?? ''); ?>"
                              data-unit="<?php echo e($product['unit_name'] ?? 'PCS'); ?>"
                              data-stock="<?php echo e($product['current_stock'] ?? 0); ?>"
                              <?php if((string) $product['id'] === (string) $selectedProductId): echo 'selected'; endif; ?>>
                              <?php echo e($product['name']); ?><?php if(!empty($product['model_no'])): ?> [<?php echo e($product['model_no']); ?>]<?php endif; ?>
                            </option>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                          <?php if($selectedProductId !== '' && collect($branchProductsJson)->firstWhere('id', (int) $selectedProductId) === null): ?>
                            <option value="<?php echo e($selectedProductId); ?>" selected><?php echo e($item['item_name'] ?: 'Saved product'); ?></option>
                          <?php endif; ?>
                        </select>
                        <input type="hidden" name="items[<?php echo e($index); ?>][item_name]" class="item-name" value="<?php echo e($item['item_name'] ?? ($selectedProduct['name'] ?? '')); ?>">
                        <?php
                          $selectedInvoiceGroup = strtolower((string) ($selectedProduct['invoice_group'] ?? ''));
                          $selectedInvoiceGroupLabel = $selectedInvoiceGroup === 'domestic' ? 'Domestic' : ($selectedInvoiceGroup === 'professional' ? 'Professional' : '');
                        ?>
                        <div class="item-badges">
                          <div class="stock-badge stock-display">Stock: <?php echo e((int) ($selectedProduct['current_stock'] ?? 0)); ?></div>
                          <div class="invoice-group-badge invoice-group-display <?php echo e($selectedInvoiceGroupLabel === 'Domestic' ? 'is-domestic' : ($selectedInvoiceGroupLabel === 'Professional' ? 'is-professional' : 'd-none')); ?>"><?php echo e($selectedInvoiceGroupLabel); ?></div>
                        </div>
                        <div class="item-meta-grid">
                          <div>
                            <div class="meta-label">HSN</div><input type="text" name="items[<?php echo e($index); ?>][hsn_code]"
                              class="form-control hsn-code" placeholder="HSN" value="<?php echo e($item['hsn_code'] ?? ''); ?>">
                          </div>
                          <div>
                            <div class="meta-label">Model No</div><input type="text" name="items[<?php echo e($index); ?>][model_number]"
                              class="form-control model-number" placeholder="Model No" value="<?php echo e($item['model_number'] ?? ''); ?>">
                          </div>
                          <div>
                            <div class="meta-label">Lead Time (Days)</div><input type="text" name="items[<?php echo e($index); ?>][lead_time]"
                              class="form-control lead-time" placeholder="Ex: 7 days" autocomplete="off" value="<?php echo e($item['lead_time'] ?? ''); ?>">
                          </div>
                          <div><div class="meta-label">Serial Number(s)</div><input type="text" name="items[<?php echo e($index); ?>][serial_numbers]" class="form-control serial-numbers" placeholder="Required if serialized" value="<?php echo e($item['serial_numbers'] ?? ''); ?>"></div>
                        </div>
                      </div>
                    </td>
                    <td class="cell-pad">
                      <div class="inline-box">
                        <input type="hidden" name="items[<?php echo e($index); ?>][unit_name]" class="unit-name" value="<?php echo e($item['unit_name'] ?? 'PCS'); ?>">
                        <input type="number" step="1" min="1" name="items[<?php echo e($index); ?>][qty]"
                          class="form-control qty" value="<?php echo e($item['qty'] ?? 1); ?>" required>
                        <span class="unit-badge"><?php echo e($item['unit_name'] ?? 'PCS'); ?></span>
                      </div>
                      <div class="mt-2">
                        <small class="text-muted">Price Type</small>
                        <select name="items[<?php echo e($index); ?>][price_type]" class="form-select price-type mb-2">
                          <option value="mrp" <?php if(($item['price_type'] ?? 'mrp') === 'mrp'): echo 'selected'; endif; ?>>MRP</option>
                          <option value="listing_price" <?php if(($item['price_type'] ?? '') === 'listing_price'): echo 'selected'; endif; ?>>Listing Price</option>
                          <option value="dealer_price" <?php if(($item['price_type'] ?? '') === 'dealer_price'): echo 'selected'; endif; ?>>Dealer Price</option>
                          <option value="reseller_price" <?php if(($item['price_type'] ?? '') === 'reseller_price'): echo 'selected'; endif; ?>>Reseller Price</option>
                          <option value="price_15" <?php if(($item['price_type'] ?? '') === 'price_15'): echo 'selected'; endif; ?>>15% Rate</option>
                          <option value="price_20" <?php if(($item['price_type'] ?? '') === 'price_20'): echo 'selected'; endif; ?>>20% Rate</option>
                          <option value="price_25" <?php if(($item['price_type'] ?? '') === 'price_25'): echo 'selected'; endif; ?>>25% Rate</option>
                          <option value="price_30" <?php if(($item['price_type'] ?? '') === 'price_30'): echo 'selected'; endif; ?>>30% Rate</option>
                          <option value="price_40" <?php if(($item['price_type'] ?? '') === 'price_40'): echo 'selected'; endif; ?>>40% Rate</option>
                          <option value="price_50" <?php if(($item['price_type'] ?? '') === 'price_50'): echo 'selected'; endif; ?>>50% Rate</option>
                          <option value="price_55" <?php if(($item['price_type'] ?? '') === 'price_55'): echo 'selected'; endif; ?>>55% Rate</option>
                        </select>
                        <small class="text-muted">(<?php echo e($currencySymbol); ?>) Price</small>
                        <input type="number" step="0.01" min="0" name="items[<?php echo e($index); ?>][unit_price]"
                          class="form-control unit-price" value="<?php echo e($item['unit_price'] ?? 0); ?>">
                      </div>
                    </td>
                    <td class="cell-pad">
                      <div class="line-discount-fields">
                        <input type="number" step="0.01" min="0" max="99"
                          name="items[<?php echo e($index); ?>][discount_percent]" class="form-control discount-percent" value="<?php echo e($item['discount_percent'] ?? 0); ?>"
                          placeholder="%">
                        <div class="mt-2">
                          <small class="text-muted">Discount Amount</small>
                          <input type="number" step="0.01" min="0" name="items[<?php echo e($index); ?>][discount_amount]"
                            class="form-control discount-amount" value="<?php echo e($item['discount_amount'] ?? 0); ?>">
                        </div>
                      </div>
                      <div class="mt-2">
                        <small class="text-muted">Taxable Value</small>
                        <input type="number" step="0.01" min="0" name="items[<?php echo e($index); ?>][taxable_value]"
                          class="form-control taxable-value" value="<?php echo e($item['taxable_value'] ?? 0); ?>" readonly>
                      </div>
                    </td>
                    <td class="cell-pad">
                      <div class="stack-field">
                        <input type="hidden" name="items[<?php echo e($index); ?>][tax_type]" class="tax-type"
                          value="<?php echo e($item['tax_type'] ?? old('tax_label', $prefillValue('tax_label', 'IGST'))); ?>">
                        <input type="number" step="1" min="0" max="100"
                          name="items[<?php echo e($index); ?>][tax_percent]" class="form-control tax-percent" value="<?php echo e($item['tax_percent'] ?? 0); ?>"
                          placeholder="Tax %">
                        <div class="tax-note">Tax Amt: <span class="tax-amount-display">0</span></div>
                      </div>
                    </td>
                    <td class="cell-pad">
                      <div class="inline-box">
                        <span class="amount-prefix"><?php echo e($currencySymbol); ?></span>
                        <input type="text" class="form-control line-total" value="<?php echo e(number_format($rowLineTotal, 2, '.', '')); ?>" readonly>
                      </div>
                      <div class="mt-2">
                        <small class="text-muted">Direct Total incl. GST</small>
                        <input type="number" step="0.01" min="0" name="items[<?php echo e($index); ?>][final_total]"
                          class="form-control final-total" placeholder="Final total"
                          value="<?php echo e(isset($item['final_total']) && (float) $item['final_total'] > 0 ? number_format((float) $item['final_total'], 2, '.', '') : ''); ?>">
                      </div>
                    </td>
                    <td class="cell-pad text-center">
                      <button type="button" class="action-btn action-btn-remove remove-row" title="Remove">
                        <i class="icon-base ti tabler-trash"></i>
                      </button>
                    </td>
                  </tr>
                  <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
              </table>
            </div>

            <div class="row mt-4">
              <div class="col-lg-8">
                <div class="add-bottom" id="add-row-bottom">+ Add Item</div>
              </div>
              <div class="col-lg-4 mt-4 mt-lg-0">
                <div class="summary-card">
                  <table class="table mb-0">
                    <tr>
                      <th>Subtotal</th>
                      <td class="text-end"><span id="subtotal"><?php echo e(number_format((float) $prefillValue('subtotal', 0), 2, '.', '')); ?></span></td>
                    </tr>
                    <tr>
                      <th>Total Discount Amount</th>
                      <td class="text-end"><span id="discount_total"><?php echo e(number_format((float) $prefillValue('discount_total', 0), 2, '.', '')); ?></span></td>
                    </tr>
                    <tr>
                      <th>Taxable Total</th>
                      <td class="text-end"><span id="taxable_total"><?php echo e(number_format(max((float) $prefillValue('subtotal', 0) - (float) $prefillValue('discount_total', 0), 0), 2, '.', '')); ?></span></td>
                    </tr>
                    <tr>
                      <th>Tax Total</th>
                      <td class="text-end"><span id="tax_total"><?php echo e(number_format((float) $prefillValue('tax_total', 0), 2, '.', '')); ?></span></td>
                    </tr>
                    <tr>
                      <th>Installation Charges</th>
                      <td><input type="number" step="0.01" min="0" name="installation_charge" id="installation_charge"
                        class="form-control form-control-sm text-end additional-charge" value="<?php echo e(old('installation_charge', $prefillValue('installation_charge', 0))); ?>"></td>
                    </tr>
                    <tr>
                      <th>Transport Charges</th>
                      <td><input type="number" step="0.01" min="0" name="transport_charge" id="transport_charge"
                        class="form-control form-control-sm text-end additional-charge" value="<?php echo e(old('transport_charge', $prefillValue('transport_charge', 0))); ?>"></td>
                    </tr>
                    <tr>
                      <th>Courier Charge</th>
                      <td>
                        <input type="number" step="0.01" min="0" name="courier_charge" id="courier_charge"
                          class="form-control form-control-sm text-end additional-charge" style="width:100%; min-width:0;"
                          value="<?php echo e(old('courier_charge', $prefillValue('courier_charge', 0))); ?>">
                      </td>
                    </tr>
                    <tr>
                      <th>Freight Charges</th>
                      <td><input type="number" step="0.01" min="0" name="freight_charge" id="freight_charge"
                        class="form-control form-control-sm text-end additional-charge" value="<?php echo e(old('freight_charge', $prefillValue('freight_charge', 0))); ?>"></td>
                    </tr>
                    <tr>
                      <th>Packing Charges</th>
                      <td><input type="number" step="0.01" min="0" name="packing_charge" id="packing_charge"
                        class="form-control form-control-sm text-end additional-charge" value="<?php echo e(old('packing_charge', $prefillValue('packing_charge', 0))); ?>"></td>
                    </tr>
                    <tr><th>Wooden Packing</th><td><input type="number" step="0.01" min="0" name="wooden_packing_charge" id="wooden_packing_charge" class="form-control form-control-sm text-end additional-charge" value="<?php echo e(old('wooden_packing_charge', $prefillValue('wooden_packing_charge', 0))); ?>"></td></tr>
                    <tr class="cash-discount-field"><th>Cash Discount</th><td><input type="number" step="0.01" min="0" name="cash_discount" id="cash_discount" class="form-control form-control-sm text-end" value="<?php echo e(old('cash_discount', $prefillValue('cash_discount', 0))); ?>"><small class="text-muted">Dealer / Reseller only</small></td></tr>
                    <tr>
                      <th>Round Off</th>
                      <td class="text-end"><span id="round_off"><?php echo e(number_format((float) $prefillValue('round_off', 0), 2, '.', '')); ?></span></td>
                    </tr>
                    <tr>
                      <th>Grand Total</th>
                      <td class="text-end fw-bold"><span id="grand_total"><?php echo e(number_format((float) $prefillValue('grand_total', 0), 2, '.', '')); ?></span></td>
                    </tr>
                    <tr>
                      <th>Received Amount</th>
                      <td class="text-end"><span id="received_total">0.00</span></td>
                    </tr>
                    <tr>
                      <th>Balance Amount</th>
                      <td class="text-end fw-bold"><span id="balance_total">0.00</span></td>
                    </tr>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

        <?php echo $__env->make('admin.partials.invoice-payment-section', [
          'paymentModeValue' => old('payment_mode', $prefillValue('payment_mode', 'CREDIT')),
          'creditPeriodValue' => old('credit_period_days', $prefillValue('credit_period_days')),
          'attachWarrantyValue' => old('attach_warranty_letter', $prefillValue('attach_warranty_letter', false)),
          'loopId' => 'proforma',
          'paidAmountValue' => old('paid_amount', $prefillValue('paid_amount', 0)),
          'paymentTypeValue' => old('payment_type', $prefillValue('payment_type', 'advance')),
          'leadTimeValue' => old('lead_time', $prefillValue('lead_time')),
          'paymentDetailsValue' => old('payment_details', $prefillValue('payment_details')),
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <?php echo $__env->make('admin.partials.document-warranty-attachments', [
          'warrantyDocument' => $editingProforma ?? null,
          'loopId' => 'proforma',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <?php echo $__env->make('admin.partials.document-terms-section', [
          'termsValue' => old('terms', $prefillValue('terms')),
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <div class="d-flex justify-content-end gap-2 mb-8">
          <a href="<?php echo e(route($rolePrefix . '.proforma.index', $routeParams)); ?>" class="btn btn-label-secondary">Cancel</a>
          <button type="submit" class="btn btn-primary"><?php echo e($isEdit ? 'Update Proforma Invoice' : 'Save Proforma Invoice'); ?></button>
        </div>
        <script type="application/json" id="invoice-initial-items"><?php echo json_encode(array_values($prefillItems), 15, 512) ?></script>
        <script type="application/json" id="invoice-branch-products"><?php echo json_encode($branchProductsJson, 15, 512) ?></script>
      </form>

      <?php if($isEdit): ?>
        <?php echo $__env->make('admin.partials.document-edit-log', [
          'editLogs' => $editLogs ?? collect(),
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
      <?php endif; ?>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('page-script'); ?>
  <?php echo $__env->make('admin.partials.invoice-mrp-pricing-script', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  <!-- Retained only as a migration reference; the branch-aware implementation below is active. -->
  <script>
    document.addEventListener('legacy-proforma-script-disabled', function() {
      let rowIndex = 1;
      const form = document.getElementById('proformaForm');

      function num(val) {
        const n = parseFloat(val);
        return isNaN(n) ? 0 : n;
      }

      function fmt(val) {
        return num(val).toFixed(2);
      }

      function intFmt(val) {
        return Math.round(num(val)).toString();
      }

      function clamp(val, min, max = null) {
        let value = val;
        if (value < min) value = min;
        if (max !== null && value > max) value = max;
        return value;
      }

      function currentTaxLabel() {
        return document.querySelector('#tax_label')?.value || 'IGST';
      }

      function selectedPartyType() {
        return document.querySelector('.dealer-id')?.selectedOptions?.[0]?.dataset?.partyType || '';
      }

      function selectedPrice(option, row = null) {
        const priceType = row?.querySelector('.price-type')?.value || 'listing_price';
        return num({
          mrp: option?.dataset?.mrp,
          listing_price: option?.dataset?.listingPrice || option?.dataset?.price,
          dealer_price: option?.dataset?.dealerPrice,
          reseller_price: option?.dataset?.resellerPrice,
          price_15: option?.dataset?.price15,
          price_20: option?.dataset?.price20,
          price_25: option?.dataset?.price25,
          price_30: option?.dataset?.price30,
          price_40: option?.dataset?.price40,
        }[priceType] || 0);
      }

      function renumberRows() {
        document.querySelectorAll('#items-table tbody tr').forEach((row, i) => {
          row.querySelector('.row-number').textContent = i + 1;
        });
      }

      function syncRowFromDiscount(row) {
        const qty = parseInt(row.querySelector('.qty')?.value || 0, 10) || 0;
        const rate = num(row.querySelector('.unit-price')?.value || 0);
        const amount = qty * rate;

        let discPercent = num(row.querySelector('.discount-percent')?.value || 0);
        discPercent = clamp(discPercent, 0, 99);

        const discountAmount = amount * discPercent / 100;
        let taxableValue = amount - discountAmount;
        taxableValue = clamp(taxableValue, 0);

        const taxPercent = num(row.querySelector('.tax-percent')?.value || 0);
        const taxAmount = taxableValue * taxPercent / 100;
        const lineTotal = taxableValue + taxAmount;

        row.querySelector('.discount-percent').value = fmt(discPercent);
        row.querySelector('.taxable-value').value = fmt(taxableValue);
        row.querySelector('.tax-percent').value = fmt(taxPercent);
        row.querySelector('.tax-amount-display').textContent = fmt(taxAmount);
        row.querySelector('.line-total').value = fmt(lineTotal);
      }

      function syncRowFromTaxable(row) {
        const qty = parseInt(row.querySelector('.qty')?.value || 0, 10) || 0;
        const rate = num(row.querySelector('.unit-price')?.value || 0);
        const amount = qty * rate;

        let taxableValue = num(row.querySelector('.taxable-value')?.value || 0);
        taxableValue = clamp(taxableValue, 0);

        let discPercent = 0;
        if (amount > 0) discPercent = ((amount - taxableValue) / amount) * 100;
        discPercent = clamp(discPercent, 0, 99);

        const finalTaxable = amount - (amount * discPercent / 100);
        const taxPercent = num(row.querySelector('.tax-percent')?.value || 0);
        const taxAmount = finalTaxable * taxPercent / 100;
        const lineTotal = finalTaxable + taxAmount;

        row.querySelector('.discount-percent').value = fmt(discPercent);
        row.querySelector('.taxable-value').value = fmt(finalTaxable);
        row.querySelector('.tax-percent').value = fmt(taxPercent);
        row.querySelector('.tax-amount-display').textContent = fmt(taxAmount);
        row.querySelector('.line-total').value = fmt(lineTotal);
      }

      function recalcRow(row, source = 'discount') {
        if (source === 'taxable') syncRowFromTaxable(row);
        else syncRowFromDiscount(row);
        calculateTotals();
      }

      function calculateTotals() {
        let subtotal = 0,
          discountTotal = 0,
          taxableTotal = 0,
          taxTotal = 0,
          grandTotal = 0;
        document.querySelectorAll('#items-table tbody tr').forEach(row => {
          const qty = parseInt(row.querySelector('.qty')?.value || 0, 10) || 0;
          const rate = num(row.querySelector('.unit-price')?.value || 0);
          const discPercent = num(row.querySelector('.discount-percent')?.value || 0);
          const taxableValue = num(row.querySelector('.taxable-value')?.value || 0);
          const taxPercent = num(row.querySelector('.tax-percent')?.value || 0);

          const amount = qty * rate;
          const discountAmount = amount * discPercent / 100;
          const taxAmount = taxableValue * taxPercent / 100;
          const lineTotal = taxableValue + taxAmount;

          subtotal += amount;
          discountTotal += discountAmount;
          taxableTotal += taxableValue;
          taxTotal += taxAmount;
          grandTotal += lineTotal;
        });

        const courierCharge = Math.max(0, num(document.getElementById('courier_charge')?.value || 0));
        const rawWithCourier = grandTotal + courierCharge;
        const roundedGrandTotal = Math.round(rawWithCourier);
        const roundOff = roundedGrandTotal - rawWithCourier;

        document.getElementById('subtotal').textContent = fmt(subtotal);
        document.getElementById('discount_total').textContent = fmt(discountTotal);
        document.getElementById('taxable_total').textContent = fmt(taxableTotal);
        document.getElementById('tax_total').textContent = fmt(taxTotal);
        document.getElementById('round_off').textContent = fmt(roundOff);
        document.getElementById('grand_total').textContent = fmt(roundedGrandTotal);
      }

      function addRow() {
        const tbody = document.querySelector('#items-table tbody');
        const row = document.createElement('tr');

        row.innerHTML = `
          <td class="row-no row-number">${tbody.querySelectorAll('tr').length + 1}</td>
          <td class="cell-pad">
            <div class="item-title-wrap">
              <select name="items[${rowIndex}][product_id]" class="form-select product-select mb-2">
                <option value="">Select Product</option>
                <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                  <option value="<?php echo e($product->id); ?>" data-name="<?php echo e($product->name); ?>" data-price="<?php echo e($product->sales_price ?? 0); ?>" data-dealer-price="<?php echo e($product->dealer_price ?? 0); ?>" data-reseller-price="<?php echo e($product->reseller_price ?? 0); ?>" data-price15="<?php echo e($product->price_15 ?? 0); ?>" data-price20="<?php echo e($product->price_20 ?? 0); ?>" data-price25="<?php echo e($product->price_25 ?? 0); ?>" data-price30="<?php echo e($product->price_30 ?? 0); ?>" data-price40="<?php echo e($product->price_40 ?? 0); ?>" data-price50="<?php echo e($product->price_50 ?? 0); ?>" data-price55="<?php echo e($product->price_55 ?? 0); ?>" data-invoice-group="<?php echo e($product->invoice_group ?? 'professional'); ?>" data-serialized="<?php echo e($product->is_serialized ? 1 : 0); ?>" data-tax="<?php echo e($product->tax_percent ?? 0); ?>" data-hsn="<?php echo e($product->hsn_sac_code ?? ''); ?>" data-model="<?php echo e($product->model_no ?? ''); ?>">
                    <?php echo e($product->name); ?>

                  </option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
              </select>
              <input type="hidden" name="items[${rowIndex}][item_name]" class="item-name" value="">
              <div class="item-meta-grid">
                <div><div class="meta-label">HSN</div><input type="text" name="items[${rowIndex}][hsn_code]" class="form-control hsn-code" placeholder="HSN"></div>
                <div><div class="meta-label">Model No</div><input type="text" name="items[${rowIndex}][model_number]" class="form-control model-number" placeholder="Model No"></div>
              </div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <input type="number" step="1" min="1" name="items[${rowIndex}][qty]" class="form-control qty" value="1" required>
              <span class="unit-badge">PCS</span>
            </div>
            <div class="mt-2">
              <small class="text-muted">Price Type</small>
              <select name="items[${rowIndex}][price_type]" class="form-select price-type mb-2">
                <option value="mrp" selected>MRP</option><option value="listing_price">Listing Price</option>
                <option value="dealer_price">Dealer Price</option><option value="reseller_price">Reseller Price</option>
              </select>
              <small class="text-muted">(<?php echo e($currencySymbol); ?>) Price</small>
              <input type="number" step="0.01" min="0" name="items[${rowIndex}][unit_price]" class="form-control unit-price" value="0.00" readonly>
            </div>
          </td>
          <td class="cell-pad">
            <input type="number" step="0.01" min="0" max="99" name="items[${rowIndex}][discount_percent]" class="form-control discount-percent" value="0" placeholder="%">
            <div class="mt-2">
              <small class="text-muted">Taxable Value</small>
              <input type="number" step="1" min="0" name="items[${rowIndex}][taxable_value]" class="form-control taxable-value" value="0" readonly>
            </div>
          </td>
          <td class="cell-pad">
            <div class="stack-field">
              <input type="hidden" name="items[${rowIndex}][tax_type]" class="tax-type" value="${currentTaxLabel()}">
              <input type="number" step="0.01" min="0" max="100" name="items[${rowIndex}][tax_percent]" class="form-control tax-percent" value="0" placeholder="Tax %">
              <div class="tax-note">Tax Amt: <span class="tax-amount-display">0</span></div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <span class="amount-prefix"><?php echo e($currencySymbol); ?></span>
              <input type="text" class="form-control line-total" value="0.00" readonly>
            </div>
          </td>
          <td class="cell-pad text-center">
            <button type="button" class="action-btn action-btn-remove remove-row" title="Remove"><i class="icon-base ti tabler-trash"></i></button>
          </td>
        `;

        tbody.appendChild(row);
        rowIndex++;
        renumberRows();
      }

      document.getElementById('add-row').addEventListener('click', addRow);
      document.getElementById('add-row-bottom').addEventListener('click', addRow);

      document.addEventListener('change', function(e) {
        if (e.target.classList.contains('product-select')) {
          const row = e.target.closest('tr');
          const opt = e.target.selectedOptions[0];
          row.querySelector('.item-name').value = opt.dataset.name || '';
          row.querySelector('.unit-price').value = fmt(selectedPrice(opt, row));
          row.querySelector('.tax-percent').value = fmt(opt.dataset.tax || 0);
          row.querySelector('.hsn-code').value = opt.dataset.hsn || '';
          row.querySelector('.model-number').value = opt.dataset.model || '';
          recalcRow(row, 'discount');
        }
      });

      document.addEventListener('input', function(e) {
        if (e.target.id === 'courier_charge') {
          calculateTotals();
          return;
        }

        const row = e.target.closest('tr');
        if (!row) return;
        if (['qty', 'unit-price', 'discount-percent', 'tax-percent'].some(cls => e.target.classList.contains(
            cls))) {
          recalcRow(row, 'discount');
        }
        if (e.target.classList.contains('taxable-value')) {
          recalcRow(row, 'taxable');
        }
      });

      document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-row')) {
          const rows = document.querySelectorAll('#items-table tbody tr');
          if (rows.length > 1) {
            e.target.closest('tr').remove();
            renumberRows();
            calculateTotals();
          }
        }
      });

      form.addEventListener('submit', function(e) {
        e.preventDefault();
        Swal.fire({
          title: 'Are you sure?',
          text: 'You want to save this proforma invoice.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Yes, save it!',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          customClass: {
            confirmButton: 'btn btn-primary me-2',
            cancelButton: 'btn btn-label-secondary'
          },
          buttonsStyling: false
        }).then((result) => {
          if (result.isConfirmed) form.submit();
        });
      });

      document.querySelectorAll('#items-table tbody tr').forEach(row => recalcRow(row, 'discount'));
    });
  </script>
  <script>
    window.__invoiceFormData = {
      products: <?php echo json_encode($branchProductsJson ?? [], 15, 512) ?>,
      items: <?php echo json_encode(array_values($prefillItems ?? []), 15, 512) ?>,
    };

    function bootProformaForm() {
      if (window.__proformaFormBooted) return;
      const form = document.getElementById('proformaForm');
      const tbody = document.querySelector('#items-table tbody');
      if (!form || !tbody) return;
      window.__proformaFormBooted = true;
      const branchSelect = document.getElementById('branch_id');
      const taxSelect = document.getElementById('tax_label');
      const courierInput = document.getElementById('courier_charge');
      const customerLookupUrl = <?php echo json_encode(route($rolePrefix . '.invoices.customer-lookup', $routeParams), 512) ?>;
      const paymentModeSelect = form.querySelector('[name="payment_mode"]');
      const paidAmountInput = form.querySelector('[name="paid_amount"]');

      let rowIndex = tbody.querySelectorAll('tr').length;
      let restoring = false;
      let branchProducts = [];
      let initialItems = [];
      try {
        branchProducts = Array.isArray(window.__invoiceFormData?.products)
          ? window.__invoiceFormData.products
          : JSON.parse(document.getElementById('invoice-branch-products')?.textContent || '[]');
      } catch (error) {
        branchProducts = [];
      }
      try {
        initialItems = Array.isArray(window.__invoiceFormData?.items)
          ? window.__invoiceFormData.items
          : JSON.parse(document.getElementById('invoice-initial-items')?.textContent || '[]');
      } catch (error) {
        initialItems = [];
      }
      if (!Array.isArray(branchProducts)) branchProducts = Object.values(branchProducts || {});
      if (!Array.isArray(initialItems)) initialItems = Object.values(initialItems || {});
      const hasInitialItems = initialItems.length > 0;
      let isConfirmingSubmit = false;
      let isSubmitting = false;

      const num = value => {
        const parsed = parseFloat(String(value ?? '').replace(/,/g, ''));
        return Number.isNaN(parsed) ? 0 : parsed;
      };
      const qtyVal = value => {
        const parsed = parseInt(value, 10);
        return Number.isNaN(parsed) || parsed < 1 ? 1 : parsed;
      };
      const round2 = value => Math.round((num(value) + Number.EPSILON) * 100) / 100;
      const money = value => round2(value).toFixed(2).replace(/\.00$/, '');
      const isCreditMode = () => String(paymentModeSelect?.value || '').toUpperCase() === 'CREDIT';
      const receivedAmount = () => {
        return Math.max(0, num(String(paidAmountInput?.value ?? '').replace(/[^0-9.-]/g, '')));
      };
      const normalizePaymentSubmission = () => {
        const amount = receivedAmount();
        const creditConfirmation = document.getElementById('confirm_credit_invoice');

        if (amount > 0 && creditConfirmation) creditConfirmation.value = '0';
        if (paidAmountInput) paidAmountInput.value = isCreditMode() ? '0.00' : money(amount);

        return amount;
      };
      const percentVal = (value, max = 100) => Math.min(Math.max(num(value), 0), max);
      const currentTaxLabel = () => taxSelect?.value || 'IGST';
      const selectedPartyType = () => document.querySelector('.dealer-id')?.selectedOptions?.[0]?.dataset?.partyType || '';
      let customerAllottedPriceType = '';
      const itemsTable = document.getElementById('items-table');
      const defaultPriceType = () => PosInvoicePricing.defaultPriceType(selectedPartyType(), customerAllottedPriceType);
      const applyDefaultPriceType = row => {
        const select = row?.querySelector('.price-type');
        if (select) select.value = defaultPriceType();
      };
      const applyProductPricing = (row, option, resetCustomerDiscount = true) => {
        PosInvoicePricing.applyToRow(row, option, {
          partyType: selectedPartyType(),
          customerAllottedPriceType,
          resetCustomerDiscount,
          preserveCustomTaxable: String(row?.dataset?.customTaxable || '') === '1',
        });
        PosInvoicePricing.syncLineDiscountVisibility(itemsTable);
      };
      const rowQty = (row) => qtyVal(row?.querySelector('.qty')?.value);
      const rememberRowQty = (row, qty = null) => {
        if (!row) return;
        row.dataset.lastQty = String(qty ?? rowQty(row));
      };
      const markCustomTaxable = (row, enabled = true) => {
        if (!row) return;
        if (enabled) row.dataset.customTaxable = '1';
        else delete row.dataset.customTaxable;
      };
      const hasManualFinalTotal = (row) => {
        const value = row?.querySelector('.final-total')?.value;
        return value !== undefined && value !== null && String(value).trim() !== '' && num(value) > 0;
      };
      const scaleMoneyByQty = (value, oldQty, newQty) => {
        const fromQty = Math.max(1, qtyVal(oldQty));
        const toQty = Math.max(1, qtyVal(newQty));
        return round2((num(value) / fromQty) * toQty);
      };
      const selectedPrice = (option, row = null) => {
        const priceType = row?.querySelector('.price-type')?.value || 'listing_price';
        const product = branchProducts.find(item => String(item.id) === String(option?.value));
        const prices = product ? {
          mrp: product.mrp,
          listing_price: product.listing_price ?? product.sales_price,
          dealer_price: product.dealer_price,
          reseller_price: product.reseller_price,
          price_15: product.price_15,
          price_20: product.price_20,
          price_25: product.price_25,
          price_30: product.price_30,
          price_40: product.price_40,
          price_50: product.price_50,
          price_55: product.price_55,
        } : {
          mrp: option?.dataset?.mrp,
          listing_price: option?.dataset?.listingPrice ?? option?.dataset?.price,
          dealer_price: option?.dataset?.dealerPrice,
          reseller_price: option?.dataset?.resellerPrice,
          price_15: option?.dataset?.price15,
          price_20: option?.dataset?.price20,
          price_25: option?.dataset?.price25,
          price_30: option?.dataset?.price30,
          price_40: option?.dataset?.price40,
          price_50: option?.dataset?.price50,
          price_55: option?.dataset?.price55,
        };

        return num(prices[priceType] ?? 0);
      };
      const isTamilNaduState = state => {
        const value = String(state || '').trim().toUpperCase().replace(/\s+/g, ' ');
        return value === 'TN' || value === 'TAMILNADU' || value.includes('TAMIL NADU');
      };

      function fillInput(name, value) {
        const input = form.querySelector(`[name="${name}"]`);
        if (input && value !== undefined && value !== null && value !== '') input.value = value;
      }

      async function lookupCustomerByPhone() {
        const phone = String(form.querySelector('[name="customer_phone"]')?.value || '').trim();
        if (!phone) return;

        const response = await fetch(`${customerLookupUrl}?phone=${encodeURIComponent(phone)}`, {
          headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        });

        if (!response.ok) return;

        const data = await response.json();
        if (!data?.found || !data.customer) return;

        const customer = data.customer;
        fillInput('customer_id', customer.id);
        fillInput('customer_name', customer.company_name || customer.name);
        fillInput('customer_email', customer.email);
        fillInput('customer_gstin', customer.gstin);
        fillInput('customer_pan', customer.pan);
        fillInput('customer_state', customer.state);
        fillInput('billing_address', customer.billing_address);
        fillInput('shipping_address', customer.shipping_address);
        fillInput('sales_person_name', customer.sales_person_name);
        fillInput('marketing_person_name', customer.marketing_person_name);
        if (!selectedPartyType()) {
          customerAllottedPriceType = customer.allotted_price_type || '';
          tbody.querySelectorAll('tr').forEach(row => {
            applyDefaultPriceType(row);
            const option = row.querySelector('.product-select')?.selectedOptions?.[0];
            if (option?.value) fillRowFromSelectedProduct(row, option);
          });
        }
        form.querySelector('[name="customer_state"]')?.dispatchEvent(new Event('change', { bubbles: true }));
      }

      function lockSubmitButtons() {
        form.querySelectorAll('button[type="submit"]').forEach(button => {
          button.disabled = true;
          button.dataset.originalText = button.dataset.originalText || button.innerHTML;
          button.innerHTML = 'Saving...';
        });
      }

      function syncRowFieldNames() {
        const fields = {
          '.product-select': 'product_id',
          '.item-name': 'item_name',
          '.hsn-code': 'hsn_code',
          '.model-number': 'model_number',
          '.lead-time': 'lead_time',
          '.serial-numbers': 'serial_numbers',
          '.unit-name': 'unit_name',
          '.price-type': 'price_type',
          '.qty': 'qty',
          '.unit-price': 'unit_price',
          '.discount-percent': 'discount_percent',
          '.discount-amount': 'discount_amount',
          '.taxable-value': 'taxable_value',
          '.final-total': 'final_total',
          '.tax-type': 'tax_type',
          '.tax-percent': 'tax_percent'
        };

        tbody.querySelectorAll('tr').forEach((row, index) => {
          Object.entries(fields).forEach(([selector, field]) => {
            const input = row.querySelector(selector);
            if (input) input.name = `items[${index}][${field}]`;
          });
        });

        rowIndex = tbody.querySelectorAll('tr').length;
      }

      function renumberRows() {
        tbody.querySelectorAll('tr').forEach((row, index) => {
          const numberCell = row.querySelector('.row-number');
          if (numberCell) numberCell.textContent = index + 1;
        });
      }

      function escapeHtml(text) {
        const node = document.createElement('div');
        node.innerText = text ?? '';
        return node.innerHTML;
      }

      function renderProductOptions(select, selectedId = '') {
        if (!select) return;

        let html = '<option value="">Select Product</option>';
        branchProducts.forEach(product => {
          html += `
            <option value="${product.id}"
              data-name="${escapeHtml(product.name || '')}"
              data-mrp="${product.mrp || 0}"
              data-listing-price="${product.listing_price || product.sales_price || 0}"
              data-price="${product.listing_price || product.sales_price || 0}"
              data-dealer-price="${product.dealer_price || 0}"
              data-reseller-price="${product.reseller_price || 0}"
              data-price15="${product.price_15 || 0}" data-price20="${product.price_20 || 0}" data-price25="${product.price_25 || 0}" data-price30="${product.price_30 || 0}" data-price40="${product.price_40 || 0}"
              data-price50="${product.price_50 || 0}" data-price55="${product.price_55 || 0}"
              data-invoice-group="${escapeHtml(product.invoice_group || 'professional')}" data-serialized="${product.is_serialized ? '1' : '0'}"
              data-tax="${product.tax_percent || 0}"
              data-hsn="${escapeHtml(product.hsn_sac_code || '')}"
              data-model="${escapeHtml(product.model_no || '')}"
              data-unit="${escapeHtml(product.unit_name || 'PCS')}"
              data-stock="${product.current_stock || 0}"
              ${String(selectedId) === String(product.id) ? 'selected' : ''}>
              ${escapeHtml(product.name || '')}
            </option>
          `;
        });

        if (selectedId && !branchProducts.some(product => String(product.id) === String(selectedId))) {
          html += `<option value="${escapeHtml(String(selectedId))}" selected>${escapeHtml(select.dataset.savedName || 'Saved product')}</option>`;
        }

        select.innerHTML = html;

        if (selectedId) {
          select.value = String(selectedId);
        }
      }

      function fillAllProductSelects() {
        tbody.querySelectorAll('.product-select').forEach(select => {
          renderProductOptions(select, select.value || '');
        });
      }

      function setUnitDetails(row, unitName = 'PCS') {
        const resolvedUnit = unitName || 'PCS';
        const unitInput = row.querySelector('.unit-name');
        const unitBadge = row.querySelector('.unit-badge');
        if (unitInput) unitInput.value = resolvedUnit;
        if (unitBadge) unitBadge.textContent = resolvedUnit;
      }

      function stockBadgeClass(qty) {
        if (qty <= 0) return 'stock-badge stock-display out-stock';
        if (qty <= 5) return 'stock-badge stock-display low-stock';
        return 'stock-badge stock-display';
      }

      function updateStockDisplay(row, stockQty) {
        const badge = row.querySelector('.stock-display');
        if (!badge) return;

        const qty = num(stockQty);
        badge.className = stockBadgeClass(qty);
        badge.textContent = `Stock: ${Math.round(qty)}`;
        const option = row.querySelector('.product-select')?.selectedOptions?.[0];
        updateInvoiceGroupDisplay(row, option?.value ? (option.dataset?.invoiceGroup || '') : '');
      }

      function invoiceGroupLabel(group) {
        const value = String(group || '').trim().toLowerCase();
        if (value === 'domestic') return 'Domestic';
        if (value === 'professional') return 'Professional';
        return '';
      }

      function updateInvoiceGroupDisplay(row, group) {
        const badge = row.querySelector('.invoice-group-display');
        if (!badge) return;

        const label = invoiceGroupLabel(group);
        badge.textContent = label;
        badge.className = 'invoice-group-badge invoice-group-display ' + (
          label === 'Domestic' ? 'is-domestic' : label === 'Professional' ? 'is-professional' : 'd-none'
        );
      }

      function setTaxNote(row, taxPercent, taxAmount) {
        const label = currentTaxLabel() === 'GST' ? 'GST' : 'IGST';
        const note = row.querySelector('.tax-note');
        if (note) note.textContent = `${label}: ${money(taxPercent)}% | ${money(taxAmount)}`;
      }

      function setFieldValue(input, value) {
        if (!input || document.activeElement === input) return;
        input.value = value;
      }

      function setComputedRowValues(row, values) {
        row.dataset.lineAmount = money(values.amount);
        row.dataset.discountAmount = money(values.discountAmount);
        row.dataset.taxableValue = money(values.taxableValue);
        row.dataset.taxAmount = money(values.taxAmount);
        row.dataset.lineTotal = money(values.lineTotal);
      }

      function taxValuesForRow(row, netAmount, taxPercent) {
        const group = String(row.dataset.invoiceGroup || row.querySelector('.product-select')?.selectedOptions?.[0]?.dataset?.invoiceGroup || 'professional').toLowerCase();
        if (group === 'domestic') {
          const taxableValue = taxPercent > 0
            ? round2((netAmount * 100) / (100 + taxPercent))
            : round2(netAmount);
          return {
            taxableValue,
            taxAmount: round2(Math.max(0, netAmount - taxableValue)),
            lineTotal: round2(netAmount),
          };
        }

        const taxableValue = round2(netAmount);
        const taxAmount = round2((taxableValue * taxPercent) / 100);
        return { taxableValue, taxAmount, lineTotal: round2(taxableValue + taxAmount) };
      }

      function fillRowFromSelectedProduct(row, option) {
        row.querySelector('.item-name').value = option?.dataset?.name || '';
        applyProductPricing(row, option);
        row.querySelector('.tax-percent').value = Number(option?.dataset?.tax || 0);
        row.querySelector('.hsn-code').value = option?.dataset?.hsn || '';
        row.querySelector('.model-number').value = option?.dataset?.model || '';
        setUnitDetails(row, option?.dataset?.unit || 'PCS');
        updateStockDisplay(row, option?.dataset?.stock || 0);
        markCustomTaxable(row, false);
        const finalTotalInput = row.querySelector('.final-total');
        if (finalTotalInput) finalTotalInput.value = '';
        rememberRowQty(row);
        recalcRow(row, 'taxable');
      }

      function restoreRecalcSource(item) {
        if (num(item?.taxable_value) > 0) {
          return 'taxable';
        }
        if (num(item?.discount_amount) > 0) {
          return 'discount_amount';
        }

        return 'percent';
      }

      function resolveSavedProductId(item) {
        if (item?.product_id) return item.product_id;
        const product = findProductByModel(item?.model_number);
        return product?.id || '';
      }

      function applyItemToRow(row, item) {
        const select = row.querySelector('.product-select');
        const productId = resolveSavedProductId(item);
        renderProductOptions(select, productId);
        if (select && productId) select.value = String(productId);

        const option = select?.selectedOptions?.[0];
        if (row.querySelector('.item-name')) row.querySelector('.item-name').value = item.item_name || option?.dataset?.name || '';
        if (row.querySelector('.hsn-code')) row.querySelector('.hsn-code').value = item.hsn_code || option?.dataset?.hsn || '';
        if (row.querySelector('.model-number')) row.querySelector('.model-number').value = item.model_number || option?.dataset?.model || '';
        if (row.querySelector('.lead-time')) row.querySelector('.lead-time').value = item.lead_time ?? '';
        if (row.querySelector('.serial-numbers')) row.querySelector('.serial-numbers').value = item.serial_numbers || '';
        if (row.querySelector('.qty')) row.querySelector('.qty').value = item.qty || 1;
        if (row.querySelector('.price-type')) row.querySelector('.price-type').value = item.price_type || defaultPriceType();
        if (row.querySelector('.unit-price')) row.querySelector('.unit-price').value = money(item.unit_price ?? item.rate ?? 0);
        if (row.querySelector('.discount-percent')) row.querySelector('.discount-percent').value = money(item.discount_percent ?? 0);
        if (row.querySelector('.discount-amount')) row.querySelector('.discount-amount').value = money(item.discount_amount ?? 0);
        if (row.querySelector('.taxable-value')) row.querySelector('.taxable-value').value = money(item.taxable_value ?? 0);
        if (row.querySelector('.tax-type')) row.querySelector('.tax-type').value = item.tax_type || currentTaxLabel();
        if (row.querySelector('.tax-percent')) row.querySelector('.tax-percent').value = money(item.tax_percent ?? option?.dataset?.tax ?? 0);
        const finalTotalInput = row.querySelector('.final-total');
        if (finalTotalInput) {
          const finalTotal = item.final_total;
          finalTotalInput.value = (finalTotal !== undefined && finalTotal !== null && String(finalTotal).trim() !== '' && num(finalTotal) > 0)
            ? money(finalTotal)
            : '';
        }

        setUnitDetails(row, item.unit_name || option?.dataset?.unit || 'PCS');
        updateStockDisplay(row, option?.dataset?.stock || 0);
        rememberRowQty(row, item.qty || 1);
        if (num(item.taxable_value) > 0 || num(item.final_total) > 0) {
          markCustomTaxable(row, true);
        }
        recalcRow(row, restoreRecalcSource(item));
      }

      function applyInitialItems() {
        if (!hasInitialItems) return;

        while (tbody.querySelectorAll('tr').length < initialItems.length) {
          addRow();
        }

        tbody.querySelectorAll('tr').forEach((row, index) => {
          const item = initialItems[index];
          if (item) applyItemToRow(row, item);
        });

        syncRowFieldNames();
        renumberRows();
        calculateTotals();
      }

      function findProductByModel(modelNumber) {
        const normalized = String(modelNumber || '').trim().toUpperCase();
        if (!normalized) return null;

        return branchProducts.find(product => String(product.model_no || '').trim().toUpperCase() === normalized) || null;
      }

      function fillRowFromModel(row) {
        const product = findProductByModel(row.querySelector('.model-number')?.value);
        if (!product) return;

        const select = row.querySelector('.product-select');
        renderProductOptions(select, product.id);
        fillRowFromSelectedProduct(row, select?.selectedOptions?.[0]);
      }

      async function loadBranchProducts(branchId) {
        if (!branchId) {
          branchProducts = [];
          fillAllProductSelects();
          return;
        }

        const response = await fetch(`<?php echo e(route($rolePrefix . '.invoices.branch-products', $rolePrefix === 'admin' ? [] : ['branch' => request()->route('branch') ?: ($selectedBranchId ?? null)])); ?>?branch_id=${branchId}`, {
          method: 'GET',
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        });

        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();
        branchProducts = Array.isArray(data) ? data : [];
        fillAllProductSelects();
        tbody.querySelectorAll('tr').forEach(row => {
          const select = row.querySelector('.product-select');
          updateStockDisplay(row, select?.selectedOptions?.[0]?.dataset?.stock || 0);
        });
      }

      function recalcFromPercent(row) {
        const qtyInput = row.querySelector('.qty');
        const discountPercentInput = row.querySelector('.discount-percent');
        const discountAmountInput = row.querySelector('.discount-amount');
        const taxableValueInput = row.querySelector('.taxable-value');
        const taxPercentInput = row.querySelector('.tax-percent');
        const lineTotalInput = row.querySelector('.line-total');

        const qty = qtyVal(qtyInput?.value);
        const rate = round2(row.querySelector('.unit-price')?.value);
        const amount = round2(qty * rate);
        const discountPercent = percentVal(discountPercentInput?.value, 99);
        const discountAmount = Math.min(amount, round2((amount * discountPercent) / 100));
        const netAmount = round2(Math.max(0, amount - discountAmount));
        const taxPercent = percentVal(taxPercentInput?.value, 100);
        const { taxableValue, taxAmount, lineTotal } = taxValuesForRow(row, netAmount, taxPercent);

        setComputedRowValues(row, {
          amount,
          discountAmount,
          taxableValue,
          taxAmount,
          lineTotal,
        });
        setFieldValue(qtyInput, qty);
        setFieldValue(discountPercentInput, money(discountPercent));
        setFieldValue(discountAmountInput, money(discountAmount));
        setFieldValue(taxableValueInput, money(taxableValue));
        setFieldValue(taxPercentInput, money(taxPercent));
        setTaxNote(row, taxPercent, taxAmount);
        if (lineTotalInput) lineTotalInput.value = money(lineTotal);
      }

      function recalcFromDiscountAmount(row) {
        const qtyInput = row.querySelector('.qty');
        const discountPercentInput = row.querySelector('.discount-percent');
        const discountAmountInput = row.querySelector('.discount-amount');
        const taxableValueInput = row.querySelector('.taxable-value');
        const taxPercentInput = row.querySelector('.tax-percent');
        const lineTotalInput = row.querySelector('.line-total');

        const qty = qtyVal(qtyInput?.value);
        const rate = round2(row.querySelector('.unit-price')?.value);
        const amount = round2(qty * rate);
        let discountAmount = round2(discountAmountInput?.value);
        if (discountAmount > amount) discountAmount = amount;

        const discountPercent = amount > 0 ? round2((discountAmount / amount) * 100) : 0;
        const netAmount = round2(Math.max(0, amount - discountAmount));
        const taxPercent = percentVal(taxPercentInput?.value, 100);
        const { taxableValue, taxAmount, lineTotal } = taxValuesForRow(row, netAmount, taxPercent);

        setComputedRowValues(row, {
          amount,
          discountAmount,
          taxableValue,
          taxAmount,
          lineTotal,
        });
        setFieldValue(qtyInput, qty);
        setFieldValue(discountPercentInput, money(discountPercent));
        setFieldValue(discountAmountInput, money(discountAmount));
        setFieldValue(taxableValueInput, money(taxableValue));
        setFieldValue(taxPercentInput, money(taxPercent));
        setTaxNote(row, taxPercent, taxAmount);
        if (lineTotalInput) lineTotalInput.value = money(lineTotal);
      }

      function recalcFromTaxable(row) {
        recalcFromPercent(row);
      }

      function recalcRow(row, source = 'percent') {
        if (source === 'discount_amount') {
          recalcFromDiscountAmount(row);
        } else if (source === 'taxable') {
          recalcFromTaxable(row);
        } else if (source === 'final') {
          applyFinalTotal(row);
          return;
        } else {
          recalcFromPercent(row);
        }

        calculateTotals();
      }

      function applyFinalTotal(row) {
        const finalInput = row.querySelector('.final-total');
        if (!hasManualFinalTotal(row)) return false;

        const qty = rowQty(row);
        const rate = round2(row.querySelector('.unit-price')?.value);
        const amount = round2(qty * rate);
        const taxPercent = percentVal(row.querySelector('.tax-percent')?.value, 100);
        const enteredFinal = round2(finalInput.value);
        const group = String(row.dataset.invoiceGroup || row.querySelector('.product-select')?.selectedOptions?.[0]?.dataset?.invoiceGroup || 'professional').toLowerCase();
        const maximumFinal = group === 'domestic'
          ? amount
          : round2(amount + (amount * taxPercent / 100));
        const finalTotal = amount > 0 ? Math.min(enteredFinal, maximumFinal) : enteredFinal;
        const netAmount = group === 'domestic'
          ? finalTotal
          : round2(finalTotal / (1 + taxPercent / 100));
        const { taxableValue, taxAmount, lineTotal } = taxValuesForRow(row, netAmount, taxPercent);
        const discountAmount = round2(Math.max(0, amount - netAmount));
        let discountPercent = amount > 0 ? round2((discountAmount / amount) * 100) : 0;
        if (discountPercent > 99) discountPercent = 99;

        markCustomTaxable(row, true);
        setComputedRowValues(row, {
          amount,
          discountAmount,
          taxableValue,
          taxAmount,
          lineTotal,
        });
        setFieldValue(row.querySelector('.qty'), qty);
        setFieldValue(row.querySelector('.discount-percent'), money(discountPercent));
        setFieldValue(row.querySelector('.discount-amount'), money(discountAmount));
        setFieldValue(row.querySelector('.taxable-value'), money(taxableValue));
        if (finalInput && document.activeElement !== finalInput) {
          finalInput.value = money(enteredFinal);
        }
        setTaxNote(row, taxPercent, taxAmount);
        const lineTotalInput = row.querySelector('.line-total');
        if (lineTotalInput) lineTotalInput.value = money(lineTotal);
        calculateTotals();
        return true;
      }

      function applyQtyChange(row) {
        const qtyInput = row.querySelector('.qty');
        const newQty = qtyVal(qtyInput?.value);
        setFieldValue(qtyInput, newQty);
        rememberRowQty(row, newQty);
        recalcRow(row, 'percent');
      }

      function calculateTotals() {
        let subtotal = 0;
        let discountTotal = 0;
        let taxableTotal = 0;
        let taxTotal = 0;
        let rawGrandTotal = 0;

        tbody.querySelectorAll('tr').forEach(row => {
          const qty = qtyVal(row.querySelector('.qty')?.value);
          const rate = round2(row.querySelector('.unit-price')?.value);
          const amount = round2(row.dataset.lineAmount ?? (qty * rate));
          const discountAmount = round2(row.dataset.discountAmount ?? row.querySelector('.discount-amount')?.value);
          const taxableValue = round2(row.dataset.taxableValue ?? row.querySelector('.taxable-value')?.value);
          const taxAmount = round2(row.dataset.taxAmount ?? 0);
          const lineTotal = round2(row.dataset.lineTotal ?? (taxableValue + taxAmount));

          subtotal = round2(subtotal + amount);
          discountTotal = round2(discountTotal + discountAmount);
          taxableTotal = round2(taxableTotal + taxableValue);
          taxTotal = round2(taxTotal + taxAmount);
          rawGrandTotal = round2(rawGrandTotal + lineTotal);
        });

        const courierCharge = Math.max(0, round2(courierInput?.value || 0));
        const installationCharge = Math.max(0, round2(document.getElementById('installation_charge')?.value || 0));
        const transportCharge = Math.max(0, round2(document.getElementById('transport_charge')?.value || 0));
        const freightCharge = Math.max(0, round2(document.getElementById('freight_charge')?.value || 0));
        const packingCharge = Math.max(0, round2(document.getElementById('packing_charge')?.value || 0));
        const woodenPackingCharge = Math.max(0, round2(document.getElementById('wooden_packing_charge')?.value || 0));
        const chargesTotal = round2(courierCharge + installationCharge + transportCharge + freightCharge + packingCharge + woodenPackingCharge);
        const chargesTax = round2(chargesTotal * 0.18);
        const cashDiscount = Math.min(rawGrandTotal, Math.max(0, round2(document.getElementById('cash_discount')?.value || 0)));
        rawGrandTotal = round2(rawGrandTotal - cashDiscount);
        const rawWithCharges = round2(rawGrandTotal + chargesTotal + chargesTax);
        const roundedGrandTotal = Math.round(rawWithCharges);
        const roundOff = roundedGrandTotal - rawWithCharges;

        document.getElementById('subtotal').textContent = money(subtotal);
        document.getElementById('discount_total').textContent = money(discountTotal);
        document.getElementById('taxable_total').textContent = money(taxableTotal);
        document.getElementById('tax_total').textContent = money(taxTotal + chargesTax);
        document.getElementById('round_off').textContent = money(roundOff);
        document.getElementById('grand_total').textContent = money(roundedGrandTotal);
        const received = Math.max(0, num(form.querySelector('[name="paid_amount"]')?.value || 0));
        document.getElementById('received_total').textContent = money(received);
        document.getElementById('balance_total').textContent = money(Math.max(0, roundedGrandTotal - received));
      }

      function syncDocumentLeadTime() {
        const leadTimeInput = form.querySelector('[name="lead_time"]');
        if (!leadTimeInput || String(leadTimeInput.value || '').trim() !== '') return;

        const itemLeadTime = Array.from(tbody.querySelectorAll('.lead-time'))
          .map(input => String(input.value || '').trim())
          .find(value => value !== '');

        if (itemLeadTime) leadTimeInput.value = itemLeadTime;
      }

      function keepItemLeadTimesIndependent() {
        tbody.querySelectorAll('tr').forEach(row => {
          const input = row.querySelector('.lead-time');
          if (!input) return;
          input.autocomplete = 'off';
        });
      }

      function collectItemsPayload() {
        return Array.from(tbody.querySelectorAll('tr')).map(row => ({
          product_id: row.querySelector('.product-select')?.value || '',
          item_name: row.querySelector('.item-name')?.value || row.querySelector('.product-select')?.selectedOptions?.[0]?.dataset?.name || '',
          hsn_code: row.querySelector('.hsn-code')?.value || '',
          model_number: row.querySelector('.model-number')?.value || '',
          lead_time: row.querySelector('.lead-time')?.value || '',
          serial_numbers: row.querySelector('.serial-numbers')?.value || '',
          unit_name: row.querySelector('.unit-name')?.value || 'PCS',
          price_type: row.querySelector('.price-type')?.value || 'listing_price',
          qty: row.querySelector('.qty')?.value || 1,
          unit_price: row.querySelector('.unit-price')?.value || 0,
          discount_percent: row.querySelector('.discount-percent')?.value || 0,
          discount_amount: row.querySelector('.discount-amount')?.value || row.dataset.discountAmount || 0,
          taxable_value: row.querySelector('.taxable-value')?.value || row.dataset.taxableValue || 0,
          final_total: row.querySelector('.final-total')?.value || '',
          tax_type: row.querySelector('.tax-type')?.value || currentTaxLabel(),
          tax_percent: row.querySelector('.tax-percent')?.value || 0,
        })).filter(item =>
          String(item.item_name || '').trim() !== '' ||
          Number(item.product_id || 0) > 0 ||
          String(item.model_number || '').trim() !== ''
        );
      }

      function prepareItemsPayload() {
        syncRowFieldNames();
        tbody.querySelectorAll('tr').forEach(row => recalcRow(row, restoreRecalcSource({
          discount_percent: row.querySelector('.discount-percent')?.value,
          discount_amount: row.querySelector('.discount-amount')?.value,
          taxable_value: row.querySelector('.taxable-value')?.value,
        })));
        const items = collectItemsPayload();
        const payloadInput = document.getElementById('items_payload');
        if (payloadInput) payloadInput.value = JSON.stringify(items);
        return items;
      }

      function clearRow(row) {
        const select = row.querySelector('.product-select');
        if (select) select.value = '';
        row.querySelector('.item-name').value = '';
        row.querySelector('.qty').value = 1;
        row.querySelector('.unit-price').value = 0;
        row.querySelector('.discount-percent').value = 0;
        row.querySelector('.discount-amount').value = 0;
        row.querySelector('.taxable-value').value = 0;
        row.querySelector('.tax-percent').value = 0;
        row.querySelector('.hsn-code').value = '';
        row.querySelector('.model-number').value = '';
        row.querySelector('.lead-time').value = '';
        setUnitDetails(row, 'PCS');
        updateStockDisplay(row, 0);
        recalcRow(row, 'percent');
      }

      function addRow() {
        const row = document.createElement('tr');
        row.innerHTML = `
          <td class="row-no row-number">${tbody.querySelectorAll('tr').length + 1}</td>
          <td class="cell-pad">
            <div class="item-title-wrap">
              <select name="items[${rowIndex}][product_id]" class="form-select product-select mb-2">
                <option value="">Select Product</option>
              </select>
              <input type="hidden" name="items[${rowIndex}][item_name]" class="item-name" value="">
              <div class="item-badges">
                <div class="stock-badge stock-display">Stock: 0</div>
                <div class="invoice-group-badge invoice-group-display d-none"></div>
              </div>
              <div class="item-meta-grid">
                <div><div class="meta-label">HSN</div><input type="text" name="items[${rowIndex}][hsn_code]" class="form-control hsn-code" placeholder="HSN"></div>
                <div><div class="meta-label">Model No</div><input type="text" name="items[${rowIndex}][model_number]" class="form-control model-number" placeholder="Model No"></div>
                <div><div class="meta-label">Lead Time (Days)</div><input type="text" name="items[${rowIndex}][lead_time]" class="form-control lead-time" placeholder="Ex: 7 days" autocomplete="off"></div>
                <div><div class="meta-label">Serial Number(s)</div><input type="text" name="items[${rowIndex}][serial_numbers]" class="form-control serial-numbers" placeholder="Required if serialized"></div>
              </div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <input type="hidden" name="items[${rowIndex}][unit_name]" class="unit-name" value="PCS">
              <input type="number" step="1" min="1" name="items[${rowIndex}][qty]" class="form-control qty" value="1" required>
              <span class="unit-badge">PCS</span>
            </div>
            <div class="mt-2">
              <small class="text-muted">Price Type</small>
              <select name="items[${rowIndex}][price_type]" class="form-select price-type mb-2">
                <option value="mrp" selected>MRP</option><option value="listing_price">Listing Price</option>
                <option value="dealer_price">Dealer Price</option><option value="reseller_price">Reseller Price</option>
                <option value="price_15">15% Rate</option><option value="price_20">20% Rate</option><option value="price_25">25% Rate</option>
                <option value="price_30">30% Rate</option><option value="price_40">40% Rate</option>
                <option value="price_50">50% Rate</option><option value="price_55">55% Rate</option>
              </select>
              <small class="text-muted">Price</small>
              <input type="number" step="0.01" min="0" name="items[${rowIndex}][unit_price]" class="form-control unit-price" value="0">
            </div>
          </td>
          <td class="cell-pad">
            <div class="line-discount-fields">
              <input type="number" step="0.01" min="0" max="99" name="items[${rowIndex}][discount_percent]" class="form-control discount-percent" value="0" placeholder="%">
              <div class="mt-2">
                <small class="text-muted">Discount Amount</small>
                <input type="number" step="0.01" min="0" name="items[${rowIndex}][discount_amount]" class="form-control discount-amount" value="0">
              </div>
            </div>
            <div class="mt-2">
              <small class="text-muted">Taxable Value</small>
              <input type="number" step="0.01" min="0" name="items[${rowIndex}][taxable_value]" class="form-control taxable-value" value="0" readonly>
            </div>
          </td>
          <td class="cell-pad">
            <div class="stack-field">
              <input type="hidden" name="items[${rowIndex}][tax_type]" class="tax-type" value="${currentTaxLabel()}">
              <input type="number" step="0.01" min="0" max="100" name="items[${rowIndex}][tax_percent]" class="form-control tax-percent" value="0" placeholder="Tax %">
              <div class="tax-note">${currentTaxLabel()}: 0.00% | 0.00</div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <span class="amount-prefix"><?php echo e($currencySymbol); ?></span>
              <input type="text" class="form-control line-total" value="0.00" readonly>
            </div>
            <div class="mt-2">
              <small class="text-muted">Direct Total incl. GST</small>
              <input type="number" step="0.01" min="0" name="items[${rowIndex}][final_total]" class="form-control final-total" placeholder="Final total" value="">
            </div>
          </td>
          <td class="cell-pad text-center">
            <button type="button" class="action-btn action-btn-remove remove-row" title="Remove"><i class="icon-base ti tabler-trash"></i></button>
          </td>
        `;

        tbody.appendChild(row);
        renderProductOptions(row.querySelector('.product-select'));
        applyDefaultPriceType(row);
        updateStockDisplay(row, 0);
        rememberRowQty(row, 1);
        rowIndex++;
        syncRowFieldNames();
        renumberRows();
        recalcRow(row, 'percent');
      }

      function updateTaxLabelByState() {
        const state = (document.getElementById('customer_state')?.value || '').trim().toUpperCase();
        if (!taxSelect || !state) return;

        taxSelect.value = isTamilNaduState(state) ? 'GST' : 'IGST';
        tbody.querySelectorAll('.tax-type').forEach(input => input.value = taxSelect.value);
        tbody.querySelectorAll('tr').forEach(row => recalcRow(row, 'taxable'));
      }

      document.addEventListener('click', function(e) {
        if (e.target.closest('#add-row') || e.target.closest('#add-row-bottom')) {
          e.preventDefault();
          e.stopImmediatePropagation();
          addRow();
          return;
        }

        if (e.target.closest('.remove-row')) {
          e.preventDefault();
          e.stopImmediatePropagation();

          const rows = tbody.querySelectorAll('tr');
          if (rows.length > 1) {
            e.target.closest('tr').remove();
            syncRowFieldNames();
            renumberRows();
            calculateTotals();
          }
        }
      }, true);

      document.addEventListener('change', function(e) {
        if (restoring) return;

        if (e.target.name === 'customer_phone') {
          lookupCustomerByPhone();
          return;
        }

        if (e.target.classList.contains('product-select')) {
          e.stopImmediatePropagation();
          fillRowFromSelectedProduct(e.target.closest('tr'), e.target.selectedOptions[0]);
          return;
        }

        if (e.target.classList.contains('price-type')) {
          e.stopImmediatePropagation();
          const row = e.target.closest('tr');
          fillRowFromSelectedProduct(row, row.querySelector('.product-select')?.selectedOptions?.[0]);
          return;
        }

        if (e.target.classList.contains('dealer-id')) {
          tbody.querySelectorAll('tr').forEach(row => {
            applyDefaultPriceType(row);
            const option = row.querySelector('.product-select')?.selectedOptions?.[0];
            if (option?.value) fillRowFromSelectedProduct(row, option);
          });
          PosInvoicePricing.syncLineDiscountVisibility(itemsTable);
          return;
        }

        if (e.target.id === 'tax_label') {
          e.stopImmediatePropagation();
          tbody.querySelectorAll('.tax-type').forEach(input => input.value = e.target.value);
          tbody.querySelectorAll('tr').forEach(row => recalcRow(row, 'taxable'));
          return;
        }

        if (e.target.id === 'customer_state') {
          e.stopImmediatePropagation();
          updateTaxLabelByState();
        }
      }, true);

      form.querySelector('[name="customer_phone"]')?.addEventListener('blur', lookupCustomerByPhone);

      document.addEventListener('input', function(e) {
        if (e.target.name === 'paid_amount') {
          calculateTotals();
          return;
        }
        if (e.target.classList.contains('additional-charge') || e.target.name === 'overall_tax_percent' || e.target.name === 'cash_discount') {
          e.stopImmediatePropagation();
          calculateTotals();
          return;
        }

        const row = e.target.closest('tr');

        if (!row) {
          if (e.target.id === 'customer_state') {
            e.stopImmediatePropagation();
            updateTaxLabelByState();
          }
          return;
        }

        if (e.target.classList.contains('qty')) {
          e.stopImmediatePropagation();
          const rawQty = String(e.target.value || '').trim();
          if (rawQty === '' || !/^\d+$/.test(rawQty)) return;
          applyQtyChange(row);
          return;
        }

        if (e.target.classList.contains('tax-percent')) {
          e.stopImmediatePropagation();
          if (hasManualFinalTotal(row)) {
            applyFinalTotal(row);
            return;
          }
          recalcRow(row, 'taxable');
          return;
        }

        if (
          e.target.classList.contains('unit-price') ||
          e.target.classList.contains('discount-percent')
        ) {
          e.stopImmediatePropagation();
          markCustomTaxable(row, false);
          recalcRow(row, 'percent');
          return;
        }

        if (e.target.classList.contains('discount-amount')) {
          e.stopImmediatePropagation();
          markCustomTaxable(row, false);
          recalcRow(row, 'discount_amount');
          return;
        }

        if (e.target.classList.contains('taxable-value')) {
          e.stopImmediatePropagation();
          markCustomTaxable(row, true);
          const finalInput = row.querySelector('.final-total');
          if (finalInput && document.activeElement !== finalInput) finalInput.value = '';
          recalcRow(row, 'taxable');
          return;
        }

        if (e.target.classList.contains('final-total')) {
          e.stopImmediatePropagation();
          if (hasManualFinalTotal(row)) {
            applyFinalTotal(row);
          } else {
            markCustomTaxable(row, false);
            recalcRow(row, 'percent');
          }
          return;
        }

        if (e.target.classList.contains('model-number')) {
          e.stopImmediatePropagation();
          fillRowFromModel(row);
        }
      }, true);

      document.addEventListener('blur', function(e) {
        const row = e.target.closest('tr');
        if (!row) return;

        if (e.target.classList.contains('qty')) {
          e.stopImmediatePropagation();
          applyQtyChange(row);
          return;
        }

        if (e.target.classList.contains('tax-percent')) {
          e.stopImmediatePropagation();
          if (hasManualFinalTotal(row)) {
            applyFinalTotal(row);
            return;
          }
          recalcRow(row, 'taxable');
          return;
        }

        if (
          e.target.classList.contains('unit-price') ||
          e.target.classList.contains('discount-percent')
        ) {
          e.stopImmediatePropagation();
          markCustomTaxable(row, false);
          recalcRow(row, 'percent');
          return;
        }

        if (e.target.classList.contains('discount-amount')) {
          e.stopImmediatePropagation();
          markCustomTaxable(row, false);
          recalcRow(row, 'discount_amount');
          return;
        }

        if (e.target.classList.contains('taxable-value')) {
          e.stopImmediatePropagation();
          markCustomTaxable(row, true);
          recalcRow(row, 'taxable');
          return;
        }

        if (e.target.classList.contains('final-total')) {
          e.stopImmediatePropagation();
          if (hasManualFinalTotal(row)) {
            applyFinalTotal(row);
          }
          return;
        }

        if (e.target.classList.contains('model-number')) {
          e.stopImmediatePropagation();
          fillRowFromModel(row);
        }
      }, true);

      if (branchSelect) {
        branchSelect.addEventListener('change', async function(e) {
          e.stopImmediatePropagation();

          try {
            await loadBranchProducts(this.value);
            tbody.querySelectorAll('tr').forEach(clearRow);
          } catch (error) {
            Swal.fire({
              icon: 'error',
              title: 'Branch products load failed',
              text: error.message || 'Unable to load products for this branch.'
            });
          }
        }, true);
      }

      form.addEventListener('submit', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        if (isSubmitting || isConfirmingSubmit) {
          Swal.fire({
            icon: 'warning',
            title: 'Already saving',
            text: 'Please wait for the current proforma save to finish.'
          });
          return;
        }

        keepItemLeadTimesIndependent();
        syncDocumentLeadTime();
        const items = prepareItemsPayload();

        if (!items.length) {
          Swal.fire({
            icon: 'warning',
            title: 'Items required',
            text: 'Please add at least one product before saving.'
          });
          return;
        }

        if (branchSelect && !branchSelect.value) {
          Swal.fire({
            icon: 'warning',
            title: 'Branch required',
            text: 'Please select branch.'
          });
          return;
        }

        normalizePaymentSubmission();

        isConfirmingSubmit = true;

        Swal.fire({
          title: 'Are you sure?',
          text: <?php echo json_encode($isEdit ? 'You want to update this proforma invoice. Added items will be saved on the same document.' : 'You want to save this proforma invoice.', 15, 512) ?>,
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: <?php echo json_encode($isEdit ? 'Yes, update it!' : 'Yes, save it!') ?>,
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          customClass: {
            confirmButton: 'btn btn-primary me-2',
            cancelButton: 'btn btn-label-secondary'
          },
          buttonsStyling: false
        }).then((result) => {
          isConfirmingSubmit = false;

          if (result.isConfirmed) {
            isSubmitting = true;
            lockSubmitButtons();
            normalizePaymentSubmission();
            HTMLFormElement.prototype.submit.call(form);
          }
        });
      }, true);

      paidAmountInput?.addEventListener('input', function() {
        calculateTotals();
        if (receivedAmount() > 0) document.getElementById('confirm_credit_invoice').value = '0';
      });

      const finishFormInit = () => {
        restoring = true;
        try {
          if (hasInitialItems) {
            applyInitialItems();
          } else {
            fillAllProductSelects();
            tbody.querySelectorAll('tr').forEach(row => {
              applyDefaultPriceType(row);
              const select = row.querySelector('.product-select');
              const option = select?.selectedOptions?.[0];

              if (select && option && select.value) {
                fillRowFromSelectedProduct(row, option);
              } else {
                setUnitDetails(row, row.querySelector('.unit-name')?.value || 'PCS');
                updateStockDisplay(row, option?.dataset?.stock || 0);
                recalcRow(row, 'percent');
              }
            });
          }

          syncRowFieldNames();
          keepItemLeadTimesIndependent();
          PosInvoicePricing.syncLineDiscountVisibility(itemsTable);
          tbody.querySelectorAll('tr').forEach(row => rememberRowQty(row));
          if (!hasInitialItems) {
            updateTaxLabelByState();
            tbody.querySelectorAll('tr').forEach(row => {
              recalcRow(row, restoreRecalcSource({
                discount_percent: row.querySelector('.discount-percent')?.value,
                discount_amount: row.querySelector('.discount-amount')?.value,
                taxable_value: row.querySelector('.taxable-value')?.value,
              }));
            });
          }
          calculateTotals();
        } finally {
          restoring = false;
        }
      };

      const initialBranchId = branchSelect?.value || document.getElementById('branch_id')?.value;
      if (initialBranchId && branchProducts.length === 0) {
        loadBranchProducts(initialBranchId).then(finishFormInit).catch(() => finishFormInit());
      } else {
        finishFormInit();
      }

      calculateTotals();
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', bootProformaForm);
    } else {
      bootProformaForm();
    }
  </script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const table = document.getElementById('items-table');
      if (!table) return;

      function syncFinalTotalNames() {
        table.querySelectorAll('tbody tr').forEach((row, index) => {
          const input = row.querySelector('.final-total');
          if (input) input.name = `items[${index}][final_total]`;
        });
      }

      function ensureFinalTotalInputs() {
        table.querySelectorAll('tbody tr').forEach(row => {
          if (row.querySelector('.final-total')) return;

          const amountCell = row.querySelector('.line-total')?.closest('td');
          if (!amountCell) return;

          const wrapper = document.createElement('div');
          wrapper.className = 'mt-2';
          wrapper.innerHTML = `
            <small class="text-muted">Direct Total incl. GST</small>
            <input type="number" step="0.01" min="0" class="form-control final-total" placeholder="Final total">
          `;
          amountCell.appendChild(wrapper);
        });

        syncFinalTotalNames();
      }

      ensureFinalTotalInputs();
      const observer = new MutationObserver(ensureFinalTotalInputs);
      observer.observe(table.querySelector('tbody'), { childList: true });
    });
  </script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/proforma/create.blade.php ENDPATH**/ ?>