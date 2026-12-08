<?php
  $editLogs = $editLogs ?? collect();
  $currencySymbol = $currencySymbol ?? (auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8'));
?>

<div class="card mb-6" id="edit-history">
  <div class="card-header border-bottom">
    <h5 class="mb-0">Edit History</h5>
    <small class="text-body-secondary">Before and after values for each saved edit</small>
  </div>
  <div class="card-body">
    <?php $__empty_1 = true; $__currentLoopData = $editLogs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
      <div class="border rounded p-3 mb-3">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
          <div>
            <strong><?php echo e($log->editor?->name ?: 'Staff'); ?></strong>
            <span class="text-body-secondary">edited this document</span>
          </div>
          <div class="text-body-secondary"><?php echo e(optional($log->created_at)->format('d/m/Y h:i A')); ?></div>
        </div>

        <div class="table-responsive">
          <table class="table table-sm table-bordered mb-0">
            <thead class="table-light">
              <tr>
                <th>Field</th>
                <th>Before</th>
                <th>After</th>
              </tr>
            </thead>
            <tbody>
              <?php $__currentLoopData = $log->changes ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $change): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                  <td><?php echo e($change['field'] ?? '-'); ?></td>
                  <td>
                    <?php if(is_numeric($change['before'] ?? null) && ! str_contains(strtolower((string) ($change['field'] ?? '')), 'item')): ?>
                      <?php echo e($currencySymbol); ?> <?php echo e(number_format((float) $change['before'], 2)); ?>

                    <?php else: ?>
                      <?php echo e($change['before'] === null || $change['before'] === '' ? '—' : $change['before']); ?>

                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if(is_numeric($change['after'] ?? null) && ! str_contains(strtolower((string) ($change['field'] ?? '')), 'item')): ?>
                      <?php echo e($currencySymbol); ?> <?php echo e(number_format((float) $change['after'], 2)); ?>

                    <?php else: ?>
                      <?php echo e($change['after'] === null || $change['after'] === '' ? '—' : $change['after']); ?>

                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
          </table>
        </div>
      </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
      <p class="mb-0 text-body-secondary">No edits have been saved yet. After you update this invoice, before/after changes will appear here.</p>
    <?php endif; ?>
  </div>
</div>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/partials/document-edit-log.blade.php ENDPATH**/ ?>