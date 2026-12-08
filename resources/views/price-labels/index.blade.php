@extends('layouts/layoutMaster')

@section('title', 'Price Labels')

@php
  $initialMrp = $selectedProduct?->mrp;
@endphp

@section('page-style')
  <style>
    .label-preview {
      width: min(100%, 480px);
      aspect-ratio: 48 / 30;
      background: #fff;
      color: #000;
      border: 1px solid #d9d9d9;
      font-family: Arial, Helvetica, sans-serif;
      overflow: hidden;
    }

    .label-preview__header {
      height: 40%;
      display: flex;
      align-items: center;
      justify-content: center;
      border-bottom: 3px solid #000;
      padding: 2%;
    }

    .label-preview__logo {
      display: block;
      max-width: 92%;
      max-height: 92%;
      object-fit: contain;
    }

    .label-preview__body {
      height: 60%;
      display: flex;
      flex-direction: column;
      justify-content: center;
      gap: 3%;
      padding: 2% 5.5%;
      font-size: clamp(.72rem, 2.1vw, 1.4rem);
      font-weight: 700;
      line-height: 1.15;
    }

    .label-preview__row {
      display: grid;
      grid-template-columns: 39% 5% 56%;
      align-items: baseline;
      white-space: nowrap;
    }

    .label-preview__row:last-child {
      font-weight: 900;
    }

    .model-results {
      position: absolute;
      z-index: 1080;
      inset: 100% 0 auto;
      max-height: 260px;
      overflow-y: auto;
      background: var(--bs-body-bg);
      border: 1px solid var(--bs-border-color);
      border-radius: .5rem;
      box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .15);
    }

    .model-result {
      width: 100%;
      padding: .7rem .85rem;
      border: 0;
      border-bottom: 1px solid var(--bs-border-color);
      background: transparent;
      color: inherit;
      text-align: left;
    }

    .model-result:hover,
    .model-result:focus {
      background: var(--bs-primary-bg-subtle);
    }

    .saved-label-image {
      width: 160px;
      aspect-ratio: 48 / 30;
      object-fit: contain;
      background: #fff;
      border: 1px solid var(--bs-border-color);
    }
  </style>
@endsection

@section('content')
  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
          <h4 class="mb-1 fw-semibold">Price Label Stickers</h4>
          <p class="text-muted mb-0">Create 48 × 30 mm labels here, then print them from the mobile app.</p>
        </div>
        <span class="badge bg-label-primary rounded-pill px-3 py-2">
          <i class="icon-base ti tabler-printer me-1"></i> 203 DPI · 384 × 240 dots
        </span>
      </div>
    </div>

    <div class="col-xl-5">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-1">Create label</h5>
          <small class="text-muted">MRP is read directly from inventory.</small>
        </div>
        <div class="card-body">
          <form action="{{ route('price-labels.store') }}" method="POST" id="priceLabelForm">
            @csrf

            <div class="mb-3">
              <label for="branch_id" class="form-label">Branch</label>
              <select name="branch_id" id="branch_id" class="form-select" required>
                @forelse ($branches as $branch)
                  <option value="{{ $branch->id }}" @selected((string) old('branch_id', $selectedProduct?->branch_id ?: $selectedBranchId) === (string) $branch->id)>
                    {{ $branch->name }}
                  </option>
                @empty
                  <option value="">No accessible branch</option>
                @endforelse
              </select>
            </div>

            <div class="mb-3 position-relative">
              <label for="model_search" class="form-label">Model no.</label>
              <input type="hidden" name="product_id" id="product_id" value="{{ old('product_id', $selectedProduct?->id) }}">
              <input type="text" id="model_search" class="form-control"
                value="{{ old('model_search', $selectedProduct?->model_no) }}"
                placeholder="Type at least 2 characters" autocomplete="off" required>
              <div id="modelResults" class="model-results d-none" role="listbox"></div>
              <div class="form-text" id="selectedProductText">
                @if ($selectedProduct)
                  {{ $selectedProduct->name }} selected
                @else
                  Choose one result so the correct product and MRP are linked.
                @endif
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label">MRP</label>
              <div class="input-group">
                <span class="input-group-text">Rs.</span>
                <input type="text" id="mrp_display" class="form-control"
                  value="{{ $initialMrp !== null ? number_format((float) $initialMrp, 2, '.', '') : '' }}"
                  placeholder="Fetched from inventory" readonly>
              </div>
            </div>

            <div class="row g-3">
              <div class="col-sm-5">
                <label for="offer_type" class="form-label">Offer entry</label>
                <select name="offer_type" id="offer_type" class="form-select" required>
                  <option value="amount" @selected(old('offer_type', 'amount') === 'amount')>Final amount</option>
                  <option value="percent" @selected(old('offer_type') === 'percent')>Discount %</option>
                </select>
              </div>
              <div class="col-sm-7">
                <label for="offer_value" class="form-label" id="offerValueLabel">Offer price</label>
                <div class="input-group">
                  <span class="input-group-text" id="offerPrefix">Rs.</span>
                  <input type="number" name="offer_value" id="offer_value" class="form-control"
                    value="{{ old('offer_value') }}" min="0" step="0.01" required>
                  <span class="input-group-text d-none" id="offerSuffix">%</span>
                </div>
              </div>
            </div>

            <div class="alert alert-secondary mt-3 mb-3 py-2">
              Calculated offer price:
              <strong id="calculatedOffer">—</strong>
            </div>

            <button type="submit" class="btn btn-primary w-100" @disabled($branches->isEmpty())>
              <i class="icon-base ti tabler-device-floppy me-1"></i> Save price label
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-xl-7">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-1">Live preview</h5>
          <small class="text-muted">The saved PNG is rendered at the printer's exact dot dimensions.</small>
        </div>
        <div class="card-body d-flex align-items-center justify-content-center">
          <div class="label-preview" aria-label="Price label preview">
            <div class="label-preview__header">
              <img src="{{ asset('assets/img/print/ngp-logo.png') }}" class="label-preview__logo"
                alt="Nextgen Pro Kitchen Solutions">
            </div>
            <div class="label-preview__body">
              <div class="label-preview__row">
                <span>MODEL NO</span><span>:</span><span id="previewModel">{{ $selectedProduct?->model_no ?: '—' }}</span>
              </div>
              <div class="label-preview__row">
                <span>MRP</span><span>:</span><span id="previewMrp">Rs. {{ $initialMrp !== null ? number_format((float) $initialMrp) : '—' }}</span>
              </div>
              <div class="label-preview__row">
                <span>OFFER PRICE</span><span>:</span><span id="previewOffer">Rs. —</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <h5 class="mb-1">Saved labels</h5>
            <small class="text-muted">These labels are available to authorized users in the mobile API.</small>
          </div>
          <form method="GET" action="{{ route('price-labels.index') }}" class="d-flex gap-2">
            <select name="branch_id" class="form-select" aria-label="Filter saved labels by branch">
              @foreach ($branches as $branch)
                <option value="{{ $branch->id }}" @selected((int) $selectedBranchId === (int) $branch->id)>
                  {{ $branch->name }}
                </option>
              @endforeach
            </select>
            <input type="search" name="search" value="{{ request('search') }}" class="form-control"
              placeholder="Search model">
            <button class="btn btn-label-primary" type="submit">Search</button>
          </form>
        </div>
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="ps-4">Label</th>
                <th>Product</th>
                <th>Pricing</th>
                <th>Branch</th>
                <th>Prints</th>
                <th>Created</th>
                <th class="text-end pe-4">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($labels as $label)
                <tr>
                  <td class="ps-4">
                    <a href="{{ route('price-labels.image', ['priceLabel' => $label, 'v' => \App\Services\PriceLabelRenderer::LAYOUT_VERSION]) }}" target="_blank" rel="noopener">
                      <img src="{{ route('price-labels.image', ['priceLabel' => $label, 'v' => \App\Services\PriceLabelRenderer::LAYOUT_VERSION]) }}" class="saved-label-image"
                        alt="Label for {{ $label->model_no }}" loading="lazy">
                    </a>
                  </td>
                  <td>
                    <div class="fw-semibold">{{ $label->model_no }}</div>
                    <small class="text-muted">{{ $label->product?->name }}</small>
                  </td>
                  <td>
                    <div>MRP: Rs. {{ number_format((float) $label->mrp, 2) }}</div>
                    <div class="fw-semibold">Offer: Rs. {{ number_format((float) $label->offer_price, 2) }}</div>
                    @if ($label->offer_type === 'percent')
                      <small class="text-success">{{ number_format((float) $label->offer_value, 2) }}% off</small>
                    @endif
                  </td>
                  <td>{{ $label->branch?->name }}</td>
                  <td>
                    {{ number_format($label->print_count) }}
                    @if ($label->last_printed_at)
                      <small class="d-block text-muted">{{ $label->last_printed_at->diffForHumans() }}</small>
                    @endif
                  </td>
                  <td>
                    {{ $label->created_at->format('d M Y, h:i A') }}
                    <small class="d-block text-muted">{{ $label->creator?->name }}</small>
                  </td>
                  <td class="text-end pe-4">
                    <div class="d-inline-flex gap-1">
                      <a href="{{ route('price-labels.image', ['priceLabel' => $label, 'v' => \App\Services\PriceLabelRenderer::LAYOUT_VERSION]) }}" target="_blank" rel="noopener"
                        class="btn btn-sm btn-label-primary" title="Open exact PNG">
                        <i class="icon-base ti tabler-photo"></i>
                      </a>
                      <form action="{{ route('price-labels.destroy', $label) }}" method="POST"
                        onsubmit="return confirm('Delete this saved label?')">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm btn-label-danger" type="submit" title="Delete">
                          <i class="icon-base ti tabler-trash"></i>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" class="text-center text-muted py-5">No price labels saved yet.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
        @if ($labels->hasPages())
          <div class="card-footer">
            {{ $labels->links() }}
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection

@section('page-script')
  <script>
    (() => {
      const lookupUrl = @json(route('price-labels.products'));
      const modelInput = document.getElementById('model_search');
      const productInput = document.getElementById('product_id');
      const branchInput = document.getElementById('branch_id');
      const results = document.getElementById('modelResults');
      const selectedText = document.getElementById('selectedProductText');
      const mrpInput = document.getElementById('mrp_display');
      const offerType = document.getElementById('offer_type');
      const offerValue = document.getElementById('offer_value');
      const offerPrefix = document.getElementById('offerPrefix');
      const offerSuffix = document.getElementById('offerSuffix');
      const offerValueLabel = document.getElementById('offerValueLabel');
      const calculatedOffer = document.getElementById('calculatedOffer');
      const previewModel = document.getElementById('previewModel');
      const previewMrp = document.getElementById('previewMrp');
      const previewOffer = document.getElementById('previewOffer');
      let searchTimer;
      let selectedModel = @json($selectedProduct?->model_no);

      const numberFrom = value => value.trim() === '' ? Number.NaN : Number(value);

      const money = value => Number(value).toLocaleString('en-IN', {
        minimumFractionDigits: Number(value) % 1 ? 2 : 0,
        maximumFractionDigits: 2
      });

      const closeResults = () => {
        results.classList.add('d-none');
        results.replaceChildren();
      };

      const clearSelection = () => {
        productInput.value = '';
        selectedModel = null;
        mrpInput.value = '';
        selectedText.textContent = 'Choose one result so the correct product and MRP are linked.';
        previewModel.textContent = modelInput.value.trim() || '—';
        previewMrp.textContent = 'Rs. —';
        calculate();
      };

      const selectProduct = product => {
        productInput.value = product.id;
        branchInput.value = product.branch_id;
        modelInput.value = product.model_no;
        selectedModel = product.model_no;
        mrpInput.value = product.mrp === null ? '' : Number(product.mrp).toFixed(2);
        selectedText.textContent = `${product.name} · ${product.branch_name || 'Branch'}`;
        previewModel.textContent = product.model_no;
        previewMrp.textContent = product.mrp === null ? 'Rs. —' : `Rs. ${money(product.mrp)}`;
        closeResults();
        calculate();
      };

      const calculate = () => {
        const mrp = numberFrom(mrpInput.value);
        const value = numberFrom(offerValue.value);
        let offer = NaN;

        if (Number.isFinite(mrp) && Number.isFinite(value)) {
          offer = offerType.value === 'percent' ? mrp * (1 - value / 100) : value;
        }

        const output = Number.isFinite(offer) && offer >= 0 ? `Rs. ${money(offer)}` : '—';
        calculatedOffer.textContent = output;
        previewOffer.textContent = output === '—' ? 'Rs. —' : output;

        const percentageMode = offerType.value === 'percent';
        offerPrefix.classList.toggle('d-none', percentageMode);
        offerSuffix.classList.toggle('d-none', !percentageMode);
        offerValueLabel.textContent = percentageMode ? 'Discount percentage' : 'Offer price';
        offerValue.max = percentageMode ? '100' : (Number.isFinite(mrp) ? String(mrp) : '');
      };

      modelInput.addEventListener('input', () => {
        if (modelInput.value.trim() !== selectedModel) {
          clearSelection();
        }

        clearTimeout(searchTimer);
        const query = modelInput.value.trim();
        if (query.length < 2) {
          closeResults();
          return;
        }

        searchTimer = setTimeout(async () => {
          const url = new URL(lookupUrl, window.location.origin);
          url.searchParams.set('query', query);
          if (branchInput.value) url.searchParams.set('branch_id', branchInput.value);

          try {
            const response = await fetch(url, {headers: {'Accept': 'application/json'}});
            if (!response.ok) throw new Error('Lookup failed');
            const products = await response.json();
            results.replaceChildren();

            if (!products.length) {
              const empty = document.createElement('div');
              empty.className = 'p-3 text-muted';
              empty.textContent = 'No matching model with an MRP was found.';
              results.append(empty);
            } else {
              products.forEach(product => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'model-result';

                const title = document.createElement('div');
                title.className = 'fw-semibold';
                title.textContent = product.model_no;

                const detail = document.createElement('small');
                detail.className = 'text-muted';
                detail.textContent = `${product.name} · ${product.branch_name || 'Branch'} · MRP Rs. ${product.mrp === null ? 'not set' : money(product.mrp)}`;

                button.append(title, detail);
                button.addEventListener('click', () => selectProduct(product));
                results.append(button);
              });
            }

            results.classList.remove('d-none');
          } catch (error) {
            closeResults();
            selectedText.textContent = 'Could not search inventory. Please try again.';
          }
        }, 250);
      });

      branchInput.addEventListener('change', () => {
        modelInput.value = '';
        clearSelection();
        closeResults();
      });
      offerType.addEventListener('change', calculate);
      offerValue.addEventListener('input', calculate);
      document.addEventListener('click', event => {
        if (!results.contains(event.target) && event.target !== modelInput) closeResults();
      });

      calculate();
    })();
  </script>
@endsection
