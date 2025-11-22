<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Enrollment Confirmation</title>
</head>
<body>
    <h1>✓ Enrollment Submitted Successfully!</h1>
    
    <p>Dear {{ $parentName }},</p>
    
    <p>Your enrollment has been received and is being processed.</p>
    
    <h3>Enrollment Details:</h3>
    <p><strong>Student Name:</strong> {{ $studentName }}</p>
    <p><strong>Grade Level:</strong> {{ $gradeLevel }}</p>
    <p><strong>School Year:</strong> {{ $schoolYear }}</p>
    <p><strong>Enrollment Type:</strong> {{ $enrollment->is_new ? 'New Student' : 'Returning Student' }}</p>
    <p><strong>Date Submitted:</strong> {{ $enrollment->created_at->format('F d, Y - h:i A') }}</p>
    
    <h3>What's Next?</h3>
    <ul>
        <li>Our admissions team will review your application</li>
        <li>You will receive a notification once approved</li>
        <li>Please ensure all required documents are submitted</li>
    </ul>
    
    <p>Thank you!</p>
    <p><strong>School Administration Team</strong></p>
</body>
</html>