@extends('layouts/layoutMaster')

@section('title', 'Verify Email')

@section('content')
  <div class="authentication-wrapper authentication-cover">
    <div class="authentication-inner row m-0">
      <div class="d-flex col-12 align-items-center justify-content-center authentication-bg p-sm-12 p-6">
        <div class="w-px-500">
          @include('components.app-alerts')

          <div class="card">
            <div class="card-body">
              <h4 class="mb-2">Verify your email</h4>
              <p class="mb-4">
                Before continuing, please verify your email address by clicking the link we just emailed to you.
              </p>

              <form method="POST" action="{{ route('verification.send') }}" class="mb-3">
                @csrf
                <button type="submit" class="btn btn-primary w-100">
                  Resend Verification Email
                </button>
              </form>

              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary w-100">
                  Logout
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
