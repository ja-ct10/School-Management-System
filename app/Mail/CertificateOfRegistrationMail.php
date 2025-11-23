<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class CertificateOfRegistrationMail extends Mailable
{
    public $studentFirstName;
    public $studentLastName;
    public $studentDateOfBirth;
    public $parentFullName;
    public $fullAddress;
    public $schoolYear;
    public $superAdminName;

    /**
     * Create a new message instance.
     *
     * @param string $studentFirstName
     * @param string $studentLastName
     * @param string $studentDateOfBirth
     * @param string $parentFullName
     * @param string $fullAddress
     * @param string $schoolYear
     * @param string $superAdminName
     */
    public function __construct(
        $studentFirstName,
        $studentLastName,
        $studentDateOfBirth,
        $parentFullName,
        $fullAddress,
        $schoolYear,
        $superAdminName
    ) {
        $this->studentFirstName = $studentFirstName;
        $this->studentLastName = $studentLastName;
        $this->studentDateOfBirth = $studentDateOfBirth;
        $this->parentFullName = $parentFullName;
        $this->fullAddress = $fullAddress;
        $this->schoolYear = $schoolYear;
        $this->superAdminName = $superAdminName;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Certificate of Registration - Enroll360')
                    ->view('emails.certificate_of_registration')
                    ->with([
                        'studentFirstName' => $this->studentFirstName,
                        'studentLastName' => $this->studentLastName,
                        'studentDateOfBirth' => $this->studentDateOfBirth,
                        'parentFullName' => $this->parentFullName,
                        'fullAddress' => $this->fullAddress,
                        'schoolYear' => $this->schoolYear,
                        'superAdminName' => $this->superAdminName,
                    ]);
    }
}
