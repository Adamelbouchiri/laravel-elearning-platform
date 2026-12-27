<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your account is approved</title>
</head>
<body style="margin: 0; padding: 24px; font-family: Arial, sans-serif; font-size: 16px; line-height: 1.5; color: #333333; background-color: #ffffff;">
    <p>Hi {{ $user->name }},</p>
    <p>Your account is approved. Choose a password to start learning:</p>
    <p><a href="{{ $url }}" style="color: #0f6b6e; font-weight: bold;">Set your password</a></p>
    <p>The link works once and expires in {{ $days }} days. After that, use "Forgot your password?" on the login page.</p>
    <p>If you did not register, you can ignore this email.</p>
</body>
</html>
