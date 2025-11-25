<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Barryvdh\DomPDF\Facade\Pdf;

class CertificateOfRegistrationMail extends Mailable
{
    public $studentFirstName;
    public $studentLastName;
    public $studentDateOfBirth;
    public $parentFullName;
    public $fullAddress;
    public $schoolYear;

    /**
     * Create a new message instance.
     *
     * @param string $studentFirstName
     * @param string $studentLastName
     * @param string $studentDateOfBirth
     * @param string $parentFullName
     * @param string $fullAddress
     * @param string $schoolYear
     */
    public function __construct(
        $studentFirstName,
        $studentLastName,
        $studentDateOfBirth,
        $parentFullName,
        $fullAddress,
        $schoolYear
    ) {
        $this->studentFirstName = $studentFirstName;
        $this->studentLastName = $studentLastName;
        $this->studentDateOfBirth = $studentDateOfBirth;
        $this->parentFullName = $parentFullName;
        $this->fullAddress = $fullAddress;
        $this->schoolYear = $schoolYear;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        // Generate PDF from the blade view
        $pdf = Pdf::loadView('emails.certificate_of_registration', [
            'studentFirstName' => $this->studentFirstName,
            'studentLastName' => $this->studentLastName,
            'studentDateOfBirth' => $this->studentDateOfBirth,
            'parentFullName' => $this->parentFullName,
            'fullAddress' => $this->fullAddress,
            'schoolYear' => $this->schoolYear,
        ])->setPaper('a4', 'portrait');

        // Send email with only PDF attachment and simple text message
        return $this->subject('Certificate of Registration - Enroll360')
            ->text('emails.plain_certificate_of_registration') // simple email with parent greeting
            ->with(['parentFullName' => $this->parentFullName])
            ->attachData($pdf->output(), 'certificate_of_registration.pdf', [
                'mime' => 'application/pdf',
            ]);
    }
}
