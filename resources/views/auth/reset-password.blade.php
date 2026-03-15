@extends('layouts.auth')

@section('content')
  <h2>Reset Password</h2>

  <form method="POST" action="{{ route('password.update') }}">
    @csrf

    <input type="hidden" name="token" value="{{ request()->route('token') }}">

    <div style="margin-bottom: 15px;">
      <label>Email</label>
      <input type="email" name="email" value="{{ request()->email }}" required style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Password</label>
      <input type="password" name="password" required style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Confirm Password</label>
      <input type="password" name="password_confirmation" required style="width:100%; padding:10px;">
    </div>

    <button type="submit" style="padding:10px 20px;">Reset Password</button>
  </form>
@endsection
