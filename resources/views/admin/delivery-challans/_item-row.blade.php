<tr class="challan-item-row">
  <td>
    <input type="hidden" name="items[{{ $index }}][invoice_item_id]" class="invoice-item-id"
      value="{{ $line['invoice_item_id'] ?? '' }}">
    <input type="hidden" name="items[{{ $index }}][is_manual]" class="manual-item"
      value="{{ !empty($line['is_manual']) ? 1 : 0 }}">
    <select name="items[{{ $index }}][product_id]" class="form-select form-select-sm product-select">
      <option value="">Manual item</option>
      @foreach ($products as $product)
        <option value="{{ $product->id }}"
          data-branch="{{ $product->branch_id }}"
          data-name="{{ $product->name }}"
          data-hsn="{{ $product->hsn_sac_code }}"
          data-unit="{{ optional($product->unit)->name ?: 'NOS' }}"
          data-price="{{ $product->listing_price ?? $product->sales_price ?? 0 }}"
          data-tax="{{ $product->tax_percent ?? 0 }}"
          @selected((string) ($line['product_id'] ?? '') === (string) $product->id)>
          {{ $product->name }}{{ $product->model_no ? ' · ' . $product->model_no : '' }}
        </option>
      @endforeach
    </select>
  </td>
  <td>
    <input type="text" name="items[{{ $index }}][item_name]"
      class="form-control form-control-sm item-name" value="{{ $line['item_name'] ?? '' }}" required>
    <input type="hidden" name="items[{{ $index }}][description]" value="{{ $line['description'] ?? '' }}">
  </td>
  <td><input type="text" name="items[{{ $index }}][hsn_code]" class="form-control form-control-sm item-hsn"
      value="{{ $line['hsn_code'] ?? '' }}"></td>
  <td><input type="number" step="0.001" min="0.001" name="items[{{ $index }}][qty]"
      class="form-control form-control-sm item-qty" value="{{ $line['qty'] ?? 1 }}"
      @if (!empty($line['remaining_qty'])) max="{{ $line['remaining_qty'] }}" @endif required>
      <small class="remaining-qty text-muted"></small></td>
  <td><input type="text" name="items[{{ $index }}][unit_name]" class="form-control form-control-sm item-unit"
      value="{{ $line['unit_name'] ?? 'NOS' }}"></td>
  <td><input type="number" step="0.01" min="0" name="items[{{ $index }}][unit_price]"
      class="form-control form-control-sm item-price" value="{{ $line['unit_price'] ?? 0 }}" required></td>
  <td><input type="number" step="0.01" min="0" max="100" name="items[{{ $index }}][tax_percent]"
      class="form-control form-control-sm item-tax" value="{{ $line['tax_percent'] ?? 0 }}" required></td>
  <td class="item-total text-end">0.00</td>
  <td><button type="button" class="btn btn-sm btn-icon btn-label-danger remove-item">&times;</button></td>
</tr>
