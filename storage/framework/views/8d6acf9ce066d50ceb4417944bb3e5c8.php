<?php $__env->startSection('title', ! empty($isEdit) ? 'Edit Invoice' : 'Create Invoice'); ?>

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

    .invoice-like-table table {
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

    .col-no {
      width: 60px;
      text-align: center;
    }

    .col-items {
      width: 380px;
    }

    .col-qty {
      width: 160px;
    }

    .col-disc-p {
      width: 90px;
    }

    .col-disc-a {
      width: 105px;
    }

    #items-table.hide-line-discounts .line-discount-col {
      display: none !important;
    }

    #items-table tr.professional-row .line-discount-col > * {
      visibility: hidden;
      pointer-events: none;
    }

    .col-taxable {
      width: 115px;
    }

    .col-tax {
      width: 110px;
    }

    .col-amount {
      width: 140px;
    }

    .col-action {
      width: 80px;
      text-align: center;
    }

    .cell-pad {
      padding: 8px;
    }

    .row-no {
      font-size: 15px;
      font-weight: 600;
      text-align: center;
      padding-top: 18px;
    }

    .inline-box {
      display: flex;
      gap: 8px;
      align-items: center;
    }

    .unit-badge {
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

    .stack-field {
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .tax-note {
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

    .item-meta-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 6px;
    }

    .meta-label,
    .section-title {
      font-size: 13px;
      font-weight: 600;
      color: #5d6278;
      margin-bottom: 6px;
    }

    .highlight-box {
      border: 1px dashed #d9dde3;
      border-radius: 10px;
      padding: 14px;
      background: #fafbff;
    }

    .highlight-box h6 {
      margin-bottom: 12px;
    }

    .paid-box {
      min-width: 220px;
    }

    .paid-box .label {
      font-size: 13px;
      font-weight: 600;
      color: #5d6278;
      margin-bottom: 6px;
    }

    .required-label .star {
      color: #ea5455;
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

    .model-lookup-wrap {
      position: relative;
    }

    .model-typeahead-list {
      z-index: 1080;
      max-height: 220px;
      overflow-y: auto;
      border: 1px solid #d9dde3;
      border-radius: 8px;
      margin-top: 2px;
    }

    .model-typeahead-list .list-group-item {
      cursor: pointer;
      font-size: 13px;
      padding: 8px 12px;
    }

    .model-typeahead-list .list-group-item small {
      display: block;
      color: #6b7280;
    }

    .model-lookup-hint {
      font-size: 12px;
      margin-top: 4px;
      min-height: 16px;
    }

    .model-lookup-hint.is-error {
      color: #dc2626;
    }

    .model-lookup-hint.is-success {
      color: #16a34a;
    }

    #items-table th.col-no,
    #items-table td:first-child {
      position: sticky;
      left: 0;
      z-index: 6;
      background: #fff;
    }

    #items-table th.col-items,
    #items-table td:nth-child(2) {
      position: sticky;
      left: 60px;
      z-index: 5;
      background: #fff;
      box-shadow: 6px 0 10px -10px #111827;
    }

    #items-table th.col-action,
    #items-table td:last-child {
      position: sticky;
      right: 0;
      z-index: 6;
      background: #fff;
      box-shadow: -6px 0 10px -10px #111827;
    }

    #items-table thead th.col-no,
    #items-table thead th.col-items,
    #items-table thead th.col-action {
      background: #f4f5f7;
      z-index: 10;
    }

    #items-table .form-control,
    #items-table .form-select {
      width: 100%;
      min-width: 0;
    }

    #items-table .product-select {
      min-width: 100%;
      text-overflow: ellipsis;
    }

    #items-table tbody td {
      height: auto;
    }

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
    $routeBranch = request()->route('branch');
    $routeParams = $routeBranch
        ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
        : [];
    $isEdit = ! empty($isEdit);
    $editingInvoice = $editingInvoice ?? null;
    $invoicePrefill = is_array($invoicePrefill ?? null) ? $invoicePrefill : [];
    if ($isEdit && $editingInvoice) {
        $editingInvoice->loadMissing('items.product');
        $invoicePrefill = array_replace([
            'branch_id' => $editingInvoice->branch_id,
            'dealer_id' => $editingInvoice->dealer_id,
            'document_date' => optional($editingInvoice->document_date)->format('Y-m-d'),
            'expiry_date' => optional($editingInvoice->expiry_date)->format('Y-m-d'),
            'status' => $editingInvoice->status,
            'customer_name' => $editingInvoice->customer_name,
            'customer_email' => $editingInvoice->customer_email,
            'customer_phone' => $editingInvoice->customer_phone,
            'customer_gstin' => $editingInvoice->customer_gstin,
            'customer_state' => $editingInvoice->customer_state,
            'customer_pan' => $editingInvoice->customer_pan,
            'marketer_id' => $editingInvoice->marketer_id,
            'lead_source' => $editingInvoice->lead_source,
            'sales_person_name' => $editingInvoice->sales_person_name,
            'marketing_person_name' => $editingInvoice->marketing_person_name,
            'billing_address' => $editingInvoice->billing_address,
            'shipping_address' => $editingInvoice->shipping_address,
            'dispatch_address' => $editingInvoice->dispatch_address,
            'dispatch_from_address' => $editingInvoice->dispatch_from_address,
            'shipping_name' => $editingInvoice->shipping_name,
            'notes' => $editingInvoice->notes,
            'terms' => $editingInvoice->terms,
            'payment_mode' => $editingInvoice->payment_mode,
            'payment_type' => $editingInvoice->payment_type,
            'lead_time' => $editingInvoice->lead_time,
            'paid_amount' => $editingInvoice->paid_amount,
            'payment_details' => $editingInvoice->payment_details,
            'advance_applied_amount' => $editingInvoice->advance_applied_amount,
            'tds_percent' => $editingInvoice->tds_percent,
            'tds_amount' => $editingInvoice->tds_amount,
            'installation_charge' => $editingInvoice->installation_charge,
            'transport_charge' => $editingInvoice->transport_charge,
            'courier_charge' => $editingInvoice->courier_charge,
            'freight_charge' => $editingInvoice->freight_charge,
            'packing_charge' => $editingInvoice->packing_charge,
            'wooden_packing_charge' => $editingInvoice->wooden_packing_charge,
            'cash_discount' => $editingInvoice->cash_discount,
            'tax_label' => $editingInvoice->tax_label,
            'source_proforma_id' => $editingInvoice->source_proforma_id,
            'subtotal' => $editingInvoice->subtotal,
            'discount_total' => $editingInvoice->discount_total,
            'tax_total' => $editingInvoice->tax_total,
            'round_off' => $editingInvoice->round_off,
            'grand_total' => $editingInvoice->grand_total,
        ], $invoicePrefill);
        if (empty($invoicePrefill['items']) && $editingInvoice->relationLoaded('items')) {
            $invoicePrefill['items'] = \App\Support\DocumentFormInput::snapshotDocumentItems($editingInvoice->items, true);
        }
    }
    $prefillValue = fn($key, $default = null) => data_get($invoicePrefill, $key, $default);
    $invoiceRouteParams = $isEdit
        ? array_merge($routeParams, ['invoice' => $editingInvoice->id])
        : $routeParams;
    $formAction = $isEdit
        ? route($rolePrefix . '.invoices.update', $invoiceRouteParams)
        : route($rolePrefix . '.invoices.store', $routeParams);
    $prefillTaxLabel = old('tax_label', $prefillValue('tax_label', 'IGST'));
    $prefillTaxLabel = $prefillTaxLabel === 'GST' ? 'CGST/SGST' : $prefillTaxLabel;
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
        'tax_type' => $prefillTaxLabel,
    ]];
    $productList = collect($products ?? [])->map(function ($product) {
        if (is_array($product)) {
            return $product;
        }

        return [
            'id' => (int) $product->id,
            'name' => (string) $product->name,
            'model_no' => (string) ($product->model_no ?? ''),
            'mrp' => (float) ($product->mrp ?? 0),
            'listing_price' => (float) ($product->listing_price ?? $product->sales_price ?? 0),
            'sales_price' => (float) ($product->listing_price ?? $product->sales_price ?? 0),
            'dealer_price' => (float) ($product->dealer_price ?? 0),
            'reseller_price' => (float) ($product->reseller_price ?? 0),
            'price_15' => (float) ($product->price_15 ?? 0),
            'price_20' => (float) ($product->price_20 ?? 0),
            'price_25' => (float) ($product->price_25 ?? 0),
            'price_30' => (float) ($product->price_30 ?? 0),
            'price_40' => (float) ($product->price_40 ?? 0),
            'price_50' => (float) ($product->price_50 ?? 0),
            'price_55' => (float) ($product->price_55 ?? 0),
            'tax_percent' => (float) ($product->tax_percent ?? 0),
            'hsn_sac_code' => (string) ($product->hsn_sac_code ?? ''),
            'unit_name' => (string) ($product->unit_name ?? $product->unit?->name ?? 'PCS'),
            'current_stock' => (int) ($product->current_stock ?? 0),
            'description' => (string) ($product->description ?? ''),
            'invoice_group' => (string) ($product->invoice_group ?? 'professional'),
            'is_serialized' => (bool) ($product->is_serialized ?? false),
        ];
    })->values()->all();
    $submissionKey = old('submission_key', (string) \Illuminate\Support\Str::uuid());
  ?>

  <div class="row invoice-like-table">
    <div class="col-12">
      <?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

      <form method="POST" action="<?php echo e($formAction); ?>" id="invoiceForm" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <?php if($isEdit): ?>
          <?php echo method_field('PUT'); ?>
        <?php endif; ?>
        <input type="hidden" name="items_payload" id="items_payload" value="">
        <input type="hidden" name="confirm_credit_invoice" id="confirm_credit_invoice" value="0">
        <input type="hidden" name="source_proforma_id" value="<?php echo e(old('source_proforma_id', $prefillValue('source_proforma_id'))); ?>">
        <input type="hidden" name="submission_key" value="<?php echo e($submissionKey); ?>">

        <div class="card mb-6">
          <div class="card-body p-6 p-md-8">
            <div class="d-flex flex-column flex-xl-row justify-content-between gap-6">
              <div>
                <h4 class="mb-2"><?php echo e($isEdit ? 'Edit Tax Invoice' : 'Create Tax Invoice'); ?></h4>
                <p class="mb-0 text-body-secondary">
                  <?php if($isEdit): ?>
                    Invoice No: <strong><?php echo e($editingInvoice->document_no); ?></strong>
                    <a href="#edit-history" class="ms-2">View edit history</a>
                  <?php else: ?>
                    Branch-wise invoice creation with stock validation.
                  <?php endif; ?>
                </p>
              </div>

              <div class="row g-4" style="min-width: 420px;">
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
                  <label class="form-label required-label">Invoice Date <span class="star">*</span></label>
                  <input type="date" name="document_date" class="form-control"
                    value="<?php echo e(old('document_date', $prefillValue('document_date', now()->format('Y-m-d')))); ?>" required>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Due / Expiry Date</label>
                  <input type="date" name="expiry_date" class="form-control" value="<?php echo e(old('expiry_date', $prefillValue('expiry_date'))); ?>">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Status</label>
                  <select name="status" class="form-select">
                    <option value="draft" <?php echo e(old('status', $prefillValue('status')) == 'draft' ? 'selected' : ''); ?>>Draft</option>
                    <option value="sent" <?php echo e(old('status', $prefillValue('status')) == 'sent' ? 'selected' : ''); ?>>Sent</option>
                    <option value="paid" <?php echo e(old('status', $prefillValue('status', 'paid')) == 'paid' ? 'selected' : ''); ?>>Paid</option>
                  </select>
                </div>
              </div>
            </div>

            <hr class="my-6">

            <div class="row g-6">
              <div class="col-lg-6">
                <div class="card border shadow-none h-100">
                  <div class="card-body">
                    <div class="section-title">Customer Details</div>
                    <div class="row g-4">
                      <div class="col-md-6">
                        <label class="form-label required-label">Customer Phone <span class="star">*</span></label>
                        <input type="text" name="customer_phone" class="form-control fw-semibold"
                          value="<?php echo e(old('customer_phone', $prefillValue('customer_phone'))); ?>" required>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label required-label">Customer Name <span class="star">*</span></label>
                        <input type="text" name="customer_name" class="form-control"
                          value="<?php echo e(old('customer_name', $prefillValue('customer_name'))); ?>" required>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Dealer Code</label>
                        <input type="text" id="dealer_code_lookup" class="form-control text-uppercase mb-3"
                          list="dealer-code-list" placeholder="Enter dealer code">
                        <datalist id="dealer-code-list">
                          <?php $__currentLoopData = $dealers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dealer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($dealer->dealer_code); ?>"><?php echo e($dealer->business_name); ?></option>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </datalist>

                        <label class="form-label">Dealer</label>
                        <select name="dealer_id" id="dealer_id" class="form-select">
                          <option value="">Select Dealer</option>
                          <?php $__currentLoopData = $dealers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $dealer): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($dealer->id); ?>"
                              data-code="<?php echo e($dealer->dealer_code); ?>"
                              data-party-type="<?php echo e($dealer->party_type); ?>"
                              data-name="<?php echo e($dealer->business_name); ?>"
                              data-email="<?php echo e($dealer->email); ?>"
                              data-phone="<?php echo e($dealer->phone); ?>"
                              data-gstin="<?php echo e($dealer->gstin); ?>"
                              data-state="<?php echo e($dealer->state); ?>"
                              data-billing="<?php echo e($dealer->billing_address); ?>"
                              data-shipping="<?php echo e($dealer->shipping_address); ?>"
                              data-advance-balance="<?php echo e(number_format((float) ($dealer->available_advance_amount ?? 0), 2, '.', '')); ?>"
                              <?php echo e((string) old('dealer_id', $prefillValue('dealer_id')) === (string) $dealer->id ? 'selected' : ''); ?>>
                              <?php echo e($dealer->dealer_code); ?> - <?php echo e($dealer->business_name); ?>

                            </option>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Marketing Person <span class="text-muted">(Sales Person on output)</span></label>
                        <select name="marketing_person_id" class="form-select">
                          <option value="">Select Marketing Person</option>
                          <?php $__currentLoopData = $marketingPeople ?? collect(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $person): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($person->id); ?>" <?php if((string) old('marketing_person_id', $prefillValue('marketing_person_id')) === (string) $person->id): echo 'selected'; endif; ?>>
                              <?php echo e($person->name); ?> (<?php echo e($person->employee_id); ?>)<?php echo e($person->team ? ' · '.$person->team : ''); ?><?php echo e($person->status ? '' : ' — Inactive'); ?>

                            </option>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Lead Source</label>
                        <select name="lead_source" class="form-select">
                          <?php $__currentLoopData = ['' => 'Select Source', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'google' => 'Google', 'website' => 'Website', 'walk_in' => 'Walk-in', 'referral' => 'Referral', 'dealer' => 'Dealer', 'other' => 'Other']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $value => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($value); ?>" <?php if(old('lead_source', $prefillValue('lead_source')) === $value): echo 'selected'; endif; ?>><?php echo e($label); ?></option>
                          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Customer Email</label>
                        <input type="email" name="customer_email" class="form-control"
                          value="<?php echo e(old('customer_email', $prefillValue('customer_email'))); ?>">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">GSTIN</label>
                        <input type="text" name="customer_gstin" class="form-control fw-semibold"
                          value="<?php echo e(old('customer_gstin', $prefillValue('customer_gstin'))); ?>">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label required-label">State <span class="star">*</span></label>
                        <input type="text" name="customer_state" id="customer_state" class="form-control fw-semibold"
                          value="<?php echo e(old('customer_state', $prefillValue('customer_state'))); ?>" required>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">PAN</label>
                        <input type="text" name="customer_pan" class="form-control" value="<?php echo e(old('customer_pan', $prefillValue('customer_pan'))); ?>">
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">Tax Type</label>
                        <select name="tax_label" class="form-select" id="tax_label">
                          <option value="IGST" <?php echo e($prefillTaxLabel == 'IGST' ? 'selected' : ''); ?>>IGST
                          </option>
                          <option value="CGST/SGST" <?php echo e($prefillTaxLabel == 'CGST/SGST' ? 'selected' : ''); ?>>CGST/SGST
                          </option>
                        </select>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Billing Address</label>
                        <textarea name="billing_address" class="form-control" rows="3"><?php echo e(old('billing_address', $prefillValue('billing_address'))); ?></textarea>
                      </div>

                      <div class="col-md-12">
                        <label class="form-label">Shipping Name</label>
                        <input type="text" name="shipping_name" class="form-control"
                          value="<?php echo e(old('shipping_name', $prefillValue('shipping_name'))); ?>">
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

              <div class="col-lg-6">
                <div class="card border shadow-none h-100">
                  <div class="card-body">
                    <div class="section-title">Office Details</div>
                    <div class="row g-4">
                      <div class="col-md-12">
                        <label class="form-label">Office / Company Name</label>
                        <input type="text" class="form-control"
                          value="<?php echo e(auth()->user()->business->name ?? 'BUSINESS NAME'); ?>" readonly>
                      </div>

                      <div class="col-md-6">
                        <label class="form-label">GST on Additional Charges</label>
                        <input type="number" name="overall_tax_percent" class="form-control bg-light" value="18" readonly>
                        <small class="text-muted">Fixed at 18% for packing, courier, wooden packing, transport, freight and installation.</small>
                      </div>

                      <div class="col-md-12">
                        <div class="highlight-box">
                          <h6>Default Bank Details</h6>
                          <small class="text-muted d-block mb-2">Read only. Update these from Business Profile.</small>
                          <div class="row g-4">
                            <input type="text" name="bank_name" class="form-control mb-2"
                              value="<?php echo e(auth()->user()->business?->bank_name); ?>" readonly>

                            <input type="text" name="bank_account_name" class="form-control mb-2"
                              value="<?php echo e(auth()->user()->business?->bank_account_name); ?>" readonly>

                            <input type="text" name="bank_account_no" class="form-control mb-2"
                              value="<?php echo e(auth()->user()->business?->bank_account_number); ?>" readonly>

                            <input type="text" name="bank_ifsc" class="form-control mb-2"
                              value="<?php echo e(auth()->user()->business?->bank_ifsc); ?>" readonly>

                            <input type="text" name="upi_id" class="form-control"
                              value="<?php echo e(auth()->user()->business?->upi_id); ?>" readonly>

                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="col-md-12">
                      <label class="form-label">Notes</label>
                      <textarea name="notes" class="form-control" rows="3"><?php echo e(old('notes', $prefillValue('notes'))); ?></textarea>
                    </div>

                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
    </div>


    <div class="card mb-6">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
          <h5 class="mb-1">Invoice Items</h5>
          <small class="text-body-secondary">Branch-wise products with current stock</small>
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
                <th class="col-qty">Qty & Price <span class="star">*</span></th>
                <th class="col-disc-p line-discount-col">Discount %</th>
                <th class="col-disc-a line-discount-col">Discount Amt</th>
                <th class="col-taxable">Taxable</th>
                <th class="col-tax">Tax</th>
                <th class="col-amount">Amount</th>
                <th class="col-action">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $__currentLoopData = $itemRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <?php
                $selectedProductId = (string) ($item['product_id'] ?? '');
                $selectedProduct = collect($productList)->first(function ($product) use ($selectedProductId, $item) {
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
                  <div class="mb-2 model-lookup-wrap">
                    <div class="meta-label">Model No</div>
                    <input type="text" name="items[<?php echo e($index); ?>][model_number]" class="form-control model-number"
                      placeholder="Type model number" autocomplete="off" value="<?php echo e($item['model_number'] ?? ''); ?>">
                    <div class="model-typeahead-list list-group position-absolute bg-white shadow w-100 d-none"></div>
                    <div class="model-lookup-hint"></div>
                  </div>
                  <select name="items[<?php echo e($index); ?>][product_id]" class="form-select product-select mb-2"
                    data-saved-name="<?php echo e($item['item_name'] ?? ($selectedProduct['name'] ?? '')); ?>">
                    <option value="">Select Product</option>
                    <?php $__currentLoopData = $productList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <option value="<?php echo e($product['id']); ?>"
                        data-name="<?php echo e($product['name']); ?>"
                        data-description="<?php echo e($product['description'] ?? ''); ?>"
                        data-mrp="<?php echo e($product['mrp'] ?? 0); ?>"
                        data-listing-price="<?php echo e($product['listing_price'] ?? $product['sales_price'] ?? 0); ?>"
                        data-selling-price="<?php echo e($product['listing_price'] ?? $product['sales_price'] ?? 0); ?>"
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
                    <?php if($selectedProductId !== '' && collect($productList)->firstWhere('id', (int) $selectedProductId) === null): ?>
                      <option value="<?php echo e($selectedProductId); ?>" selected><?php echo e($item['item_name'] ?: 'Saved product'); ?></option>
                    <?php endif; ?>
                  </select>

                  <input type="hidden" name="items[<?php echo e($index); ?>][item_name]" class="item-name" value="<?php echo e($item['item_name'] ?? ($selectedProduct['name'] ?? '')); ?>">
                  <input type="hidden" name="items[<?php echo e($index); ?>][description]" class="item-description" value="<?php echo e($item['description'] ?? ''); ?>">
                  <?php
                    $selectedInvoiceGroup = strtolower((string) ($selectedProduct['invoice_group'] ?? ''));
                    $selectedInvoiceGroupLabel = $selectedInvoiceGroup === 'domestic' ? 'Domestic' : ($selectedInvoiceGroup === 'professional' ? 'Professional' : '');
                  ?>
                  <div class="item-badges">
                    <div class="stock-badge stock-display">Stock: <?php echo e((int) ($selectedProduct['current_stock'] ?? 0)); ?></div>
                    <div class="invoice-group-badge invoice-group-display <?php echo e($selectedInvoiceGroupLabel === 'Domestic' ? 'is-domestic' : ($selectedInvoiceGroupLabel === 'Professional' ? 'is-professional' : 'd-none')); ?>"><?php echo e($selectedInvoiceGroupLabel); ?></div>
                  </div>

                  <div class="item-meta-grid mt-2">
                    <div>
                      <div class="meta-label">HSN</div>
                      <input type="text" name="items[<?php echo e($index); ?>][hsn_code]" class="form-control hsn-code" placeholder="HSN" value="<?php echo e($item['hsn_code'] ?? ''); ?>">
                    </div>
                    <div><div class="meta-label">Serial Number(s)</div><input type="text" name="items[<?php echo e($index); ?>][serial_numbers]" class="form-control serial-numbers" placeholder="Required for serialized items" value="<?php echo e($item['serial_numbers'] ?? ''); ?>"></div>
                  </div>
                </td>

                <td class="cell-pad">
                  <div class="inline-box">
                    <input type="hidden" name="items[<?php echo e($index); ?>][unit_name]" class="unit-name" value="<?php echo e($item['unit_name'] ?? 'PCS'); ?>">
                    <input type="text" inputmode="numeric" min="1" name="items[<?php echo e($index); ?>][qty]" class="form-control qty"
                      value="<?php echo e($item['qty'] ?? 1); ?>" required>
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
                    <small class="text-muted">Unit Price</small>
                    <input type="text" inputmode="decimal" min="0" name="items[<?php echo e($index); ?>][unit_price]"
                      class="form-control unit-price js-money" value="<?php echo e(number_format((float) ($item['unit_price'] ?? 0), 2, '.', '')); ?>">
                  </div>
                </td>

                <td class="cell-pad line-discount-col">
                  <input type="text" inputmode="decimal" min="0" max="99"
                    name="items[<?php echo e($index); ?>][discount_percent]" class="form-control discount-percent js-money" value="<?php echo e(number_format((float) ($item['discount_percent'] ?? 0), 2, '.', '')); ?>">
                </td>

                <td class="cell-pad line-discount-col">
                  <input type="text" inputmode="decimal" min="0" name="items[<?php echo e($index); ?>][discount_amount]"
                    class="form-control discount-amount js-money" value="<?php echo e(number_format((float) ($item['discount_amount'] ?? 0), 2, '.', '')); ?>">
                </td>

                <td class="cell-pad">
                  <input type="text" inputmode="decimal" min="0" name="items[<?php echo e($index); ?>][taxable_value]"
                    class="form-control taxable-value js-money" value="<?php echo e(number_format((float) ($item['taxable_value'] ?? 0), 2, '.', '')); ?>" readonly>
                </td>

                <td class="cell-pad">
                  <div class="stack-field">
                    <input type="hidden" name="items[<?php echo e($index); ?>][tax_type]" class="tax-type"
                      value="<?php echo e($item['tax_type'] ?? $prefillTaxLabel); ?>">
                    <input type="text" inputmode="decimal" min="0" max="100" name="items[<?php echo e($index); ?>][tax_percent]"
                      class="form-control tax-percent js-money" value="<?php echo e(number_format((float) ($item['tax_percent'] ?? 0), 2, '.', '')); ?>">
                    <div class="tax-note">IGST: 0.00% | 0.00</div>
                  </div>
                </td>

                <td class="cell-pad">
                  <div class="inline-box">
                    <span class="amount-prefix">Rs</span>
                    <input type="text" class="form-control line-total" value="<?php echo e(number_format($rowLineTotal, 2, '.', '')); ?>" readonly>
                  </div>
                  <div class="mt-2">
                    <small class="text-muted">Direct Total incl. GST</small>
                    <input type="text" inputmode="decimal" min="0" name="items[<?php echo e($index); ?>][final_total]"
                      class="form-control final-total js-money" placeholder="Final total"
                      value="<?php echo e(isset($item['final_total']) && (float) $item['final_total'] > 0 ? number_format((float) $item['final_total'], 2, '.', '') : ''); ?>">
                  </div>
                </td>

                <td class="cell-pad text-center">
                  <button type="button" class="action-btn action-btn-remove remove-row">
                    <i class="icon-base ti tabler-trash"></i>
                  </button>
                </td>
              </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
          </table>
        </div>

        <div class="row mt-4">
          <div class="col-lg-9">
            <div class="add-bottom" id="add-row-bottom">+ Add Item</div>
          </div>
          <div class="col-lg-3 mt-4 mt-lg-0">
            <div class="mb-3">
              <label class="form-label">Installation Charges</label>
              <input type="text" inputmode="decimal" min="0" name="installation_charge" id="installation_charge"
                class="form-control additional-charge js-money" value="<?php echo e(number_format((float) old('installation_charge', $prefillValue('installation_charge', 0)), 2, '.', '')); ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Transport Charges</label>
              <input type="text" inputmode="decimal" min="0" name="transport_charge" id="transport_charge"
                class="form-control additional-charge js-money" value="<?php echo e(number_format((float) old('transport_charge', $prefillValue('transport_charge', 0)), 2, '.', '')); ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Courier Charge</label>
              <input type="text" inputmode="decimal" min="0" name="courier_charge" id="courier_charge"
                class="form-control additional-charge js-money" value="<?php echo e(number_format((float) old('courier_charge', $prefillValue('courier_charge', 0)), 2, '.', '')); ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Freight Charges</label>
              <input type="text" inputmode="decimal" min="0" name="freight_charge" id="freight_charge"
                class="form-control additional-charge js-money" value="<?php echo e(number_format((float) old('freight_charge', $prefillValue('freight_charge', 0)), 2, '.', '')); ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Packing Charges</label>
              <input type="text" inputmode="decimal" min="0" name="packing_charge" id="packing_charge"
                class="form-control additional-charge js-money" value="<?php echo e(number_format((float) old('packing_charge', $prefillValue('packing_charge', 0)), 2, '.', '')); ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Wooden Packing Charges</label>
              <input type="text" inputmode="decimal" min="0" name="wooden_packing_charge" id="wooden_packing_charge"
                class="form-control additional-charge js-money" value="<?php echo e(number_format((float) old('wooden_packing_charge', $prefillValue('wooden_packing_charge', 0)), 2, '.', '')); ?>">
            </div>
            <div class="mb-3 cash-discount-field">
              <label class="form-label">Cash Discount</label>
              <input type="text" inputmode="decimal" min="0" name="cash_discount" id="cash_discount"
                class="form-control js-money" value="<?php echo e(number_format((float) old('cash_discount', $prefillValue('cash_discount', 0)), 2, '.', '')); ?>">
              <small class="text-muted">Invoice-level adjustment available only for Dealer / Reseller.</small>
            </div>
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
                  <th>Courier Charge</th>
                  <td class="text-end"><span id="courier_total"><?php echo e(number_format((float) $prefillValue('courier_charge', 0), 2, '.', '')); ?></span></td>
                </tr>
                <tr><th>Freight Charges</th><td class="text-end"><span id="freight_total"><?php echo e(number_format((float) $prefillValue('freight_charge', 0), 2, '.', '')); ?></span></td></tr>
                <tr><th>Packing Charges</th><td class="text-end"><span id="packing_total"><?php echo e(number_format((float) $prefillValue('packing_charge', 0), 2, '.', '')); ?></span></td></tr>
                <tr>
                  <th>Round Off</th>
                  <td class="text-end"><span id="round_off"><?php echo e(number_format((float) $prefillValue('round_off', 0), 2, '.', '')); ?></span></td>
                </tr>
                <tr class="cash-discount-summary">
                  <th>Cash Discount (-)</th>
                  <td class="text-end"><span id="cash_discount_total"><?php echo e(number_format((float) $prefillValue('cash_discount', 0), 2, '.', '')); ?></span></td>
                </tr>
                <tr>
                  <th>Grand Total</th>
                  <td class="text-end fw-bold"><span id="grand_total"><?php echo e(number_format((float) $prefillValue('grand_total', 0), 2, '.', '')); ?></span></td>
                </tr>
                <tr><th>Received Amount</th><td class="text-end"><span id="received_total">0.00</span></td></tr>
                <tr><th>Balance Amount</th><td class="text-end"><span id="balance_total">0.00</span></td></tr>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <?php echo $__env->make('admin.partials.invoice-payment-section', [
      'paymentModeValue' => old('payment_mode', $prefillValue('payment_mode', 'CASH')),
      'paidAmountValue' => old('paid_amount', $prefillValue('paid_amount', 0)),
      'paymentTypeValue' => old('payment_type', $prefillValue('payment_type', 'full')),
      'leadTimeValue' => old('lead_time', $prefillValue('lead_time')),
      'paymentDetailsValue' => old('payment_details', $prefillValue('payment_details')),
      'creditPeriodValue' => old('credit_period_days', $prefillValue('credit_period_days')),
      'attachWarrantyValue' => old('attach_warranty_letter', $prefillValue('attach_warranty_letter', false)),
      'loopId' => 'invoice',
      'showLeadTimeField' => false,
      'showAdvanceApplied' => true,
      'advanceAppliedValue' => old('advance_applied_amount', $prefillValue('advance_applied_amount', 0)),
      'showTdsFields' => true,
      'tdsPercentValue' => old('tds_percent', $prefillValue('tds_percent', 0)),
      'tdsAmountValue' => old('tds_amount', $prefillValue('tds_amount', 0)),
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <?php echo $__env->make('admin.partials.document-warranty-attachments', [
      'warrantyDocument' => $editingInvoice ?? null,
      'loopId' => 'invoice',
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <?php echo $__env->make('admin.partials.document-terms-section', [
      'termsValue' => old('terms', $prefillValue('terms')),
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="d-flex justify-content-end gap-2 mb-8">
      <a href="<?php echo e(route($rolePrefix . '.invoices.index', $routeParams)); ?>" class="btn btn-label-secondary">Cancel</a>
      <button type="submit" class="btn btn-primary"><?php echo e($isEdit ? 'Update Invoice' : 'Save Invoice'); ?></button>
    </div>
        <script type="application/json" id="invoice-initial-items"><?php echo json_encode(array_values($prefillItems), 15, 512) ?></script>
        <script type="application/json" id="invoice-branch-products"><?php echo json_encode($productList, 15, 512) ?></script>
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
  <script>
    window.__invoiceFormData = {
      products: <?php echo json_encode($productList ?? [], 15, 512) ?>,
      items: <?php echo json_encode(array_values($prefillItems ?? []), 15, 512) ?>,
    };

    function bootInvoiceForm() {
      if (window.__invoiceFormBooted) return;
      const form = document.getElementById('invoiceForm');
      const tbody = document.querySelector('#items-table tbody');
      if (!form || !tbody) return;
      window.__invoiceFormBooted = true;
      const itemsPayloadInput = document.getElementById('items_payload');
      const branchSelect = document.getElementById('branch_id');
      const taxSelect = document.getElementById('tax_label');
      const dealerSelect = document.getElementById('dealer_id');
      const dealerCodeInput = document.getElementById('dealer_code_lookup');
      const customerPhoneInput = form.querySelector('[name="customer_phone"]');
      const customerNameInput = form.querySelector('[name="customer_name"]');
      const courierInput = document.getElementById('courier_charge');
      const advanceAppliedInput = document.getElementById('advance_applied_amount');
      const availableAdvanceDisplay = document.getElementById('available_advance_amount');
      const collectionAccountPreview = document.getElementById('collection_account_preview');
      const voucherCategoryPreview = document.getElementById('voucher_category_preview');
      const paymentModeSelect = form.querySelector('[name="payment_mode"]');
      const statusSelect = form.querySelector('[name="status"]');
      const paidAmountInput = form.querySelector('[name="paid_amount"]');
      const tdsPercentInput = form.querySelector('[name="tds_percent"]');
      const tdsAmountInput = form.querySelector('[name="tds_amount"]');
      const accountingPreview = <?php echo json_encode($accountingPreview ?? [], 15, 512) ?>;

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
      let customerLookupTimer = null;
      let lastTdsSource = parseFloat(tdsAmountInput?.value || '0') > 0 ? 'amount' : (
        parseFloat(tdsPercentInput?.value || '0') > 0 ? 'percent' : 'none'
      );

      const customerLookupUrl = <?php echo json_encode(route($rolePrefix . '.invoices.customer-lookup', $routeParams), 512) ?>;
      const editingInvoiceId = <?php echo json_encode($isEdit ? (int) $editingInvoice->id : 0, 15, 512) ?>;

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
      const percentVal = (value, max = 100) => Math.min(Math.max(num(value), 0), max);
      const currentTaxLabel = () => taxSelect?.value || 'IGST';
      const selectedPartyType = () => dealerSelect?.selectedOptions?.[0]?.dataset?.partyType || '';
      let customerAllottedPriceType = '';
      const itemsTable = document.getElementById('items-table');
      const isDealerSale = () => Boolean(dealerSelect?.value);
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
      const defaultPriceType = () => PosInvoicePricing.defaultPriceType(selectedPartyType(), customerAllottedPriceType);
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
      const isTamilNaduState = state => {
        const value = String(state || '').trim().toUpperCase().replace(/\s+/g, ' ');
        return value === 'TN' || value === 'TAMILNADU' || value.includes('TAMIL NADU');
      };

      function lockSubmitButtons() {
        form.querySelectorAll('button[type="submit"]').forEach(button => {
          button.disabled = true;
          button.dataset.originalText = button.dataset.originalText || button.innerHTML;
          button.innerHTML = 'Saving...';
        });
      }
      const normalizeInvoiceTaxLabel = label => String(label || '').toUpperCase() === 'GST' ? 'CGST/SGST' : (label || currentTaxLabel());

      function fillCustomerFromDealer(option) {
        if (!option || !option.value) return;

        const nameInput = document.querySelector('[name="customer_name"]');
        const emailInput = document.querySelector('[name="customer_email"]');
        const phoneInput = document.querySelector('[name="customer_phone"]');
        const gstinInput = document.querySelector('[name="customer_gstin"]');
        const stateInput = document.getElementById('customer_state');
        const billingInput = document.querySelector('[name="billing_address"]');
        const shippingInput = document.querySelector('[name="shipping_address"]');

        if (nameInput) nameInput.value = option.dataset.name || nameInput.value;
        if (emailInput) emailInput.value = option.dataset.email || emailInput.value;
        if (phoneInput) phoneInput.value = option.dataset.phone || phoneInput.value;
        if (gstinInput) gstinInput.value = option.dataset.gstin || gstinInput.value;
        if (stateInput) stateInput.value = option.dataset.state || stateInput.value;
        if (billingInput) billingInput.value = option.dataset.billing || billingInput.value;
        if (shippingInput && !shippingInput.value) {
          shippingInput.value = option.dataset.shipping || option.dataset.billing || '';
        }

        updateAvailableAdvance(option.dataset.advanceBalance || 0);
      }

      function fillCustomerFromLookup(customer) {
        if (!customer) return;

        const fields = {
          customer_name: customer.name || customer.company_name || '',
          customer_email: customer.email || '',
          customer_phone: customer.phone || '',
          customer_gstin: customer.gstin || '',
          customer_state: customer.state || '',
          customer_pan: customer.pan || '',
          billing_address: customer.billing_address || '',
          shipping_address: customer.shipping_address || '',
          sales_person_name: customer.sales_person_name || '',
          marketing_person_name: customer.marketing_person_name || '',
        };

        Object.entries(fields).forEach(([name, value]) => {
          const input = form.querySelector(`[name="${name}"]`);
          if (input && value !== '') input.value = value;
        });

        if (customer && !selectedPartyType()) {
          customerAllottedPriceType = customer.allotted_price_type || '';
          applyPricingModeToRows();
        }

        updateTaxLabelByState();
      }

      async function lookupCustomerByPhone(phone) {
        const cleanedPhone = String(phone || '').trim();
        if (cleanedPhone.length < 3) return;

        const response = await fetch(`${customerLookupUrl}?phone=${encodeURIComponent(cleanedPhone)}&exclude_invoice_id=${editingInvoiceId}`, {
          headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
          }
        });

        if (!response.ok) return;

        const data = await response.json();
        if (data?.found && data?.customer) {
          fillCustomerFromLookup(data.customer);
          updateAvailableAdvance(data.available_advance_amount || 0);
        }
      }

      function updateAvailableAdvance(value) {
        const safeValue = money(value || 0);

        if (availableAdvanceDisplay) {
          availableAdvanceDisplay.textContent = safeValue;
        }

        if (advanceAppliedInput) {
          const currentValue = num(advanceAppliedInput.value || 0);
          const limit = num(value || 0);
          if (currentValue > limit && limit >= 0) {
            advanceAppliedInput.value = safeValue;
          }
        }
      }

      function syncAccountingPreview() {
        const paymentMode = String(paymentModeSelect?.value || '').toUpperCase();
        const grandTotal = num(document.getElementById('grand_total')?.textContent || 0);
        const paidAmount = num(paidAmountInput?.value || 0);
        const advanceApplied = num(advanceAppliedInput?.value || 0);
        const tdsAmount = num(tdsAmountInput?.value || 0);
        const settledAmount = paymentMode === 'CREDIT' ? 0 : paidAmount + advanceApplied + tdsAmount;
        const isCreditVoucher = paymentMode === 'CREDIT' || settledAmount + 0.01 < grandTotal;

        if (voucherCategoryPreview) {
          voucherCategoryPreview.textContent = isCreditVoucher ? 'Credit Sale Voucher' : 'Income Voucher';
        }

        if (collectionAccountPreview) {
          collectionAccountPreview.textContent = paymentMode === 'CASH'
            ? accountingPreview.collection_account
            : paymentMode === 'UPI'
              ? 'UPI Account'
              : paymentMode === 'CREDIT'
                ? accountingPreview.trade_receivables
                : 'Bank Account';
        }
      }

      function syncRowFieldNames() {
        const fields = {
          '.product-select': 'product_id',
          '.item-name': 'item_name',
          '.item-description': 'description',
          '.hsn-code': 'hsn_code',
          '.model-number': 'model_number',
          '.unit-name': 'unit_name',
          '.lead-time': 'lead_time',
          '.serial-numbers': 'serial_numbers',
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
          const unitName = product.unit_name || product.unit?.name || 'PCS';
          const modelLabel = product.model_no ? ` [${product.model_no}]` : '';
          html += `
            <option value="${product.id}"
              data-name="${escapeHtml(product.name || '')}"
              data-description="${escapeHtml(product.description || '')}"
              data-mrp="${product.mrp || 0}"
              data-listing-price="${product.listing_price || product.sales_price || 0}"
              data-selling-price="${product.listing_price || product.sales_price || 0}"
              data-dealer-price="${product.dealer_price || 0}"
              data-reseller-price="${product.reseller_price || 0}"
              data-price15="${product.price_15 || 0}"
              data-price20="${product.price_20 || 0}"
              data-price25="${product.price_25 || 0}"
              data-price30="${product.price_30 || 0}"
              data-price40="${product.price_40 || 0}"
              data-price50="${product.price_50 || 0}"
              data-price55="${product.price_55 || 0}"
              data-invoice-group="${escapeHtml(product.invoice_group || 'professional')}"
              data-serialized="${product.is_serialized ? '1' : '0'}"
              data-tax="${product.tax_percent || 0}"
              data-hsn="${escapeHtml(product.hsn_sac_code || '')}"
              data-model="${escapeHtml(product.model_no || '')}"
              data-unit="${escapeHtml(unitName)}"
              data-stock="${product.current_stock || 0}"
              ${String(selectedId) === String(product.id) ? 'selected' : ''}>
              ${escapeHtml(product.name || '')}${escapeHtml(modelLabel)} (${product.current_stock || 0})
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

      function selectedPriceForOption(option, row = null) {
        if (!option) return 0;

        const priceType = row?.querySelector('.price-type')?.value || 'listing_price';
        const product = branchProducts.find(item => String(item.id) === String(option.value));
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
          mrp: option.dataset?.mrp,
          listing_price: option.dataset?.listingPrice ?? option.dataset?.sellingPrice,
          dealer_price: option.dataset?.dealerPrice,
          reseller_price: option.dataset?.resellerPrice,
          price_15: option.dataset?.price15,
          price_20: option.dataset?.price20,
          price_25: option.dataset?.price25,
          price_30: option.dataset?.price30,
          price_40: option.dataset?.price40,
          price_50: option.dataset?.price50,
          price_55: option.dataset?.price55,
        };

        return Number(prices[priceType] ?? 0);
      }

      function fillAllProductSelects() {
        tbody.querySelectorAll('.product-select').forEach(select => {
          renderProductOptions(select, select.value || '');
        });
      }

      function stockBadgeClass(stock) {
        const qty = Number(stock || 0);
        if (qty <= 0) return 'stock-badge stock-display out-stock';
        if (qty <= 5) return 'stock-badge stock-display low-stock';
        return 'stock-badge stock-display';
      }

      function updateStockDisplay(row, stock) {
        const badge = row.querySelector('.stock-display');
        if (!badge) return;

        const qty = Number(stock || 0);
        badge.className = stockBadgeClass(qty);
        badge.textContent = `Stock: ${qty}`;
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

      function setUnitDetails(row, unitName = 'PCS') {
        const resolvedUnit = unitName || 'PCS';
        const unitInput = row.querySelector('.unit-name');
        const unitBadge = row.querySelector('.unit-badge');
        if (unitInput) unitInput.value = resolvedUnit;
        if (unitBadge) unitBadge.textContent = resolvedUnit;
      }

      function setTaxNote(row, taxPercent, taxAmount) {
        const note = row.querySelector('.tax-note');
        if (!note) return;

        if (currentTaxLabel() === 'CGST/SGST') {
          const halfPercent = taxPercent / 2;
          const halfAmount = taxAmount / 2;
          note.innerHTML =
            `CGST: ${money(halfPercent)}% | ${money(halfAmount)}<br>` +
            `SGST: ${money(halfPercent)}% | ${money(halfAmount)}`;
          return;
        }

        note.textContent = `IGST: ${money(taxPercent)}% | ${money(taxAmount)}`;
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

      function setModelLookupHint(row, message = '', type = '') {
        const hint = row?.querySelector('.model-lookup-hint');
        if (!hint) return;
        hint.textContent = message || '';
        hint.classList.remove('is-error', 'is-success');
        if (type) hint.classList.add(type === 'error' ? 'is-error' : 'is-success');
      }

      function hideModelTypeahead(row) {
        const list = row?.querySelector('.model-typeahead-list');
        if (!list) return;
        list.innerHTML = '';
        list.classList.add('d-none');
      }

      function fillRowFromSelectedProduct(row, option) {
        if (!option || !option.value) {
          row.querySelector('.item-name').value = '';
          row.querySelector('.item-description').value = '';
          row.querySelector('.unit-price').value = 0;
          row.querySelector('.tax-percent').value = 0;
          row.querySelector('.hsn-code').value = '';
          setUnitDetails(row, 'PCS');
          updateStockDisplay(row, 0);
          recalcRow(row, 'percent');
          return;
        }

        row.querySelector('.item-name').value = option.dataset?.name || '';
        row.querySelector('.item-description').value = option.dataset?.description || '';
        applyProductPricing(row, option);
        row.querySelector('.tax-percent').value = Number(option.dataset?.tax || 0);
        row.querySelector('.hsn-code').value = option.dataset?.hsn || '';
        if (option.dataset?.model) {
          row.querySelector('.model-number').value = option.dataset.model;
        }
        setUnitDetails(row, option.dataset?.unit || 'PCS');
        updateStockDisplay(row, option.dataset?.stock || 0);
        setModelLookupHint(row, `Selected: ${option.dataset?.name || 'product'}`, 'success');
        hideModelTypeahead(row);
        markCustomTaxable(row, false);
        const finalTotalInput = row.querySelector('.final-total');
        if (finalTotalInput) finalTotalInput.value = '';
        rememberRowQty(row);
        recalcRow(row, 'taxable');
      }

      function fillRowFromProductData(row, product) {
        if (!row || !product) return;

        const select = row.querySelector('.product-select');
        renderProductOptions(select, product.id);

        if (select) {
          select.value = String(product.id);
        }

        const option = select?.selectedOptions?.[0];
        if (option && option.value) {
          fillRowFromSelectedProduct(row, option);
          return;
        }

        // Fallback if option attributes failed to render
        row.querySelector('.item-name').value = product.name || '';
        row.querySelector('.item-description').value = product.description || '';
        row.querySelector('.model-number').value = product.model_no || '';
        row.querySelector('.hsn-code').value = product.hsn_sac_code || '';
        row.querySelector('.tax-percent').value = Number(product.tax_percent || 0);

        applyProductPricing(row, option);
        setUnitDetails(row, product.unit_name || product.unit?.name || 'PCS');
        updateStockDisplay(row, product.current_stock || 0);
        setModelLookupHint(row, `Selected: ${product.name || 'product'}`, 'success');
        hideModelTypeahead(row);
        recalcRow(row, 'taxable');
      }

      function resolveSavedProductId(item) {
        if (item?.product_id) return item.product_id;

        const matches = findProductsByModel(item?.model_number, 1);
        return matches[0]?.id || '';
      }

      function applyItemToRow(row, item) {
        const select = row.querySelector('.product-select');
        const productId = resolveSavedProductId(item);
        renderProductOptions(select, productId);
        if (select && productId) select.value = String(productId);

        const option = select?.selectedOptions?.[0];
        const setVal = (selector, value) => {
          const input = row.querySelector(selector);
          if (input) input.value = value ?? '';
        };
        setVal('.item-name', item.item_name || option?.dataset?.name || '');
        setVal('.item-description', item.description || option?.dataset?.description || '');
        setVal('.hsn-code', item.hsn_code || option?.dataset?.hsn || '');
        setVal('.model-number', item.model_number || option?.dataset?.model || '');
        setVal('.lead-time', item.lead_time ?? '');
        setVal('.serial-numbers', item.serial_numbers || '');
        setVal('.qty', item.qty || 1);
        setVal('.price-type', item.price_type || defaultPriceType());
        setVal('.unit-price', money(item.unit_price ?? item.rate ?? 0));
        setVal('.discount-percent', money(item.discount_percent ?? 0));
        setVal('.discount-amount', money(item.discount_amount ?? 0));
        setVal('.taxable-value', money(item.taxable_value ?? 0));
        setVal('.tax-type', normalizeInvoiceTaxLabel(item.tax_type || item.tax_label));
        setVal('.tax-percent', money(item.tax_percent ?? option?.dataset?.tax ?? 0));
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

      function restoreRecalcSource(item) {
        if (num(item?.taxable_value) > 0) {
          return 'taxable';
        }
        if (num(item?.discount_amount) > 0) {
          return 'discount_amount';
        }

        return 'percent';
      }

      function applyInitialItems() {
        if (!hasInitialItems) return;

        while (tbody.querySelectorAll('tr').length < initialItems.length) {
          addRow();
        }

        tbody.querySelectorAll('tr').forEach((row, index) => {
          const item = initialItems[index];
          if (item) {
            applyItemToRow(row, item);
          }
        });

        syncRowFieldNames();
        renumberRows();
        calculateTotals();
      }

      function applyPricingModeToRows() {
        tbody.querySelectorAll('tr').forEach(row => {
          const priceType = row.querySelector('.price-type');
          if (priceType) priceType.value = defaultPriceType();
          const select = row.querySelector('.product-select');
          const option = select?.selectedOptions?.[0];
          if (select?.value && option) {
            fillRowFromSelectedProduct(row, option);
          }
        });
        PosInvoicePricing.syncLineDiscountVisibility(itemsTable);
      }

      function syncPaidAmountMode(forceTotal = false) {
        if (!paidAmountInput) return;

        if (isCreditMode()) {
          paidAmountInput.value = '0.00';
          paidAmountInput.readOnly = true;
          paidAmountInput.classList.add('bg-label-secondary');
          return;
        }

        paidAmountInput.readOnly = false;
        paidAmountInput.classList.remove('bg-label-secondary');

        if (forceTotal && paidAmountInput.value !== '') paidAmountInput.value = money(paidAmountInput.value);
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

      function serializeRows() {
        return Array.from(tbody.querySelectorAll('tr')).map(row => ({
          product_id: row.querySelector('.product-select')?.value || null,
          item_name: row.querySelector('.item-name')?.value || '',
          description: row.querySelector('.item-description')?.value || '',
          hsn_code: row.querySelector('.hsn-code')?.value || '',
          model_number: row.querySelector('.model-number')?.value || '',
          lead_time: row.querySelector('.lead-time')?.value || '',
          serial_numbers: row.querySelector('.serial-numbers')?.value || '',
          unit_name: row.querySelector('.unit-name')?.value || 'PCS',
          price_type: row.querySelector('.price-type')?.value || 'listing_price',
          qty: row.querySelector('.qty')?.value || 1,
          unit_price: row.querySelector('.unit-price')?.value || 0,
          discount_percent: row.querySelector('.discount-percent')?.value || 0,
          discount_amount: row.querySelector('.discount-amount')?.value || 0,
          taxable_value: (row.dataset.taxableValue ?? row.querySelector('.taxable-value')?.value) || 0,
          final_total: row.querySelector('.final-total')?.value || '',
          tax_type: row.querySelector('.tax-type')?.value || currentTaxLabel(),
          tax_percent: row.querySelector('.tax-percent')?.value || 0,
        })).filter(item => item.product_id || item.item_name);
      }

      async function loadBranchProducts(branchId) {
        if (!branchId) {
          branchProducts = [];
          fillAllProductSelects();
          tbody.querySelectorAll('tr').forEach(row => updateStockDisplay(row, 0));
          return;
        }

        const response = await fetch(
          `<?php echo e(route($rolePrefix . '.invoices.branch-products', $rolePrefix === 'admin' ? [] : ['branch' => request()->route('branch') ?: ($selectedBranchId ?? null)])); ?>?branch_id=${branchId}`, {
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
          const option = select?.selectedOptions?.[0];
          updateStockDisplay(row, option?.dataset?.stock || 0);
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
        setFieldValue(qtyInputSafe(row), qty);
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

      function qtyInputSafe(row) {
        return row.querySelector('.qty');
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
        const courierCharge = Math.max(0, round2(courierInput?.value));
        const installationCharge = Math.max(0, round2(document.getElementById('installation_charge')?.value));
        const transportCharge = Math.max(0, round2(document.getElementById('transport_charge')?.value));
        const freightCharge = Math.max(0, round2(document.getElementById('freight_charge')?.value));
        const packingCharge = Math.max(0, round2(document.getElementById('packing_charge')?.value));
        const woodenPackingCharge = Math.max(0, round2(document.getElementById('wooden_packing_charge')?.value));
        const chargesTotal = round2(courierCharge + installationCharge + transportCharge + freightCharge + packingCharge + woodenPackingCharge);
        const chargesTax = round2(chargesTotal * 0.18);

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

        const selectedRows = Array.from(tbody.querySelectorAll('tr'))
          .filter(row => row.querySelector('.product-select')?.value);
        const domesticOnly = selectedRows.length > 0
          && selectedRows.every(row => String(row.dataset.invoiceGroup || '').toLowerCase() === 'domestic');
        const cashDiscountInput = document.getElementById('cash_discount');
        document.querySelectorAll('.cash-discount-field, .cash-discount-summary')
          .forEach(element => element.classList.toggle('d-none', !domesticOnly));
        if (!domesticOnly && cashDiscountInput) cashDiscountInput.value = '0.00';
        const cashDiscount = domesticOnly
          ? Math.min(rawGrandTotal, Math.max(0, round2(cashDiscountInput?.value)))
          : 0;
        rawGrandTotal = round2(rawGrandTotal - cashDiscount);

        const rawWithCharges = round2(rawGrandTotal + chargesTotal + chargesTax);
        const roundedGrandTotal = Math.round(rawWithCharges);
        const roundOff = roundedGrandTotal - rawWithCharges;

        document.getElementById('subtotal').textContent = money(subtotal);
        document.getElementById('discount_total').textContent = money(discountTotal);
        document.getElementById('taxable_total').textContent = money(taxableTotal);
        document.getElementById('tax_total').textContent = money(taxTotal + chargesTax);
        const cashDiscountDisplay = document.getElementById('cash_discount_total');
        if (cashDiscountDisplay) cashDiscountDisplay.textContent = money(cashDiscount);
        document.getElementById('courier_total').textContent = money(courierCharge);
        document.getElementById('freight_total').textContent = money(freightCharge);
        document.getElementById('packing_total').textContent = money(packingCharge);
        document.getElementById('round_off').textContent = money(roundOff);
        document.getElementById('grand_total').textContent = money(roundedGrandTotal);
        const advanceApplied = num(advanceAppliedInput?.value || 0);
        const tdsAmount = num(tdsAmountInput?.value || 0);
        const shouldAutoFillPaid = !isCreditMode()
          && String(statusSelect?.value || '').toLowerCase() === 'paid'
          && (receivedAmount() <= 0 || paidAmountInput?.dataset?.autoPaid === '1');

        if (shouldAutoFillPaid && paidAmountInput) {
          paidAmountInput.value = money(Math.max(0, roundedGrandTotal - advanceApplied - tdsAmount));
          paidAmountInput.dataset.autoPaid = '1';
        }

        const received = isCreditMode() ? 0 : receivedAmount();
        document.getElementById('received_total').textContent = money(received);
        document.getElementById('balance_total').textContent = money(Math.max(0, roundedGrandTotal - received - advanceApplied - tdsAmount));
        syncInvoiceTds(taxableTotal, roundedGrandTotal);
        syncPaidAmountMode(false);
        syncAccountingPreview();
      }

      function syncInvoiceTds(taxableTotal, grandTotal) {
        const taxable = num(taxableTotal);
        const total = num(grandTotal);
        const visible = taxable >= 50000 || num(tdsAmountInput?.value) > 0 || num(tdsPercentInput?.value) > 0;
        form.querySelectorAll('.tds-invoice-box').forEach(box => box.classList.toggle('d-none', !visible));
        if (!visible) {
          if (tdsPercentInput) tdsPercentInput.value = '0';
          if (tdsAmountInput) tdsAmountInput.value = '0';
          lastTdsSource = 'none';
          return;
        }

        let tdsPercent = num(tdsPercentInput?.value);
        let tdsAmount = num(tdsAmountInput?.value);

        if (lastTdsSource === 'percent' && tdsPercent > 0) {
          tdsAmount = Math.min(taxable, (taxable * tdsPercent) / 100);
          if (tdsAmountInput && document.activeElement !== tdsAmountInput) {
            tdsAmountInput.value = money(tdsAmount);
          }
        } else if (lastTdsSource === 'amount' && tdsAmount > 0) {
          tdsAmount = Math.min(tdsAmount, taxable);
          tdsPercent = taxable > 0 ? (tdsAmount / taxable) * 100 : 0;
          if (tdsAmountInput && document.activeElement !== tdsAmountInput) {
            tdsAmountInput.value = money(tdsAmount);
          }
          if (tdsPercentInput && document.activeElement !== tdsPercentInput) {
            tdsPercentInput.value = money(tdsPercent);
          }
        }
      }

      function clearRow(row) {
        const select = row.querySelector('.product-select');
        if (select) {
          renderProductOptions(select);
          select.value = '';
        }
        row.querySelector('.item-name').value = '';
        row.querySelector('.item-description').value = '';
        row.querySelector('.qty').value = 1;
        row.querySelector('.unit-price').value = 0;
        row.querySelector('.discount-percent').value = 0;
        row.querySelector('.discount-amount').value = 0;
        row.querySelector('.taxable-value').value = 0;
        row.querySelector('.tax-percent').value = 0;
        row.querySelector('.hsn-code').value = '';
        row.querySelector('.model-number').value = '';
        setUnitDetails(row, 'PCS');
        updateStockDisplay(row, 0);
        setModelLookupHint(row, '');
        hideModelTypeahead(row);
        recalcRow(row, 'percent');
      }

      function addRow() {
        const row = document.createElement('tr');
        row.innerHTML = `
          <td class="row-no row-number">${tbody.querySelectorAll('tr').length + 1}</td>
          <td class="cell-pad">
            <div class="item-title-wrap">
              <div class="mb-2 model-lookup-wrap">
                <div class="meta-label">Model No</div>
                <input type="text" name="items[${rowIndex}][model_number]" class="form-control model-number" placeholder="Type model number" autocomplete="off">
                <div class="model-typeahead-list list-group position-absolute bg-white shadow w-100 d-none"></div>
                <div class="model-lookup-hint"></div>
              </div>
              <select name="items[${rowIndex}][product_id]" class="form-select product-select mb-2">
                <option value="">Select Product</option>
              </select>
              <input type="hidden" name="items[${rowIndex}][item_name]" class="item-name" value="">
              <input type="hidden" name="items[${rowIndex}][description]" class="item-description" value="">
              <div class="item-badges">
                <div class="stock-badge stock-display">Stock: 0</div>
                <div class="invoice-group-badge invoice-group-display d-none"></div>
              </div>
              <div class="item-meta-grid">
                <div><div class="meta-label">HSN</div><input type="text" name="items[${rowIndex}][hsn_code]" class="form-control hsn-code" placeholder="HSN"></div>
                <div><div class="meta-label">Serial Number(s)</div><input type="text" name="items[${rowIndex}][serial_numbers]" class="form-control serial-numbers" placeholder="Required if serialized"></div>
              </div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <input type="hidden" name="items[${rowIndex}][unit_name]" class="unit-name" value="PCS">
              <input type="text" inputmode="numeric" min="1" name="items[${rowIndex}][qty]" class="form-control qty" value="1" required>
              <span class="unit-badge">PCS</span>
            </div>
            <div class="mt-2">
              <small class="text-muted">Price Type</small>
              <select name="items[${rowIndex}][price_type]" class="form-select price-type mb-2">
                <option value="mrp" selected>MRP</option>
                <option value="listing_price">Listing Price</option>
                <option value="dealer_price">Dealer Price</option>
                <option value="reseller_price">Reseller Price</option>
                <option value="price_15">15% Rate</option><option value="price_20">20% Rate</option><option value="price_25">25% Rate</option>
                <option value="price_30">30% Rate</option><option value="price_40">40% Rate</option>
                <option value="price_50">50% Rate</option><option value="price_55">55% Rate</option>
              </select>
              <small class="text-muted">Unit Price</small>
              <input type="text" inputmode="decimal" min="0" name="items[${rowIndex}][unit_price]" class="form-control unit-price js-money" value="0.00">
            </div>
          </td>
          <td class="cell-pad line-discount-col">
            <input type="text" inputmode="decimal" min="0" max="99" name="items[${rowIndex}][discount_percent]" class="form-control discount-percent js-money" value="0.00" placeholder="%">
          </td>
          <td class="cell-pad line-discount-col">
            <input type="text" inputmode="decimal" min="0" name="items[${rowIndex}][discount_amount]" class="form-control discount-amount js-money" value="0.00">
          </td>
          <td class="cell-pad">
            <input type="text" inputmode="decimal" min="0" name="items[${rowIndex}][taxable_value]" class="form-control taxable-value js-money" value="0.00" readonly>
          </td>
          <td class="cell-pad">
            <div class="stack-field">
              <input type="hidden" name="items[${rowIndex}][tax_type]" class="tax-type" value="${currentTaxLabel()}">
              <input type="text" inputmode="decimal" min="0" max="100" name="items[${rowIndex}][tax_percent]" class="form-control tax-percent js-money" value="0.00" placeholder="Tax %">
              <div class="tax-note">${currentTaxLabel()}: 0.00% | 0.00</div>
            </div>
          </td>
          <td class="cell-pad">
            <div class="inline-box">
              <span class="amount-prefix">Rs</span>
              <input type="text" class="form-control line-total" value="0.00" readonly>
            </div>
            <div class="mt-2">
              <small class="text-muted">Direct Total incl. GST</small>
              <input type="text" inputmode="decimal" min="0" name="items[${rowIndex}][final_total]" class="form-control final-total js-money" placeholder="Final total" value="">
            </div>
          </td>
          <td class="cell-pad text-center">
            <button type="button" class="action-btn action-btn-remove remove-row" title="Remove"><i class="icon-base ti tabler-trash"></i></button>
          </td>
        `;

        tbody.appendChild(row);
        row.querySelector('.price-type').value = defaultPriceType();
        renderProductOptions(row.querySelector('.product-select'));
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

        taxSelect.value = isTamilNaduState(state) ? 'CGST/SGST' : 'IGST';
        tbody.querySelectorAll('.tax-type').forEach(input => input.value = taxSelect.value);
        tbody.querySelectorAll('tr').forEach(row => recalcRow(row, 'taxable'));
      }

      function normalizeModel(value) {
        return String(value || '').trim().toUpperCase().replace(/[\s\-_]/g, '');
      }

      function findProductsByModel(modelNumber, limit = 12) {
        const normalized = normalizeModel(modelNumber);
        if (!normalized || normalized.length < 1) return [];

        const exact = [];
        const startsWith = [];
        const contains = [];

        branchProducts.forEach(product => {
          const model = normalizeModel(product.model_no);
          if (!model) return;

          if (model === normalized) {
            exact.push(product);
          } else if (model.startsWith(normalized)) {
            startsWith.push(product);
          } else if (model.includes(normalized)) {
            contains.push(product);
          }
        });

        return [...exact, ...startsWith, ...contains].slice(0, limit);
      }

      function findProductByModel(modelNumber) {
        const matches = findProductsByModel(modelNumber, 20);
        if (!matches.length) return null;

        const normalized = normalizeModel(modelNumber);
        const exact = matches.find(product => normalizeModel(product.model_no) === normalized);
        if (exact) return exact;

        // Auto-select only when a single unambiguous match remains
        return matches.length === 1 ? matches[0] : null;
      }

      function showModelTypeahead(row, products) {
        const list = row?.querySelector('.model-typeahead-list');
        if (!list) return;

        list.innerHTML = '';

        if (!products.length) {
          list.classList.add('d-none');
          return;
        }

        products.forEach(product => {
          const option = document.createElement('button');
          option.type = 'button';
          option.className = 'list-group-item list-group-item-action';
          option.innerHTML = `
            <strong>${escapeHtml(product.model_no || '-')}</strong>
            <small>${escapeHtml(product.name || '')} | Stock: ${product.current_stock || 0}</small>
          `;
          option.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            fillRowFromProductData(row, product);
          });
          list.appendChild(option);
        });

        list.classList.remove('d-none');
      }

      function fillRowFromModel(row, { autoSelectOnly = false, showSuggestions = true } = {}) {
        const modelInput = row?.querySelector('.model-number');
        const query = String(modelInput?.value || '').trim();

        if (!query) {
          hideModelTypeahead(row);
          setModelLookupHint(row, '');
          return;
        }

        if (!branchProducts.length) {
          hideModelTypeahead(row);
          setModelLookupHint(row, 'No products loaded for this branch. Select branch first.', 'error');
          return;
        }

        const matches = findProductsByModel(query);
        const exactOrUnique = findProductByModel(query);

        if (exactOrUnique) {
          if (!autoSelectOnly || normalizeModel(exactOrUnique.model_no) === normalizeModel(query) || matches.length === 1) {
            fillRowFromProductData(row, exactOrUnique);
            return;
          }
        }

        if (showSuggestions) {
          showModelTypeahead(row, matches);
        }

        if (!matches.length) {
          setModelLookupHint(row, 'No product found for this model number', 'error');
        } else if (matches.length > 1) {
          setModelLookupHint(row, `${matches.length} matches — select a product`, '');
        } else {
          setModelLookupHint(row, '');
        }
      }

      function syncDealerCodeFromSelect() {
        const option = dealerSelect?.selectedOptions?.[0];
        if (dealerCodeInput && option?.dataset?.code) {
          dealerCodeInput.value = option.dataset.code;
        }
      }

      function selectDealerByCode(code) {
        const normalized = String(code || '').trim().toUpperCase();
        if (!normalized || !dealerSelect) return false;

        const option = Array.from(dealerSelect.options).find(item => String(item.dataset?.code || '').trim().toUpperCase() === normalized);
        if (!option) return false;

        dealerSelect.value = option.value;
        fillCustomerFromDealer(option);
        updateTaxLabelByState();
        applyPricingModeToRows();
        syncPaidAmountMode(false);
        return true;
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

        if (e.target.id === 'tax_label') {
          e.stopImmediatePropagation();
          tbody.querySelectorAll('.tax-type').forEach(input => input.value = e.target.value);
          tbody.querySelectorAll('tr').forEach(row => recalcRow(row, 'taxable'));
          return;
        }

        if (e.target.id === 'dealer_id') {
          e.stopImmediatePropagation();
          fillCustomerFromDealer(e.target.selectedOptions[0]);
          syncDealerCodeFromSelect();
          updateTaxLabelByState();
          applyPricingModeToRows();
          syncPaidAmountMode(false);
          return;
        }

        if (e.target.id === 'customer_state') {
          e.stopImmediatePropagation();
          updateTaxLabelByState();
          return;
        }

        if (e.target.name === 'payment_mode') {
          e.stopImmediatePropagation();
          syncPaidAmountMode(true);
          calculateTotals();
          return;
        }

        if (e.target.name === 'status') {
          calculateTotals();
        }
      }, true);

      document.addEventListener('input', function(e) {
        if (e.target === paidAmountInput) {
          paidAmountInput.dataset.autoPaid = '0';
          calculateTotals();
          syncAccountingPreview();
          return;
        }

        if (e.target.classList.contains('additional-charge') || e.target.name === 'overall_tax_percent' || e.target.name === 'cash_discount') {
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
          fillRowFromModel(row, { showSuggestions: true });
          return;
        }

      }, true);

      document.addEventListener('keydown', function(e) {
        if (!e.target.classList.contains('model-number')) return;
        if (e.key !== 'Enter') return;

        e.preventDefault();
        e.stopImmediatePropagation();
        const row = e.target.closest('tr');
        fillRowFromModel(row, { autoSelectOnly: false, showSuggestions: true });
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
          // Delay so typeahead click can register before list hides
          setTimeout(() => {
            if (row.querySelector('.model-typeahead-list:hover')) return;
            fillRowFromModel(row, { autoSelectOnly: true, showSuggestions: false });
            hideModelTypeahead(row);
          }, 180);
        }
      }, true);

      document.addEventListener('click', function(e) {
        if (e.target.closest('.model-lookup-wrap')) return;
        document.querySelectorAll('.model-typeahead-list').forEach(list => {
          list.innerHTML = '';
          list.classList.add('d-none');
        });
      });

      customerPhoneInput?.addEventListener('input', function() {
        clearTimeout(customerLookupTimer);
        customerLookupTimer = setTimeout(() => lookupCustomerByPhone(this.value), 350);
      });

      customerPhoneInput?.addEventListener('blur', function() {
        lookupCustomerByPhone(this.value);
      });

      dealerCodeInput?.addEventListener('change', function() {
        selectDealerByCode(this.value);
      });

      dealerCodeInput?.addEventListener('blur', function() {
        selectDealerByCode(this.value);
      });

      customerNameInput?.addEventListener('blur', function() {
        if (!dealerSelect?.value && !customerPhoneInput?.value) {
          updateAvailableAdvance(0);
        }
      });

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

      courierInput?.addEventListener('blur', function() {
        this.value = money(this.value || 0);
        calculateTotals();
      });

      paymentModeSelect?.addEventListener('change', function() {
        syncAccountingPreview();
      });

      advanceAppliedInput?.addEventListener('input', function() {
        syncPaidAmountMode(false);
        syncAccountingPreview();
      });
      tdsAmountInput?.addEventListener('input', function() {
        lastTdsSource = 'amount';
        calculateTotals();
        syncPaidAmountMode(false);
        syncAccountingPreview();
      });
      tdsPercentInput?.addEventListener('input', function() {
        lastTdsSource = 'percent';
        calculateTotals();
        syncPaidAmountMode(false);
        syncAccountingPreview();
      });

      form.addEventListener('submit', function(e) {
        e.preventDefault();
        e.stopImmediatePropagation();

        if (isSubmitting || isConfirmingSubmit) {
          Swal.fire({
            icon: 'warning',
            title: 'Already saving',
            text: 'Please wait for the current invoice save to finish.'
          });
          return;
        }

        syncRowFieldNames();
        keepItemLeadTimesIndependent();
        syncDocumentLeadTime();

        if (branchSelect && !branchSelect.value) {
          Swal.fire({
            icon: 'warning',
            title: 'Branch required',
            text: 'Please select branch.'
          });
          return;
        }

        let stockError = null;
        tbody.querySelectorAll('tr').forEach((row, index) => {
          const select = row.querySelector('.product-select');
          const qty = Number(row.querySelector('.qty')?.value || 0);
          const stock = Number(select?.selectedOptions?.[0]?.dataset?.stock || 0);
          const productName = select?.selectedOptions?.[0]?.dataset?.name || `Row ${index + 1}`;

          if (select?.value && qty > stock) {
            stockError = `${productName} stock only ${stock}. Entered qty ${qty}.`;
          }
        });

        if (stockError) {
          Swal.fire({
            icon: 'error',
            title: 'Insufficient stock',
            text: stockError
          });
          return;
        }

        if (itemsPayloadInput) {
          itemsPayloadInput.value = JSON.stringify(serializeRows());
        }

        calculateTotals();
        normalizePaymentSubmission();

        isConfirmingSubmit = true;
        Swal.fire({
          title: 'Are you sure?',
          text: <?php echo json_encode($isEdit ? 'You want to update this invoice. Added items will be saved on the same invoice.' : 'You want to save this invoice.', 15, 512) ?>,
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

            if (itemsPayloadInput) {
              itemsPayloadInput.value = JSON.stringify(serializeRows());
            }
            normalizePaymentSubmission();
            HTMLFormElement.prototype.submit.call(form);
          }
        });
      }, true);

      const finishFormInit = () => {
        restoring = true;
        try {
          if (hasInitialItems) {
            applyInitialItems();
          } else {
            fillAllProductSelects();
            tbody.querySelectorAll('tr').forEach(row => {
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
          if (dealerSelect?.selectedOptions?.[0]?.value) {
            if (!hasInitialItems) {
              fillCustomerFromDealer(dealerSelect.selectedOptions[0]);
              applyPricingModeToRows();
            }
          }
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
          syncPaidAmountMode(!paidAmountInput?.value);
          syncAccountingPreview();

          if (dealerSelect?.selectedOptions?.[0]?.dataset?.advanceBalance) {
            updateAvailableAdvance(dealerSelect.selectedOptions[0].dataset.advanceBalance);
          } else {
            updateAvailableAdvance(0);
          }
        } finally {
          restoring = false;
        }
      };

      // Restore selected items only after the branch product list is available.
      const initialBranchId = branchSelect?.value || document.getElementById('branch_id')?.value;
      if (initialBranchId && branchProducts.length === 0) {
        loadBranchProducts(initialBranchId).then(finishFormInit).catch(() => finishFormInit());
      } else {
        finishFormInit();
      }

      calculateTotals();
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', bootInvoiceForm);
    } else {
      bootInvoiceForm();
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
            <input type="text" inputmode="decimal" min="0" class="form-control final-total js-money" placeholder="Final total">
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

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/invoices/create.blade.php ENDPATH**/ ?>