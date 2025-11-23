<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public $paymentData;
    public $parentName;
    public $totalAmount;
    public $isManual;

    public function __construct($paymentData)
    {
        $this->paymentData = $paymentData;
        $this->parentName = $paymentData['parent_name'];
        $this->totalAmount = $paymentData['total_amount'];
        $this->isManual = $paymentData['is_manual'] ?? false;
    }

    public function build()
    {
        $subject = $this->isManual 
            ? 'Payment Submission Received - ₱' . number_format($this->totalAmount, 2)
            : 'Payment Confirmed - ₱' . number_format($this->totalAmount, 2);
            
        return $this->subject($subject)
                    ->view('emails.payment-submitted');
    }
}