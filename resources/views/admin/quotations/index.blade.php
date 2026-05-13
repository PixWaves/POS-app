@extends('layouts/layoutMaster')

@section('title', 'Quotations')

@section('content')
  @php
    if (auth()->user()->hasRole('Auditor')) {
        $rolePrefix = 'auditor';
    } elseif (auth()->user()->hasRole('Directors')) {
        $rolePrefix = 'directors';
    } elseif (auth()->user()->hasRole('Accounts')) {
        $rolePrefix = 'accounts';
    } elseif (auth()->user()->hasRole('Billing')) {
        $rolePrefix = 'billing';
    } elseif (auth()->user()->hasRole('Sales')) {
        $rolePrefix = 'sales';
    } elseif (auth()->user()->hasRole('Store Manager')) {
        $rolePrefix = 'store-manager';
    } elseif (auth()->user()->hasRole('CRM')) {
        $rolePrefix = 'crm';
    } else {
        $rolePrefix = 'admin';
    }

    $routeBranch = request()->route('branch');
    $routeParams = $routeBranch
        ? ['branch' => is_object($routeBranch) ? $routeBranch->id : $routeBranch]
        : [];
  @endphp

  <div class="row">
    <div class="col-12">
      @include('components.app-alerts')

      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <div>
            <h4 class="mb-1">Quotations</h4>
            <p class="mb-0 text-body-secondary">Manage quotation documents.</p>
          </div>
          @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.quotations.create'))
            <a href="{{ route($rolePrefix . '.quotations.create', $routeParams) }}" class="btn btn-primary">
              <i class="icon-base ti tabler-plus me-1"></i> New Quotation
            </a>
          @endif
        </div>

        <div class="card-body pt-4">
          <div class="table-responsive">
            <table class="table table-bordered align-middle">
              <thead>
                <tr>
                  <th>No</th>
                  <th>Date</th>
                  <th>Customer</th>
                  <th>Status</th>
                  <th>Total</th>
                  <th width="180">Action</th>
                </tr>
              </thead>
              <tbody>
                @forelse($quotations as $quotation)
                  <tr>
                    <td>{{ $quotation->quotation_no }}</td>
                    <td>{{ $quotation->quotation_date?->format('d/m/Y') }}</td>
                    <td>
                      <div class="fw-semibold">{{ $quotation->customer_name }}</div>
                      <small class="text-body-secondary">{{ $quotation->customer_email }}</small>
                    </td>
                    <td>
                      <span class="badge bg-label-info">{{ ucfirst($quotation->status) }}</span>
                    </td>
                    <td>{{ $quotation->grand_total }}</td>
                    <td>
                      @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.quotations.show'))
                        <a href="{{ route($rolePrefix . '.quotations.show', array_merge($routeParams, ['quotation' => $quotation->id])) }}"
                          class="btn btn-sm btn-label-primary">View</a>
                      @endif
                      @if (\Illuminate\Support\Facades\Route::has($rolePrefix . '.quotations.edit'))
                        <a href="{{ route($rolePrefix . '.quotations.edit', array_merge($routeParams, ['quotation' => $quotation->id])) }}"
                          class="btn btn-sm btn-label-warning">Edit</a>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="6" class="text-center">No quotations found.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="mt-4">
            {{ $quotations->links() }}
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
