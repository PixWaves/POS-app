@php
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
@endphp

<div class="terms-selector" data-terms-selector>
  @if ($showTermsLabel)
    <label class="form-label">Terms & Conditions</label>
  @endif

  <div class="border rounded p-3">
    @foreach ($termGroups as $groupKey => $group)
      <div class="{{ $loop->last ? '' : 'mb-4' }}">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
          <div class="fw-semibold">{{ $group['title'] }}</div>
          <button type="button" class="btn btn-sm btn-label-primary" data-terms-group="{{ $groupKey }}">Select all</button>
        </div>

        <div class="row g-2">
          @foreach ($group['items'] as $term)
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input terms-option" type="checkbox"
                  id="terms-{{ $groupKey }}-{{ $loop->index }}"
                  value="{{ $term }}"
                  data-group="{{ $groupKey }}"
                  @checked($selectedTerms->contains($term))>
                <label class="form-check-label" for="terms-{{ $groupKey }}-{{ $loop->index }}">
                  {{ $term }}
                </label>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @endforeach
  </div>

  <label class="form-label mt-3">Custom Terms & Conditions</label>
  <textarea class="form-control terms-custom" rows="4" placeholder="Type any additional terms here">{{ $customTerms }}</textarea>
  <input type="hidden" name="terms" class="terms-output" value="{{ $termsValue }}">
</div>

@once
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
@endonce
