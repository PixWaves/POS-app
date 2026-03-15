@if (session('success'))
  <div class="alert alert-success alert-dismissible d-flex align-items-center mb-4" role="alert">
    <span class="alert-icon rounded">
      <i class="icon-base ti tabler-check icon-md"></i>
    </span>
    <div class="ms-2">{{ session('success') }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
@endif

@if (session('error'))
  <div class="alert alert-danger alert-dismissible d-flex align-items-center mb-4" role="alert">
    <span class="alert-icon rounded">
      <i class="icon-base ti tabler-alert-circle icon-md"></i>
    </span>
    <div class="ms-2">{{ session('error') }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
@endif

@if (session('warning'))
  <div class="alert alert-warning alert-dismissible d-flex align-items-center mb-4" role="alert">
    <span class="alert-icon rounded">
      <i class="icon-base ti tabler-alert-triangle icon-md"></i>
    </span>
    <div class="ms-2">{{ session('warning') }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
@endif

@if ($errors->any())
  <div class="alert alert-danger alert-dismissible mb-4" role="alert">
    <div class="fw-semibold mb-2">Please fix the following:</div>
    <ul class="mb-0 ps-3">
      @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
      @endforeach
    </ul>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
@endif
