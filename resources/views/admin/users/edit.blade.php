@extends('layouts.layoutMaster')

@section('content')
  <h2>Edit User</h2>

  <form method="POST" action="{{ route('admin.users.update', $user->id) }}">
    @csrf
    @method('PUT')

    <div style="margin-bottom: 15px;">
      <label>Name</label>
      <input type="text" name="name" value="{{ old('name', $user->name) }}" required style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Username</label>
      <input type="text" name="username" value="{{ old('username', $user->username) }}"
        style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Email</label>
      <input type="email" name="email" value="{{ old('email', $user->email) }}" style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Phone</label>
      <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" style="width:100%; padding:10px;">
    </div>

    <div style="margin-bottom: 15px;">
      <label>Role</label>
      <select name="role" required style="width:100%; padding:10px;">
        <option value="Billing" {{ $user->hasRole('Billing') ? 'selected' : '' }}>Billing</option>
      </select>
    </div>

    <div style="margin-bottom: 15px;">
      <label>
        <input type="checkbox" name="can_login" value="1" {{ old('can_login', $user->can_login) ? 'checked' : '' }}>
        Give Login Access
      </label>
    </div>

    <div style="margin-bottom: 15px;">
      <label>
        <input type="checkbox" name="reset_password" value="1">
        Reset Password and Send New Login Mail
      </label>
    </div>

    <div style="margin-bottom: 15px;">
      <label>
        <input type="checkbox" name="status" value="1" {{ old('status', $user->status) ? 'checked' : '' }}>
        Active
      </label>
    </div>

    <button type="submit">Update User</button>
  </form>
@endsection
