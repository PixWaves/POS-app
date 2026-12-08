<div class="card mb-6 document-terms-section">
  <div class="card-header border-bottom">
    <h5 class="mb-1">Terms &amp; Conditions</h5>
    <small class="text-body-secondary">Select all clauses that should appear on this document.</small>
  </div>
  <div class="card-body">
    <?php echo $__env->make('admin.partials.terms-selector', [
      'termsValue' => $termsValue ?? null,
      'showTermsLabel' => false,
    ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
  </div>
</div>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/partials/document-terms-section.blade.php ENDPATH**/ ?>