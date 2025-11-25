<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Enroll 360</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #007bff; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background-color: #f9f9f9; }
        .button { display: inline-block; padding: 10px 20px; background-color: #28a745; color: white; text-decoration: none; border-radius: 5px; }
        .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
        .credentials { background-color: #fff; padding: 15px; border: 1px solid #ddd; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Welcome to Enroll360</h1>
        </div>
        <div class="content">
            <p>Dear {{ $user->first_name }} {{ $user->last_name }},</p>

            <p>Your parent account has been created successfully.</p>

            <div class="credentials">
                <h3>Your Account Credentials:</h3>
                <p><strong>Username:</strong> {{ $user->username }}</p>
                <p><strong>Password:</strong> {{ $plainPassword }}</p>
                <p style="color: #dc3545;"><strong>⚠️ Security Notice:</strong> Please change your password immediately after your first login for security purposes.</p>
            </div>

            <p>To activate your account and start using the system, please verify your email address by clicking the button below:</p>

            <p style="text-align: center;">
                <a href="{{ $verificationUrl }}" class="button" style="background-color: #00b44bff; color: white;">Verify Email Address</a>
            </p>

            <p style="text-align: center; margin-top: 15px;">
                <a href="{{ $passwordResetUrl }}" class="button" style="background-color: #007bff; color: white;">Change Password</a>
            </p>

            <p>If the button doesn't work, you can copy and paste this link into your browser:</p>
            <p>{{ $verificationUrl }}</p>

            <p><strong>Note:</strong> This verification link will expire in 24 hours. If you didn't create this account, please ignore this email.</p>

            <p>If you have any questions, please contact our support team.</p>

            <p>Best regards,<br>
            Enroll360 Team</p>
        </div>
        <div class="footer">
            <p>This is an automated message. Please do not reply to this email.</p>
        </div>
    </div>
</body>
</html>
