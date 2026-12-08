<div class="card mb-6 document-terms-section">
  <div class="card-header border-bottom">
    <h5 class="mb-1">Terms &amp; Conditions</h5>
    <small class="text-body-secondary">Select all clauses that should appear on this document.</small>
  </div>
  <div class="card-body">
    @include('admin.partials.terms-selector', [
      'termsValue' => $termsValue ?? null,
      'showTermsLabel' => false,
    ])
  </div>
</div>
