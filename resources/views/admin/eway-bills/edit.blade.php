@extends('layouts/layoutMaster')
@section('title', 'Edit E-Way Bill')
@section('content')<form method="POST" action="{{ route('eway-bills.update', $ewayBill) }}">@csrf @method('PUT') @include('admin.eway-bills._form')</form>@endsection
