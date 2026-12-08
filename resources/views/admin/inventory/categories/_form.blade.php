<div class="mb-3">
  <label class="form-label">Category Name</label>
  <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
    value="{{ old('name', $category->name) }}" required>
  @error('name')
    <div class="invalid-feedback">{{ $message }}</div>
  @enderror
</div>

<div class="mb-4">
  <label class="form-label">Code</label>
  <input type="text" name="code" class="form-control @error('code') is-invalid @enderror"
    value="{{ old('code', $category->code) }}" required>
  @error('code')
    <div class="invalid-feedback">{{ $message }}</div>
  @enderror
</div>

<div class="border rounded p-3 mb-4">
  <h6 class="mb-1">Product price fields</h6>
  <p class="text-muted small mb-3">Only enabled prices will appear when products in this category are created or edited.</p>

  <div class="row g-3">
    @foreach (\App\Models\ProductCategory::PRICE_FIELDS as $field => $label)
      <div class="col-sm-6">
        <div class="form-check form-switch">
          <input type="hidden" name="enable_{{ $field }}" value="0">
          <input class="form-check-input" type="checkbox" name="enable_{{ $field }}" value="1"
            id="enable_{{ $field }}"
            @checked(old('enable_' . $field, $category->exists ? $category->{'enable_' . $field} : true))>
          <label class="form-check-label" for="enable_{{ $field }}">{{ $label }}</label>
        </div>
      </div>
    @endforeach
  </div>
</div>

<input type="hidden" name="status" value="0">
<div class="form-check form-switch mb-4">
  <input class="form-check-input" type="checkbox" name="status" value="1" id="category_status"
    @checked(old('status', $category->status ?? true))>
  <label class="form-check-label" for="category_status">Active Category</label>
</div>
