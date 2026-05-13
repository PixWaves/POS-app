@extends('layouts/layoutMaster')
@section('title', 'Import Inventory')
@section('content')
@php($rolePrefix = auth()->user()->hasRole('Store Manager') ? 'store-manager' : 'admin')
<div class="row justify-content-center">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header"><h4 class="mb-0">Import Branch Wise Inventory</h4></div>
      <div class="card-body">
        @include('components.app-alerts')
        <p class="text-muted">Download the template, fill branch wise opening and closing stock, then upload CSV or Excel file.</p>
        <div class="d-flex gap-2 mb-4">
          <a href="{{ route($rolePrefix . '.inventory.import.template') }}" class="btn btn-label-primary">Download Template</a>
          <a href="{{ route($rolePrefix . '.inventory.items.index') }}" class="btn btn-label-secondary">Back</a>
        </div>
        <form method="POST" action="{{ route($rolePrefix . '.inventory.import.store') }}" enctype="multipart/form-data">
          @csrf
          <div class="mb-3">
            <label class="form-label">Import File</label>
            <input type="file" name="file" class="form-control" accept=".csv,.xlsx,.xls" required>
          </div>
          <button class="btn btn-primary">Import Inventory</button>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
