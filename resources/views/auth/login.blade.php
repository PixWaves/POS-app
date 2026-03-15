@php
  $customizerHidden = 'customizer-hide';
@endphp

@extends('layouts/blanklayout')

@section('title', 'Login Basic - Pages')

@section('vendor-style')
  @vite(['resources/assets/vendor/libs/@form-validation/form-validation.scss'])
@endsection

@section('page-style')
  @vite(['resources/assets/vendor/scss/pages/page-auth.scss'])
@endsection

@section('vendor-script')
  @vite(['resources/assets/vendor/libs/@form-validation/popular.js', 'resources/assets/vendor/libs/@form-validation/bootstrap5.js', 'resources/assets/vendor/libs/@form-validation/auto-focus.js'])
@endsection

@section('page-script')
  @vite(['resources/assets/js/pages-auth.js'])
@endsection

@section('content')
  <div class="container-xxl">
    <div class="authentication-wrapper authentication-basic container-p-y">
      <div class="authentication-inner py-6">
        <!-- Login -->
        <div class="card">
          <div class="card-body">
            <!-- Logo -->
            <div class="app-brand justify-content-center mb-6">
              <a href="{{ url('/') }}" class="app-brand-link">
                <span class="app-brand-logo demo">@include('_partials.macros')</span>
                <span class="app-brand-text demo text-heading fw-bold">{{ config('variables.templateName') }}</span>
              </a>
            </div>
            <!-- /Logo -->
            <h4 class="mb-1">Welcome to {{ config('variables.templateName') }}! 👋</h4>
            <p class="mb-6">Please sign-in to your account and start the adventure</p>

            <form method="POST" action="{{ route('login.store') }}">
              @csrf

              <div style="margin-bottom: 15px;">
                <label>Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                  style="width:100%; padding:10px;">
              </div>

              <div style="margin-bottom: 15px;">
                <label>Password</label>
                <input type="password" name="password" required style="width:100%; padding:10px;">
              </div>

              <div style="margin-bottom: 15px;">
                <label>
                  <input type="checkbox" name="remember"> Remember me
                </label>
              </div>

              <button type="submit" style="padding:10px 20px;">Login</button>

              <div style="margin-top:15px;">
                <a href="{{ route('password.request') }}">Forgot password?</a>
              </div>
            </form>

            <p class="text-center">
              <span>New on our platform?</span>
              <a href="{{ url('auth/register-basic') }}">
                <span>Create an account</span>
              </a>
            </p>

            <div class="divider my-6">
              <div class="divider-text">or</div>
            </div>

            <div class="d-flex justify-content-center">
              <a href="javascript:;" class="btn btn-icon rounded-circle btn-text-facebook me-1_5">
                <i class="icon-base ti tabler-brand-facebook-filled icon-20px"></i>
              </a>

              <a href="javascript:;" class="btn btn-icon rounded-circle btn-text-twitter me-1_5">
                <i class="icon-base ti tabler-brand-twitter-filled icon-20px"></i>
              </a>

              <a href="javascript:;" class="btn btn-icon rounded-circle btn-text-github me-1_5">
                <i class="icon-base ti tabler-brand-github-filled icon-20px"></i>
              </a>

              <a href="javascript:;" class="btn btn-icon rounded-circle btn-text-google-plus">
                <i class="icon-base ti tabler-brand-google-filled icon-20px"></i>
              </a>
            </div>
          </div>
        </div>
        <!-- /Login -->
      </div>
    </div>
  </div>
@endsection
