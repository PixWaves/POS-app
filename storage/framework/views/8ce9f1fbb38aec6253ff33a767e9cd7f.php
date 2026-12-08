<?php
  $warrantyDocument = $warrantyDocument ?? null;
  $savedWarrantyAttachments = $warrantyDocument?->warrantyAttachments ?? collect();
  $inputId = 'warranty_files_'.($loopId ?? 'document');
?>

<div class="card mb-6 warranty-attachments-section">
  <div class="card-header border-bottom">
    <h5 class="mb-1">Warranty PDF Attachments</h5>
    <small class="text-body-secondary">These PDF pages are permanently stored and appended after the document whenever it is printed, downloaded, or emailed.</small>
  </div>
  <div class="card-body">
    <?php if($savedWarrantyAttachments->isNotEmpty()): ?>
      <div class="mb-4">
        <div class="fw-semibold mb-2">Saved warranty files</div>
        <div class="list-group">
          <?php $__currentLoopData = $savedWarrantyAttachments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $attachment): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
              <div>
                <i class="icon-base ti tabler-file-type-pdf text-danger me-1"></i>
                <span class="fw-medium"><?php echo e($attachment->original_name); ?></span>
                <small class="text-muted ms-2"><?php echo e(number_format($attachment->size_bytes / 1024, 1)); ?> KB</small>
              </div>
              <div class="d-flex align-items-center gap-3">
                <a href="<?php echo e(route('document-attachments.download', ['attachment' => $attachment->id, 'inline' => 1])); ?>" target="_blank">View</a>
                <a href="<?php echo e(route('document-attachments.download', $attachment)); ?>">Download</a>
                <label class="form-check mb-0 text-danger">
                  <input class="form-check-input" type="checkbox" name="remove_warranty_attachment_ids[]" value="<?php echo e($attachment->id); ?>">
                  <span class="form-check-label">Remove on save</span>
                </label>
              </div>
            </div>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
      </div>
    <?php endif; ?>

    <label class="form-label" for="<?php echo e($inputId); ?>">Attach Warranty Letter PDFs</label>
    <input class="form-control warranty-files-input" type="file" id="<?php echo e($inputId); ?>" name="warranty_files[]" accept="application/pdf,.pdf" multiple>
    <small class="text-muted">Up to 10 PDF files, 20 MB each. Files are appended in the order selected.</small>
    <div class="selected-warranty-files mt-3"></div>
  </div>
</div>

<?php if (! $__env->hasRenderedOnce('f35bcc3f-dd1d-402d-a57e-4b310de3a62a')): $__env->markAsRenderedOnce('f35bcc3f-dd1d-402d-a57e-4b310de3a62a'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      document.querySelectorAll('.warranty-files-input').forEach(input => {
        const list = input.closest('.warranty-attachments-section')?.querySelector('.selected-warranty-files');
        const render = () => {
          if (!list) return;
          list.innerHTML = '';
          Array.from(input.files || []).forEach((file, index) => {
            const row = document.createElement('div');
            row.className = 'alert alert-secondary py-2 px-3 mb-2 d-flex justify-content-between align-items-center';
            const name = document.createElement('span');
            name.textContent = `${index + 1}. ${file.name}`;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'btn btn-sm btn-label-danger';
            remove.textContent = 'Remove';
            remove.addEventListener('click', () => {
              const transfer = new DataTransfer();
              Array.from(input.files || []).forEach((candidate, candidateIndex) => {
                if (candidateIndex !== index) transfer.items.add(candidate);
              });
              input.files = transfer.files;
              render();
            });
            row.append(name, remove);
            list.append(row);
          });
        };
        input.addEventListener('change', render);
      });
    });
  </script>
<?php endif; ?>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/partials/document-warranty-attachments.blade.php ENDPATH**/ ?>