@extends('layouts/layoutMaster')

@section('title', 'Edit Voucher')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/sweetalert2/sweetalert2.js'])
@endsection

@section('content')
  <div class="container-fluid">
    <div class="card">
      <div class="card-header">
        <h4 class="card-title mb-0">Edit Voucher</h4>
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

        <form method="POST" action="{{ route($rolePrefix . '.vouchers.update', array_merge($routeParams, ['voucher' => $voucher])) }}"
          enctype="multipart/form-data" id="voucher-form">
          @csrf
          @method('PUT')
          @include('admin.vouchers._form')
        </form>
      </div>
    </div>
  </div>
@endsection
