<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PaymentReminder extends Mailable
{
    use Queueable, SerializesModels;

    public $reminderData;
    public $parentName;
    public $studentName;
    public $dueAmount;
    public $dueDate;

    public function __construct($reminderData)
    {
        $this->reminderData = $reminderData;
        $this->parentName = $reminderData['parent_name'];
        $this->studentName = $reminderData['student_name'];
        $this->dueAmount = $reminderData['due_amount'];
        $this->dueDate = $reminderData['due_date'];
    }

    public function build()
    {
        return $this->subject('Payment Reminder - Due ' . $this->dueDate)
                    ->view('emails.payment-reminder');
    }
}