<tr class="challan-item-row">
  <td>
    <input type="hidden" name="items[<?php echo e($index); ?>][invoice_item_id]" class="invoice-item-id"
      value="<?php echo e($line['invoice_item_id'] ?? ''); ?>">
    <input type="hidden" name="items[<?php echo e($index); ?>][is_manual]" class="manual-item"
      value="<?php echo e(!empty($line['is_manual']) ? 1 : 0); ?>">
    <select name="items[<?php echo e($index); ?>][product_id]" class="form-select form-select-sm product-select">
      <option value="">Manual item</option>
      <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <option value="<?php echo e($product->id); ?>"
          data-branch="<?php echo e($product->branch_id); ?>"
          data-name="<?php echo e($product->name); ?>"
          data-hsn="<?php echo e($product->hsn_sac_code); ?>"
          data-unit="<?php echo e(optional($product->unit)->name ?: 'NOS'); ?>"
          data-price="<?php echo e($product->listing_price ?? $product->sales_price ?? 0); ?>"
          data-tax="<?php echo e($product->tax_percent ?? 0); ?>"
          <?php if((string) ($line['product_id'] ?? '') === (string) $product->id): echo 'selected'; endif; ?>>
          <?php echo e($product->name); ?><?php echo e($product->model_no ? ' · ' . $product->model_no : ''); ?>

        </option>
      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
  </td>
  <td>
    <input type="text" name="items[<?php echo e($index); ?>][item_name]"
      class="form-control form-control-sm item-name" value="<?php echo e($line['item_name'] ?? ''); ?>" required>
    <input type="hidden" name="items[<?php echo e($index); ?>][description]" value="<?php echo e($line['description'] ?? ''); ?>">
  </td>
  <td><input type="text" name="items[<?php echo e($index); ?>][hsn_code]" class="form-control form-control-sm item-hsn"
      value="<?php echo e($line['hsn_code'] ?? ''); ?>"></td>
  <td><input type="number" step="0.001" min="0.001" name="items[<?php echo e($index); ?>][qty]"
      class="form-control form-control-sm item-qty" value="<?php echo e($line['qty'] ?? 1); ?>"
      <?php if(!empty($line['remaining_qty'])): ?> max="<?php echo e($line['remaining_qty']); ?>" <?php endif; ?> required>
      <small class="remaining-qty text-muted"></small></td>
  <td><input type="text" name="items[<?php echo e($index); ?>][unit_name]" class="form-control form-control-sm item-unit"
      value="<?php echo e($line['unit_name'] ?? 'NOS'); ?>"></td>
  <td><input type="number" step="0.01" min="0" name="items[<?php echo e($index); ?>][unit_price]"
      class="form-control form-control-sm item-price" value="<?php echo e($line['unit_price'] ?? 0); ?>" required></td>
  <td><input type="number" step="0.01" min="0" max="100" name="items[<?php echo e($index); ?>][tax_percent]"
      class="form-control form-control-sm item-tax" value="<?php echo e($line['tax_percent'] ?? 0); ?>" required></td>
  <td class="item-total text-end">0.00</td>
  <td><button type="button" class="btn btn-sm btn-icon btn-label-danger remove-item">&times;</button></td>
</tr>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/delivery-challans/_item-row.blade.php ENDPATH**/ ?>