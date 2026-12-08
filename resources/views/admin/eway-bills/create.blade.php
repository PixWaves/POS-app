@extends('layouts/layoutMaster')
@section('title', 'Create E-Way Bill')
@section('content')<form method="POST" action="{{ route('eway-bills.store') }}">@csrf @include('admin.eway-bills._form')</form>@endsection
