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

    public function __construct($paymentData)
    {
        $this->paymentData = $paymentData;
        $this->parentName = $paymentData['parent_name'];
        $this->totalAmount = $paymentData['total_amount'];
    }

    public function build()
    {
        return $this->subject('Payment Confirmation - ₱' . number_format($this->totalAmount, 2))
                    ->view('emails.payment-submitted');
    }
}