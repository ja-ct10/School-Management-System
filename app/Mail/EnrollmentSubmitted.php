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
        
        // For ClientAdmin: get parent name from parent user
        // For ParentUser: get from authenticated user
        if (auth()->check() && auth()->user()->Profile == 1) {
            // If current user is a parent
            $this->parentName = auth()->user()->first_name . ' ' . auth()->user()->last_name;
        } elseif ($enrollment->student->studentInfo && $enrollment->student->studentInfo->parent_user_id) {
            // If admin created it, get parent name from student info
            $parent = \App\Models\User::find($enrollment->student->studentInfo->parent_user_id);
            $this->parentName = $parent ? ($parent->first_name . ' ' . $parent->last_name) : 'Parent';
        } else {
            $this->parentName = 'Parent';
        }
        
        $this->gradeLevel = $enrollment->grade_level;
        $this->schoolYear = $enrollment->school_year->name;
    }

    public function build()
    {
        return $this->subject('Enrollment Confirmation - ' . $this->studentName)
                    ->view('emails.enrollment-submitted');
    }
}