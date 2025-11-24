<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Password;

class ParentWelcomeVerification extends Mailable
{

    public $user;
    public $plainPassword;
    public $verificationUrl;
    public $resetPasswordUrl;

    /**
     * Create a new message instance.
     *
     * @param \App\Models\User $user
     * @param string $plainPassword
     * @return void
     */
    public function __construct($user, $plainPassword = null)
    {
        $this->user = $user;
        $this->plainPassword = $plainPassword;
        $this->verificationUrl = URL::signedRoute('parent.verification.verify', [
            'token' => $user->email_verification_token,
        ]);

        $token = Password::broker()->createToken($user);
        $this->resetPasswordUrl = url('password/reset', $token) . '?email=' . urlencode($user->email);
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
                        'verificationUrl' => $this->verificationUrl,
                        'passwordResetUrl' => $this->resetPasswordUrl,
                    ]);
    }
}
