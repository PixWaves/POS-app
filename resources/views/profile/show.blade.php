@extends('layouts/layoutMaster')

@section('title', 'My Profile')

@section('content')
  @php
    $profilePhotoUrl = $user->profile_photo_path
        ? asset('storage/' . $user->profile_photo_path)
        : $user->profile_photo_url;
  @endphp

  <div class="row g-6">
    <div class="col-12">
      @include('components.app-alerts')
    </div>

    <div class="col-12 col-lg-4">
      <div class="card">
        <div class="card-body text-center">
          <div class="mb-4">
            <img src="{{ $profilePhotoUrl }}" alt="{{ $user->name }}" class="rounded-circle"
              style="width: 110px; height: 110px; object-fit: cover;">
          </div>
          <h5 class="mb-1">{{ $user->name }}</h5>
          <div class="text-body-secondary mb-3">{{ $user->getRoleNames()->implode(', ') }}</div>
          <span class="badge bg-label-primary">{{ $user->business?->name }}</span>
        </div>
      </div>

      <div class="card mt-6">
        <div class="card-header">
          <h5 class="card-title mb-0">Change Password</h5>
        </div>
        <div class="card-body">
          <form method="POST" action="{{ route('profile.password.update') }}">
            @csrf
            @method('PUT')

            <div class="mb-4">
              <label class="form-label" for="current_password">Current Password</label>
              <input type="password" id="current_password" name="current_password"
                class="form-control @error('current_password') is-invalid @enderror"
                autocomplete="current-password" required>
              @error('current_password')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>

            <div class="mb-4">
              <label class="form-label" for="new_password">New Password</label>
              <input type="password" id="new_password" name="password"
                class="form-control @error('password') is-invalid @enderror"
                autocomplete="new-password" minlength="8" required>
              @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
              @enderror
            </div>

            <div class="mb-4">
              <label class="form-label" for="password_confirmation">Confirm Password</label>
              <input type="password" id="password_confirmation" name="password_confirmation"
                class="form-control" autocomplete="new-password" minlength="8" required>
            </div>

            <button type="submit" class="btn btn-primary">
              <i class="icon-base ti tabler-lock me-1"></i> Update Password
            </button>
          </form>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-8">
      <div class="card">
        <div class="card-header sticky-element bg-label-secondary d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0">My Profile</h5>
          <span class="badge bg-label-info">Account Settings</span>
        </div>
        <div class="card-body pt-5">
          <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="row g-4">
              <div class="col-md-6">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
              </div>

              <div class="col-md-6">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" value="{{ old('username', $user->username) }}">
              </div>

              <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}">
              </div>

              <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone', $user->phone) }}">
              </div>

              <div class="col-md-6">
                <label class="form-label">Designation</label>
                <input type="text" class="form-control"
                  value="{{ $user->getRoleNames()->implode(', ') ?: $user->designation }}" readonly>
                <div class="form-text">Designation is taken from assigned role.</div>
              </div>

              <div class="col-md-6">
                <label class="form-label">Avatar</label>
                <input type="file" name="avatar" class="form-control">
              </div>

              <div class="col-12">
                <label class="form-label">Address</label>
                <textarea name="address" class="form-control" rows="3">{{ old('address', $user->address) }}</textarea>
              </div>

              <div class="col-md-4">
                <label class="form-label">City</label>
                <input type="text" name="city" class="form-control" value="{{ old('city', $user->city) }}">
              </div>

              <div class="col-md-4">
                <label class="form-label">State</label>
                <input type="text" name="state" class="form-control" value="{{ old('state', $user->state) }}">
              </div>

              <div class="col-md-4">
                <label class="form-label">Pincode</label>
                <input type="text" name="pincode" class="form-control"
                  value="{{ old('pincode', $user->pincode) }}">
              </div>

              <div class="col-12 text-end">
                <button type="submit" class="btn btn-primary">
                  <i class="icon-base ti tabler-device-floppy me-1"></i> Save Profile
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>


    </div>
  </div>
@endsection
