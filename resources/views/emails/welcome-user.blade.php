<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8">
  <title>User Login Details</title>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap');

    body {
      margin: 0;
      padding: 0;
      background-color: #f4f7ff;
      font-family: 'Inter', Arial, sans-serif;
    }

    .email-wrapper {
      max-width: 600px;
      margin: 30px auto;
      background: #ffffff;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
    }

    .header {
      background: linear-gradient(135deg, #4a90e2, #50c878);
      padding: 40px 30px;
      text-align: center;
      position: relative;
    }

    .logo {
      max-height: 80px;
      width: auto;
      filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.15));
    }

    .header h1 {
      color: #ffffff;
      font-size: 28px;
      margin: 15px 0 0;
      font-weight: 600;
      letter-spacing: -0.5px;
    }

    .content {
      padding: 40px 35px;
      color: #222222;
    }

    .greeting {
      font-size: 24px;
      font-weight: 600;
      margin-bottom: 10px;
      color: #1a1a1a;
    }

    .message {
      font-size: 16px;
      line-height: 1.6;
      color: #444444;
      margin-bottom: 25px;
    }

    .info-box {
      background: #f8f9ff;
      border-left: 5px solid #50c878;
      padding: 20px;
      margin: 25px 0;
      border-radius: 8px;
    }

    .info-row {
      display: flex;
      margin-bottom: 12px;
      font-size: 15px;
    }

    .info-label {
      font-weight: 600;
      width: 140px;
      color: #1a1a1a;
    }

    .info-value {
      color: #222222;
      font-weight: 500;
    }

    .button {
      display: inline-block;
      background: linear-gradient(135deg, #50c878, #4a90e2);
      color: #ffffff;
      padding: 14px 32px;
      font-size: 16px;
      font-weight: 600;
      text-decoration: none;
      border-radius: 50px;
      margin: 20px 0;
      box-shadow: 0 6px 15px rgba(80, 200, 120, 0.3);
    }

    .footer {
      background: #f4f7ff;
      padding: 30px 35px;
      text-align: center;
      font-size: 14px;
      color: #666666;
      border-top: 1px solid #e5e9f2;
    }

    .highlight {
      color: #50c878;
      font-weight: 600;
    }
  </style>
</head>

<body>
  @php
    $business = $user->business ?? null;
    $logoUrl = $business?->logo ? asset('storage/' . $business->logo) : asset('assets/img/nextgen_pro.png');
    $brandName = $business?->name ?: config('app.name');
  @endphp
  <div class="email-wrapper">

    <!-- Colorful Header with Logo -->
    <div class="header">
      <img src="{{ $logoUrl }}" alt="{{ $brandName }} Logo" class="logo">
      <h1>{{ $brandName }}</h1>
    </div>

    <!-- Main Content -->
    <div class="content">
      <p class="greeting">Hello {{ $user->name }}, 👋</p>

      <p class="message">
        Your user account has been created <span class="highlight">successfully</span>!
        Here are your login credentials:
      </p>

      <div class="info-box">
        <div class="info-row">
          <span class="info-label">Login Email:</span>
          <span class="info-value">{{ $user->email }}</span>
        </div>
        <div class="info-row">
          <span class="info-label">Password:</span>
          <span class="info-value">{{ $plainPassword }}</span>
        </div>

        @if ($user->getRoleNames()->first())
          <div class="info-row">
            <span class="info-label">Role:</span>
            <span class="info-value">{{ $user->getRoleNames()->first() }}</span>
          </div>
        @endif

        @if ($user->defaultBranch)
          <div class="info-row">
            <span class="info-label">Default Branch:</span>
            <span class="info-value">{{ $user->defaultBranch->name }}</span>
          </div>
        @endif
      </div>

      <p class="message" style="text-align:center; font-size:15px;">
        Please log in and <strong>change your password</strong> immediately after your first login for security.
      </p>

      <div style="text-align: center;">
        <a href="https://app.ngpks.com" class="button">Login to Your Account</a>
      </div>
    </div>

    <!-- Footer -->
    <div class="footer">
      <p>Thank you for joining us!<br>
        <strong>{{ $brandName }} Team</strong>
      </p>
      <p style="margin-top: 15px; font-size: 12px; color: #999;">
        This is an automated email. Please do not reply to this address.
      </p>
    </div>

  </div>
</body>

</html>
