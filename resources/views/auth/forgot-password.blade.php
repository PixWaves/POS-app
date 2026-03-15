@extends('layouts.auth')

@section('content')
  <h2>Forgot Password</h2>

  <form method="POST" action="{{ route('password.email') }}">
    @csrf

    <div style="margin-bottom: 15px;">
      <label>Email</label>
      <input type="email" name="email" required style="width:100%; padding:10px;">
    </div>

    <button type="submit" style="padding:10px 20px;">Send Reset Link</button>
  </form>
@endsection
