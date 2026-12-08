@php
  $editLogs = $editLogs ?? collect();
  $currencySymbol = $currencySymbol ?? (auth()->user()->business?->currency_symbol ?: html_entity_decode('&#8377;', ENT_QUOTES, 'UTF-8'));
@endphp

<div class="card mb-6" id="edit-history">
  <div class="card-header border-bottom">
    <h5 class="mb-0">Edit History</h5>
    <small class="text-body-secondary">Before and after values for each saved edit</small>
  </div>
  <div class="card-body">
    @forelse ($editLogs as $log)
      <div class="border rounded p-3 mb-3">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
          <div>
            <strong>{{ $log->editor?->name ?: 'Staff' }}</strong>
            <span class="text-body-secondary">edited this document</span>
          </div>
          <div class="text-body-secondary">{{ optional($log->created_at)->format('d/m/Y h:i A') }}</div>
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
              @foreach ($log->changes ?? [] as $change)
                <tr>
                  <td>{{ $change['field'] ?? '-' }}</td>
                  <td>
                    @if (is_numeric($change['before'] ?? null) && ! str_contains(strtolower((string) ($change['field'] ?? '')), 'item'))
                      {{ $currencySymbol }} {{ number_format((float) $change['before'], 2) }}
                    @else
                      {{ $change['before'] === null || $change['before'] === '' ? '—' : $change['before'] }}
                    @endif
                  </td>
                  <td>
                    @if (is_numeric($change['after'] ?? null) && ! str_contains(strtolower((string) ($change['field'] ?? '')), 'item'))
                      {{ $currencySymbol }} {{ number_format((float) $change['after'], 2) }}
                    @else
                      {{ $change['after'] === null || $change['after'] === '' ? '—' : $change['after'] }}
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @empty
      <p class="mb-0 text-body-secondary">No edits have been saved yet. After you update this invoice, before/after changes will appear here.</p>
    @endforelse
  </div>
</div>
