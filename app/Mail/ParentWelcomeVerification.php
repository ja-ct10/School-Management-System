<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class ParentWelcomeVerification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $user;
    public $plainPassword;
    public $verificationUrl;

    /**
     * Create a new message instance.
     *
     * @param \App\Models\User $user
     * @param string $plainPassword
     * @return void
     */
    public function __construct($user, $plainPassword)
    {
        $this->user = $user;
        $this->plainPassword = $plainPassword;
        $this->verificationUrl = URL::to('/verify-email/' . $user->email_verification_token);
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Welcome to School Management System - Verify Your Email')
                    ->view('emails.parent-welcome-verification')
                    ->with([
                        'user' => $this->user,
                        'plainPassword' => $this->plainPassword,
                        'verificationUrl' => $this->verificationUrl,
                    ]);
    }
}
