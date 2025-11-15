<?php

namespace App\Mail;

use App\Models\Enrollments;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class EnrollmentSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    public $enrollment;
    public $studentName;
    public $parentName;
    public $gradeLevel;
    public $schoolYear;

    public function __construct(Enrollments $enrollment)
    {
        $this->enrollment = $enrollment;
        $this->studentName = $enrollment->student->first_name . ' ' . $enrollment->student->last_name;
        $this->parentName = auth()->user()->first_name . ' ' . auth()->user()->last_name;
        $this->gradeLevel = $enrollment->grade_level;
        $this->schoolYear = $enrollment->school_year->name;
    }

    public function build()
    {
        return $this->subject('Enrollment Confirmation - ' . $this->studentName)
                    ->view('emails.enrollment-submitted');
    }
}