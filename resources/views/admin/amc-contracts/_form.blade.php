@php($contract = $amcContract ?? null)
<div class="row g-3">
  <div class="col-md-4">
    <label class="form-label">Branch *</label>
    <select name="branch_id" class="form-select" required>
      <option value="">Select</option>
      @foreach($branches as $branch)
        <option value="{{ $branch->id }}" @selected((string) old('branch_id', $contract->branch_id ?? '') === (string) $branch->id)>{{ $branch->name }}</option>
      @endforeach
    </select>
  </div>
  <div class="col-md-8">
    <label class="form-label">Customer *</label>
    <select name="customer_id" class="form-select" required>
      <option value="">Select customer</option>
      @foreach($customers as $customer)
        <option value="{{ $customer->id }}" @selected((string) old('customer_id', $contract->customer_id ?? '') === (string) $customer->id)>{{ $customer->name }} · {{ $customer->phone }}</option>
      @endforeach
    </select>
  </div>
  <div class="col-md-6">
    <label class="form-label">Inventory Product</label>
    <select name="product_id" id="amc_product" class="form-select">
      <option value="">Manual product</option>
      @foreach($products as $product)
        <option value="{{ $product->id }}"
          data-model="{{ $product->model_no }}"
          data-name="{{ $product->name }}"
          @selected((string) old('product_id', $contract->product_id ?? '') === (string) $product->id)>
          {{ $product->name }} · {{ $product->model_no }}
        </option>
      @endforeach
    </select>
  </div>
  <div class="col-md-6">
    <label class="form-label">Manual Product Name</label>
    <input type="text" id="amc_product_name" name="product_name" class="form-control" value="{{ old('product_name', $contract->product_name ?? '') }}">
  </div>
  <div class="col-md-6">
    <label class="form-label">Model Number</label>
    <input id="amc_model" type="text" name="model_number" class="form-control" list="amc-model-list" autocomplete="off" value="{{ old('model_number', $contract->model_number ?? '') }}">
    <datalist id="amc-model-list">
      @foreach($products as $product)
        @if($product->model_no)
          <option value="{{ $product->model_no }}">{{ $product->name }}</option>
        @endif
      @endforeach
    </datalist>
    <small class="text-muted">Type a model number to auto-select the product.</small>
  </div>
  <div class="col-md-6">
    <label class="form-label">Serial Number *</label>
    <input type="text" name="serial_number" class="form-control" required value="{{ old('serial_number', $contract->serial_number ?? '') }}">
  </div>
  <div class="col-md-3">
    <label class="form-label">Start Date *</label>
    <input type="date" name="start_date" class="form-control" required value="{{ old('start_date', optional($contract->start_date ?? null)->format('Y-m-d') ?? today()->format('Y-m-d')) }}">
  </div>
  <div class="col-md-3">
    <label class="form-label">End Date *</label>
    <input type="date" name="end_date" class="form-control" required value="{{ old('end_date', optional($contract->end_date ?? null)->format('Y-m-d') ?? today()->addYear()->format('Y-m-d')) }}">
  </div>
  <div class="col-md-2">
    <label class="form-label">Reminder Days</label>
    <input type="number" name="reminder_days" min="1" max="365" class="form-control" value="{{ old('reminder_days', $contract->reminder_days ?? 30) }}">
  </div>
  <div class="col-md-2">
    <label class="form-label">AMC Amount</label>
    <input type="number" name="amount" min="0" step="0.01" class="form-control" value="{{ old('amount', $contract->amount ?? 0) }}">
  </div>
  <div class="col-md-2">
    <label class="form-label">Status</label>
    <select name="status" class="form-select">
      @foreach(['active','expired','cancelled','renewed'] as $status)
        <option value="{{ $status }}" @selected(old('status', $contract->status ?? 'active') === $status)>{{ ucfirst($status) }}</option>
      @endforeach
    </select>
  </div>
  <div class="col-md-6">
    <label class="form-label">Coverage Details</label>
    <textarea name="coverage_details" rows="4" class="form-control">{{ old('coverage_details', $contract->coverage_details ?? '') }}</textarea>
  </div>
  <div class="col-md-6">
    <label class="form-label">Notes</label>
    <textarea name="notes" rows="4" class="form-control">{{ old('notes', $contract->notes ?? '') }}</textarea>
  </div>
</div>
