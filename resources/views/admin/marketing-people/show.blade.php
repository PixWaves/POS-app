@extends('layouts/layoutMaster')

@section('title', 'Marketing Person Details')

@section('content')
  <div class="row">
    <div class="col-lg-8 mx-auto">
      @include('components.app-alerts')
      <div class="card">
        <div class="card-header border-bottom d-flex justify-content-between align-items-center">
          <div><h4 class="mb-1">{{ $marketingPerson->name }}</h4><p class="text-muted mb-0">{{ $marketingPerson->employee_id }}</p></div>
          <div class="d-flex gap-2"><a href="{{ route('admin.marketing-people.index') }}" class="btn btn-label-secondary">Back</a><a href="{{ route('admin.marketing-people.edit', $marketingPerson) }}" class="btn btn-primary">Edit</a></div>
        </div>
        <div class="card-body pt-5">
          <dl class="row mb-0">
            <dt class="col-sm-4">Mobile</dt><dd class="col-sm-8">{{ $marketingPerson->mobile }}</dd>
            <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $marketingPerson->email ?: '-' }}</dd>
            <dt class="col-sm-4">Team</dt><dd class="col-sm-8">{{ $marketingPerson->team ?: '-' }}</dd>
            <dt class="col-sm-4">Joining Date</dt><dd class="col-sm-8">{{ optional($marketingPerson->joining_date)->format('d-m-Y') ?: '-' }}</dd>
            <dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ $marketingPerson->status ? 'Active' : 'Inactive' }}</dd>
            <dt class="col-sm-4">Assigned Invoices</dt><dd class="col-sm-8">{{ number_format($marketingPerson->invoices_count) }}</dd>
            <dt class="col-sm-4">Address</dt><dd class="col-sm-8">{!! nl2br(e($marketingPerson->address ?: '-')) !!}</dd>
            <dt class="col-sm-4">Notes</dt><dd class="col-sm-8">{!! nl2br(e($marketingPerson->notes ?: '-')) !!}</dd>
          </dl>
        </div>
      </div>
    </div>
  </div>
@endsection
