@extends('layouts.layoutMaster')

@section('title', 'Edit User')

@section('content')
  <div class="container-xxl flex-grow-1 container-p-y">
    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header">
            <h4 class="card-title mb-1">Edit User</h4>
            <p class="text-muted mb-0">Update user details, role, branch access, and login mail.</p>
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

            <form method="POST" action="{{ route('admin.users.update', $user->id) }}">
              @csrf
              @method('PUT')

              <div class="row g-4">
                <div class="col-md-6">
                  <label class="form-label">Name <span class="text-danger">*</span></label>
                  <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                    class="form-control">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Username</label>
                  <input type="text" name="username" value="{{ old('username', $user->username) }}"
                    class="form-control">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Email <span class="text-danger">*</span></label>
                  <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                    class="form-control">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Phone</label>
                  <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
                </div>

                @include('admin.users._staff_fields', ['user' => $user])

                <div class="col-md-6">
                  <label class="form-label">New Password</label>
                  <input type="text" name="password" class="form-control"
                    placeholder="Leave blank to keep current password">
                </div>

                <div class="col-md-6">
                  <label class="form-label">Role <span class="text-danger">*</span></label>
                  <select name="role" required class="form-select">
                    <option value="">Select Role</option>
                    @foreach ($roles as $role)
                      <option value="{{ $role }}" {{ old('role', $currentRole) === $role ? 'selected' : '' }}>
                        {{ $role }}
                      </option>
                    @endforeach
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Branch Access</label>
                  <select name="branch_ids[]" class="form-select" multiple>
                    @foreach ($branches as $branch)
                      <option value="{{ $branch->id }}"
                        {{ collect(old('branch_ids', $selectedBranchIds))->contains($branch->id) ? 'selected' : '' }}>
                        {{ $branch->name }} - {{ $branch->city }}
                      </option>
                    @endforeach
                  </select>
                </div>

                <div class="col-md-6">
                  <label class="form-label">Default Branch</label>
                  <select name="default_branch_id" class="form-select">
                    <option value="">Select Default Branch</option>
                    @foreach ($branches as $branch)
                      <option value="{{ $branch->id }}"
                        {{ (string) old('default_branch_id', $user->default_branch_id) === (string) $branch->id ? 'selected' : '' }}>
                        {{ $branch->name }} - {{ $branch->city }}
                      </option>
                    @endforeach
                  </select>
                </div>

                <div class="col-md-6 d-flex align-items-end">
                  <div class="w-100">
                    <div class="form-check form-switch mb-3">
                      <input class="form-check-input" type="checkbox" id="can_login" name="can_login" value="1"
                        {{ old('can_login', $user->can_login) ? 'checked' : '' }}>
                      <label class="form-check-label" for="can_login">Give Login Access</label>
                    </div>

                    <div class="form-check form-switch mb-3">
                      <input class="form-check-input" type="checkbox" id="reset_password" name="reset_password"
                        value="1">
                      <label class="form-check-label" for="reset_password">Reset Password and Send New Login Mail</label>
                    </div>

                    <div class="form-check form-switch">
                      <input class="form-check-input" type="checkbox" id="status" name="status" value="1"
                        {{ old('status', $user->status) ? 'checked' : '' }}>
                      <label class="form-check-label" for="status">Active</label>
                    </div>
                  </div>
                </div>
              </div>

              <div class="mt-4 d-flex justify-content-end gap-2">
                <a href="{{ route('admin.users.index') }}" class="btn btn-label-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Update User</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
