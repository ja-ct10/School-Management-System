<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Certificate of Registration</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 700px; margin: 0 auto; padding: 20px; }
        .header { background-color: #007bff; color: white; padding: 20px; text-align: center; }
        .header img { max-width: 120px; margin-bottom: 10px; }
        .content { padding: 20px; background-color: #f9f9f9; }
        .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
        .signature { margin-top: 40px; text-align: left; line-height: 1.3; }
        .title { font-weight: bold; font-size: 20px; display: block; text-align: center; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
            <div class="header">
                <h1>Enroll360</h1>
            </div>

        <div class="content">
            <span class="title">Certificate of Registration</span>

            <p>To whom this may concern:</p>

            <p>
                This is to certify that based on the records filed in this school,
                <strong>{{ $studentFirstName }} {{ $studentLastName }}</strong>,
                born on <strong>{{ $studentDateOfBirth }}</strong> to
                <strong>{{ $parentFullName ?: 'N/A' }}</strong> and a bonafide resident of
                <strong>{{ $fullAddress }}</strong>, has been enrolled in this school during
                S.Y. <strong>{{ $schoolYear }}</strong>.
            </p>

            <div class="signature">
                <p>Certified True and Correct:</p>
                <br />
                <p><strong>{{ $superAdminName ?: 'Master Teacher II / In-Charge on Records' }}</strong><br />
                Master Teacher II / In-Charge on Records</p>
            </div>
        </div>

        <div class="footer">
            <p>This document is system-generated and does not require a physical signature.</p>
        </div>
    </div>
</body>
</html>
