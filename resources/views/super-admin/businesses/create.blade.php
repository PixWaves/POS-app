@extends('layouts.layoutmaster')

@section('content')
  <h2>Create Business</h2>

  <form method="POST" action="{{ route('super-admin.businesses.store') }}">
    @csrf

    <div style="margin-bottom: 15px;">
      <label>Business Name</label>
      <input type="text" name="name" value="{{ old('name') }}" required style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Business Code</label>
      <input type="text" name="code" value="{{ old('code') }}" required style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Email</label>
      <input type="email" name="email" value="{{ old('email') }}" required style="width:100%; padding:10px;">
      <small>This email will receive the Admin login details.</small>
    </div>

    <div style="margin-bottom: 15px;">
      <label>Phone</label>
      <input type="text" name="phone" value="{{ old('phone') }}" style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Address</label>
      <textarea name="address" style="width:100%; padding:10px;">{{ old('address') }}</textarea>
    </div>

    <div style="margin-bottom: 15px;">
      <label>
        <input type="checkbox" name="status" value="1" checked> Active
      </label>
    </div>

    <button type="submit">Create Business</button>
  </form>
@endsection
