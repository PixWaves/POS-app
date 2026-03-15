<!DOCTYPE html>
<html>

<head>
  <meta charset="UTF-8">
  <title>Welcome to NextGen Pro</title>
</head>

<body style="font-family: Arial, sans-serif; color: #333;">
  <h2>Welcome, {{ $user->name }}</h2>

  <p>Your account has been created successfully.</p>

  <p><strong>Name:</strong> {{ $user->name }}</p>

  @if ($user->username)
    <p><strong>Username:</strong> {{ $user->username }}</p>
  @endif

  <p><strong>Email:</strong> {{ $user->email }}</p>
  <p><strong>Password:</strong> {{ $plainPassword }}</p>
  <p><strong>Role:</strong> {{ $user->getRoleNames()->first() }}</p>

  <p>
    Login URL:
    <a href="{{ route('login') }}">{{ route('login') }}</a>
  </p>

  <p>Please login and change your password after first login.</p>

  <p>Thanks,<br>NextGen Pro</p>
</body>

</html>
