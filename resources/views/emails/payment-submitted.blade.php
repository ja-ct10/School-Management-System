<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Payment Confirmation</title>
</head>
<body>
    @if($isManual)
        <h1>✓ Payment Submission Received!</h1>
        
        <p>Dear {{ $parentName }},</p>
        
        <p>Thank you for submitting your payment. We have received your proof of payment and it is currently under review.</p>
        
        <h3>Payment Details:</h3>
        <p><strong>Total Amount:</strong> ₱{{ number_format($paymentData['total_amount'], 2) }}</p>
        <p><strong>Mode of Payment:</strong> {{ $paymentData['mode_of_payment'] }}</p>
        <p><strong>Status:</strong> Pending Review</p>
        <p><strong>Date Submitted:</strong> {{ $paymentData['date_submitted'] }}</p>
        
        @if(!empty($paymentData['payment_details']))
        <h4>Breakdown:</h4>
        <ul>
            @foreach($paymentData['payment_details'] as $detail)
            <li>{{ $detail['fee_name'] }}: ₱{{ number_format($detail['amount'], 2) }}</li>
            @endforeach
        </ul>
        @endif
        
        @if($paymentData['remarks'])
        <p><strong>Remarks:</strong> {{ $paymentData['remarks'] }}</p>
        @endif
        
        @if($paymentData['has_proof'])
        <p><em>Proof of payment has been attached to your submission.</em></p>
        @endif
        
        <p>Your payment is currently being reviewed. You will receive another email once it has been approved.</p>
    @else
        <h1>✓ Payment Approved!</h1>
        
        <p>Dear {{ $parentName }},</p>
        
        <p>Great news! Your payment has been approved.</p>
        
        <h3>Payment Details:</h3>
        @if(isset($paymentData['student_name']))
        <p><strong>Student:</strong> {{ $paymentData['student_name'] }}</p>
        @endif
        <p><strong>Total Amount:</strong> ₱{{ number_format($paymentData['total_amount'], 2) }}</p>
        <p><strong>Mode of Payment:</strong> {{ $paymentData['mode_of_payment'] }}</p>
        <p><strong>Status:</strong> Approved ✓</p>
        <p><strong>Date Submitted:</strong> {{ $paymentData['date_submitted'] }}</p>
        @if(isset($paymentData['date_approved']))
        <p><strong>Date Approved:</strong> {{ $paymentData['date_approved'] }}</p>
        @endif
        
        @if(!empty($paymentData['payment_details']))
        <h4>Breakdown:</h4>
        <ul>
            @foreach($paymentData['payment_details'] as $detail)
            <li>{{ $detail['fee_name'] }}: ₱{{ number_format($detail['amount'], 2) }}</li>
            @endforeach
        </ul>
        @endif
        
        @if(isset($paymentData['remarks']) && $paymentData['remarks'])
        <p><strong>Remarks:</strong> {{ $paymentData['remarks'] }}</p>
        @endif
        
        <p>Thank you for your payment!</p>
    @endif
    
    <hr>
    <p>Best regards,<br>
    <strong>School Administration Team</strong></p>
    
    <p style="color: #888; font-size: 12px;">This is an automated message. Please do not reply to this email.</p>
</body>
</html>