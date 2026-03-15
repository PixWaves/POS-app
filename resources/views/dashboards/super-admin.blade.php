@extends('layouts.layoutmaster')

@section('content')
  <h2>Super Admin Dashboard</h2>
  <p>Welcome, {{ auth()->user()->name }}</p>
@endsection
