@extends('layouts.layoutMaster')

@section('content')
  <h2>Create User</h2>

  <form method="POST" action="{{ route('admin.users.store') }}">
    @csrf

    <div style="margin-bottom: 15px;">
      <label>Name</label>
      <input type="text" name="name" value="{{ old('name') }}" required style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Username</label>
      <input type="text" name="username" value="{{ old('username') }}" style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Email</label>
      <input type="email" name="email" value="{{ old('email') }}" style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Phone</label>
      <input type="text" name="phone" value="{{ old('phone') }}" style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Role</label>
      <select name="role" required style="width:100%; padding:10px;">
        <option value="">Select Role</option>
        <option value="Billing" {{ old('role') === 'Billing' ? 'selected' : '' }}>Billing</option>
      </select>
    </div>

    <div style="margin-bottom: 15px;">
      <label>
        <input type="checkbox" name="can_login" value="1" {{ old('can_login') ? 'checked' : '' }}>
        Give Login Access
      </label>
    </div>

    <div style="margin-bottom: 15px;">
      <label>
        <input type="checkbox" name="status" value="1" checked>
        Active
      </label>
    </div>

    <button type="submit">Create User</button>
  </form>
@endsection
