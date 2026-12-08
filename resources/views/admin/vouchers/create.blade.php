@extends('layouts/layoutMaster')

@section('title', 'Create Voucher')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('content')
  <div class="container-fluid">
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="card-title mb-0">Create Voucher</h4>
      </div>

      <div class="card-body">
        @if ($errors->any())
          <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <form method="POST" action="{{ route($rolePrefix . '.vouchers.store', $routeParams) }}" enctype="multipart/form-data"
          id="voucher-form">
          @csrf
          @include('admin.vouchers._form')
        </form>
      </div>
    </div>
  </div>
@endsection
