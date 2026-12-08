<?php
  $termsValue = old('terms', $termsValue ?? '');
  $showTermsLabel = $showTermsLabel ?? true;
  $termGroups = \App\Models\TermCondition::query()
      ->where('business_id', auth()->user()->business_id)
      ->where('status', true)
      ->orderBy('group_name')->orderBy('sort_order')
      ->get()
      ->groupBy('group_name')
      ->mapWithKeys(fn ($group, $name) => [\Illuminate\Support\Str::slug($name) => [
          'title' => $name,
          'items' => $group->pluck('content')->map(fn ($term) => '• '.ltrim($term, "• \t"))->all(),
      ]])
      ->all();
  $presetTerms = collect($termGroups)->pluck('items')->flatten()->values();
  $selectedTerms = $presetTerms->filter(fn ($term) => str_contains((string) $termsValue, $term));
  $customTerms = collect(preg_split('/\R/u', (string) $termsValue))
      ->reject(fn ($line) => $presetTerms->contains(trim((string) $line)))
      ->filter(fn ($line) => trim((string) $line) !== '')
      ->implode("\n");
?>

<div class="terms-selector" data-terms-selector>
  <?php if($showTermsLabel): ?>
    <label class="form-label">Terms & Conditions</label>
  <?php endif; ?>

  <div class="border rounded p-3">
    <?php $__currentLoopData = $termGroups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $groupKey => $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <div class="<?php echo e($loop->last ? '' : 'mb-4'); ?>">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
          <div class="fw-semibold"><?php echo e($group['title']); ?></div>
          <button type="button" class="btn btn-sm btn-label-primary" data-terms-group="<?php echo e($groupKey); ?>">Select all</button>
        </div>

        <div class="row g-2">
          <?php $__currentLoopData = $group['items']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $term): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input terms-option" type="checkbox"
                  id="terms-<?php echo e($groupKey); ?>-<?php echo e($loop->index); ?>"
                  value="<?php echo e($term); ?>"
                  data-group="<?php echo e($groupKey); ?>"
                  <?php if($selectedTerms->contains($term)): echo 'checked'; endif; ?>>
                <label class="form-check-label" for="terms-<?php echo e($groupKey); ?>-<?php echo e($loop->index); ?>">
                  <?php echo e($term); ?>

                </label>
              </div>
            </div>
          <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
      </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </div>

  <label class="form-label mt-3">Custom Terms & Conditions</label>
  <textarea class="form-control terms-custom" rows="4" placeholder="Type any additional terms here"><?php echo e($customTerms); ?></textarea>
  <input type="hidden" name="terms" class="terms-output" value="<?php echo e($termsValue); ?>">
</div>

<?php if (! $__env->hasRenderedOnce('145c1cfa-9dd8-4c5b-9747-b7fda57a5776')): $__env->markAsRenderedOnce('145c1cfa-9dd8-4c5b-9747-b7fda57a5776'); ?>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      document.querySelectorAll('[data-terms-selector]').forEach(function (selector) {
        const output = selector.querySelector('.terms-output');
        const custom = selector.querySelector('.terms-custom');
        const options = Array.from(selector.querySelectorAll('.terms-option'));

        const syncTerms = function () {
          const selected = options
            .filter(function (option) { return option.checked; })
            .map(function (option) { return option.value; });
          const manual = custom.value.trim();
          output.value = selected.concat(manual ? [manual] : []).join('\n');
        };

        selector.querySelectorAll('[data-terms-group]').forEach(function (button) {
          button.addEventListener('click', function () {
            const group = button.getAttribute('data-terms-group');
            const groupOptions = options.filter(function (option) {
              return option.getAttribute('data-group') === group;
            });
            const shouldCheck = groupOptions.some(function (option) { return !option.checked; });
            groupOptions.forEach(function (option) { option.checked = shouldCheck; });
            syncTerms();
          });
        });

        options.forEach(function (option) { option.addEventListener('change', syncTerms); });
        custom.addEventListener('input', syncTerms);
        syncTerms();
      });
    });
  </script>
<?php endif; ?>
<?php /**PATH /home/u802540175/domains/ngpks.com/public_html/app/resources/views/admin/partials/terms-selector.blade.php ENDPATH**/ ?>