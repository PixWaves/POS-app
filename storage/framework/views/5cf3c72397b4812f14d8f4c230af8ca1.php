<?php $__env->startSection('title', 'Delivery Challan ' . $challan->challan_no); ?>

<?php $__env->startSection('content'); ?>
  <div class="row g-4">
    <div class="col-12"><?php echo $__env->make('components.app-alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>

    <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <h4 class="mb-1"><?php echo e($challan->challan_no); ?></h4>
        <p class="text-muted mb-0"><?php echo e($challan->challan_date->format('d M Y')); ?> · <?php echo e($challan->recipient_name); ?></p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?php echo e(route('delivery-challans.print', $challan)); ?>" target="_blank" class="btn btn-label-secondary">Print</a>
        <a href="<?php echo e(route('delivery-challans.pdf', $challan)); ?>" class="btn btn-label-secondary">PDF</a>
        <?php if($canManage && $challan->status !== 'cancelled'): ?>
          <a href="<?php echo e(route('delivery-challans.edit', $challan)); ?>" class="btn btn-primary">Edit</a>
        <?php endif; ?>
        <a href="<?php echo e(route('delivery-challans.index')); ?>" class="btn btn-label-dark">Back</a>
      </div>
    </div>

    <div class="col-xl-8">
      <div class="card mb-4">
        <div class="card-body">
          <div class="row g-4">
            <div class="col-md-4">
              <small class="text-muted d-block">Status</small>
              <span class="badge bg-label-primary mt-1">
                <?php echo e(\App\Models\DeliveryChallan::STATUSES[$challan->status] ?? ucfirst($challan->status)); ?>

              </span>
            </div>
            <div class="col-md-4">
              <small class="text-muted d-block">Purpose</small>
              <div class="fw-semibold"><?php echo e(\App\Models\DeliveryChallan::PURPOSES[$challan->purpose] ?? $challan->purpose); ?></div>
            </div>
            <div class="col-md-4">
              <small class="text-muted d-block">Branch</small>
              <div class="fw-semibold"><?php echo e(optional($challan->branch)->name ?: '-'); ?></div>
            </div>
            <div class="col-md-4">
              <small class="text-muted d-block">Invoice Reference</small>
              <div class="fw-semibold"><?php echo e($challan->invoice?->document_no ?: '-'); ?></div>
            </div>
            <div class="col-md-6">
              <small class="text-muted d-block">Recipient</small>
              <div class="fw-semibold"><?php echo e($challan->recipient_name); ?></div>
              <div><?php echo e($challan->recipient_phone); ?></div>
              <div><?php echo e($challan->recipient_gstin); ?></div>
            </div>
            <div class="col-md-4"><small class="text-muted d-block">Bill To</small><div><?php echo nl2br(e($challan->billing_address ?: '-')); ?></div></div>
            <div class="col-md-4"><small class="text-muted d-block">Shipping</small><div><?php echo nl2br(e($challan->shipping_address ?: '-')); ?></div></div>
            <?php if($challan->dispatch_address): ?>
              <div class="col-md-4"><small class="text-muted d-block">Dispatch</small><div><?php echo nl2br(e($challan->dispatch_address)); ?></div></div>
            <?php endif; ?>
            <div class="col-md-6">
              <small class="text-muted d-block">Delivery address</small>
              <div><?php echo e($challan->delivery_address); ?></div>
              <div><?php echo e($challan->to_place); ?>, <?php echo e($challan->to_state); ?> <?php echo e($challan->to_pincode); ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>#</th><th>Item</th><th>HSN</th><th>Qty</th><th>Unit</th>
                <th class="text-end">Value</th><th class="text-end">Tax</th><th class="text-end">Total</th>
              </tr>
            </thead>
            <tbody>
              <?php $__currentLoopData = $challan->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                  <td><?php echo e($loop->iteration); ?></td>
                  <td class="fw-semibold"><?php echo e($item->item_name); ?></td>
                  <td><?php echo e($item->hsn_code ?: '-'); ?></td>
                  <td><?php echo e(number_format((float) $item->qty, 3)); ?></td>
                  <td><?php echo e($item->unit_name ?: '-'); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $item->taxable_value, 2)); ?></td>
                  <td class="text-end"><?php echo e(number_format((float) $item->tax_amount, 2)); ?> (<?php echo e(number_format((float) $item->tax_percent, 2)); ?>%)</td>
                  <td class="text-end fw-semibold"><?php echo e(number_format((float) $item->line_total, 2)); ?></td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
            <tfoot>
              <tr><th colspan="7" class="text-end">Subtotal</th><th class="text-end"><?php echo e(number_format((float) $challan->subtotal, 2)); ?></th></tr>
              <tr><th colspan="7" class="text-end">Tax</th><th class="text-end"><?php echo e(number_format((float) $challan->tax_total, 2)); ?></th></tr>
              <tr><th colspan="7" class="text-end">Grand Total</th><th class="text-end"><?php echo e(number_format((float) $challan->grand_total, 2)); ?></th></tr>
            </tfoot>
          </table>
        </div>
      </div>
    </div>

    <div class="col-xl-4">
      <div class="card mb-4">
        <div class="card-header border-bottom"><h5 class="mb-0">Transport</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-5">Mode</dt><dd class="col-7"><?php echo e(ucfirst($challan->transport_mode)); ?></dd>
            <dt class="col-5">Transporter</dt><dd class="col-7"><?php echo e($challan->transporter_name ?: '-'); ?></dd>
            <dt class="col-5">Vehicle</dt><dd class="col-7"><?php echo e($challan->vehicle_no ?: '-'); ?></dd>
            <dt class="col-5">Distance</dt><dd class="col-7"><?php echo e($challan->distance_km ? $challan->distance_km . ' km' : '-'); ?></dd>
          </dl>
        </div>
      </div>

      <?php if($canManage && $challan->status !== 'cancelled'): ?>
        <form method="POST" action="<?php echo e(route('delivery-challans.destroy', $challan)); ?>"
          onsubmit="return confirm('Cancel this challan? The audit record will be retained.')">
          <?php echo csrf_field(); ?>
          <?php echo method_field('DELETE'); ?>
          <button class="btn btn-label-danger w-100">Cancel Challan</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts/layoutMaster', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/delivery-challans/show.blade.php ENDPATH**/ ?>