@extends('layouts/layoutMaster')

@section('title', ($partyLabel ?? 'Dealer') . 's')

@section('content')
  <div class="row g-4">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1">{{ $partyLabel ?? 'Dealer' }}s</h4>
          <p class="text-muted mb-0">
            {{ ($partyType ?? 'dealer') === 'vendor'
                ? 'Vendor creation, supplier documents, purchase terms, and TDS defaults.'
                : 'Dealer creation, uploaded applications, and credit/sales reporting.' }}
          </p>
        </div>

        @if ($canManageDealers)
          <a href="{{ route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.create', $routeParams) }}" class="btn btn-primary">
            <i class="icon-base ti tabler-plus me-1"></i> Add {{ $partyLabel ?? 'Dealer' }}
          </a>
        @endif
      </div>
    </div>

    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Total {{ $partyLabel ?? 'Dealer' }}s</div>
          <h3 class="mb-0">{{ $summary['total_dealers'] ?? 0 }}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Active {{ $partyLabel ?? 'Dealer' }}s</div>
          <h3 class="mb-0">{{ $summary['active_dealers'] ?? 0 }}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Credit Limit</div>
          <h3 class="mb-0">{{ number_format((float) ($summary['credit_limit_total'] ?? 0), 2) }}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-3">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Opening Balance</div>
          <h3 class="mb-0">{{ number_format((float) ($summary['opening_balance_total'] ?? 0), 2) }}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Total Purchase Amount</div>
          <h3 class="mb-0">{{ number_format((float) ($summary['purchase_total'] ?? 0), 2) }}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Paid Amount</div>
          <h3 class="mb-0 text-success">{{ number_format((float) ($summary['paid_total'] ?? 0), 2) }}</h3>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card">
        <div class="card-body">
          <div class="text-muted">Pending Amount</div>
          <h3 class="mb-0 text-danger">{{ number_format((float) ($summary['pending_total'] ?? 0), 2) }}</h3>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="card-body">
          <form method="GET" class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Search</label>
              <input type="text" name="search" class="form-control" value="{{ request('search') }}"
                placeholder="{{ $partyLabel ?? 'Dealer' }} code / name / phone / GSTIN">
            </div>

            @if (!$isBranchRestricted && ($partyType ?? 'dealer') === 'vendor')
              <div class="col-md-2">
                <label class="form-label">Branch</label>
                <select name="branch_id" class="form-select">
                  <option value="">All Branches</option>
                  @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>
                      {{ $branch->name }}
                    </option>
                  @endforeach
                </select>
              </div>
            @endif

            <div class="col-md-2">
              <label class="form-label">State</label>
              <select name="state" class="form-select">
                <option value="">All States</option>
                @foreach ($states as $state)
                  <option value="{{ $state }}" @selected(request('state') === $state)>{{ $state }}</option>
                @endforeach
              </select>
            </div>

            <div class="col-md-2">
              <label class="form-label">Status</label>
              <select name="status" class="form-select">
                <option value="">All</option>
                <option value="1" @selected(request('status') === '1')>Active</option>
                <option value="0" @selected(request('status') === '0')>Inactive</option>
              </select>
            </div>

            <div class="col-md-2 d-flex align-items-end gap-2">
              <button type="submit" class="btn btn-primary w-100">Filter</button>
              <a href="{{ url()->current() }}" class="btn btn-label-secondary">Reset</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12">
      <div class="card">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>{{ $partyLabel ?? 'Dealer' }} ID</th>
                <th>Business Name</th>
                <th>Availability</th>
                <th>State</th>
                <th>GSTIN</th>
                <th>Phone</th>
                <th class="text-end">Purchase</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Pending</th>
                <th class="text-end">Opening</th>
                <th class="text-end">Credit Limit</th>
                <th>Status</th>
                <th class="text-end">Action</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($dealers as $dealer)
                <tr>
                  <td class="fw-semibold">{{ $dealer->dealer_code }}</td>
                  <td>
                    <div class="fw-semibold">{{ $dealer->business_name }}</div>
                    <small class="text-muted">{{ $dealer->contact_person ?: '-' }}</small>
                  </td>
                  <td>{{ ($partyType ?? $dealer->party_type) === 'vendor' ? ($dealer->branch?->name ?: 'Shared') : 'All Branches' }}</td>
                  <td>{{ $dealer->state ?: '-' }}</td>
                  <td>{{ $dealer->gstin ?: '-' }}</td>
                  <td>{{ $dealer->phone ?: '-' }}</td>
                  <td class="text-end">{{ number_format((float) ($dealer->total_purchase_amount ?? 0), 2) }}</td>
                  <td class="text-end text-success">{{ number_format((float) ($dealer->total_paid_amount ?? 0), 2) }}</td>
                  <td class="text-end text-danger">{{ number_format((float) ($dealer->total_pending_amount ?? 0), 2) }}</td>
                  <td class="text-end">{{ number_format((float) ($dealer->opening_balance ?? 0), 2) }}</td>
                  <td class="text-end">{{ number_format((float) ($dealer->credit_limit ?? 0), 2) }}</td>
                  <td>
                    <span class="badge bg-label-{{ $dealer->status ? 'success' : 'danger' }}">
                      {{ $dealer->status ? 'Active' : 'Inactive' }}
                    </span>
                  </td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1">
                      <a href="{{ route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.show', $routeParams + ['dealer' => $dealer->id]) }}"
                        class="btn btn-sm btn-label-info">View</a>
                      @if ($canManageDealers)
                        <a href="{{ route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.edit', $routeParams + ['dealer' => $dealer->id]) }}"
                          class="btn btn-sm btn-primary">Edit</a>
                        @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.toggle-status'))
                          <form method="POST"
                            action="{{ route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.toggle-status', $routeParams + ['dealer' => $dealer->id]) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit"
                              class="btn btn-sm btn-label-{{ $dealer->status ? 'warning' : 'success' }}">
                              {{ $dealer->status ? 'Inactive' : 'Active' }}
                            </button>
                          </form>
                        @endif
                        <form method="POST"
                          action="{{ route($rolePrefix . '.' . ($resourceName ?? 'dealers') . '.destroy', $routeParams + ['dealer' => $dealer->id]) }}"
                          onsubmit="return confirm('Delete this {{ strtolower($partyLabel ?? 'dealer') }}?');">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-label-danger">Delete</button>
                        </form>
                      @endif
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="13" class="text-center py-5 text-muted">No {{ strtolower($partyLabel ?? 'dealer') }}s found.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        <div class="card-body border-top">
          {{ $dealers->links() }}
        </div>
      </div>
    </div>
  </div>
@endsection
