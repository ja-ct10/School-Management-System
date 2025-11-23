<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Students;
use App\Mail\CertificateOfRegistrationMail;
use Illuminate\Support\Facades\Mail;

class CertificateController extends Controller
{
    /**
     * Send Certificate of Registration email to a parent by their email address.
     *
     * @param  Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendCertificateEmail(Request $request)
    {
        $email = $request->input('email');
        if (!$email) {
            return response()->json(['error' => 'Email is required.'], 400);
        }

        $parentUser = User::where('email', $email)->first();

        if (!$parentUser) {
            return response()->json(['error' => 'Parent user not found for the given email.'], 404);
        }

        // Eager load user and parent.user relationships for the student
        $student = Students::with(['user', 'parent.user'])->where('parent_user_id', $parentUser->id)->first();

        if (!$student) {
            return response()->json(['error' => 'Student record not found for the parent user.'], 404);
        }

        // Retrieve the super admin user named 'Julie Ann Tiron'
        $superAdminUser = User::where('first_name', 'Julie Ann')->where('last_name', 'Tiron')->first();

        $fullAddress = $student->address ?? 'N/A';
        $schoolYear = '2023-2024';
        $superAdminName = $superAdminUser ? $superAdminUser->first_name . ' ' . $superAdminUser->last_name : 'Master Teacher II / In-Charge on Records';

        // Prepare flattened variables for mailable
        $studentFirstName = optional($student->user)->first_name ?? '';
        $studentLastName = optional($student->user)->last_name ?? '';
        $studentDateOfBirth = $student->date_of_birth ?? '-';
        $parentFirstName = optional(optional($student->parent)->user)->first_name ?? '';
        $parentLastName = optional(optional($student->parent)->user)->last_name ?? '';
        $parentFullName = trim($parentFirstName . ' ' . $parentLastName);

        Mail::to($email)->send(new CertificateOfRegistrationMail(
            $studentFirstName,
            $studentLastName,
            $studentDateOfBirth,
            $parentFullName,
            $fullAddress,
            $schoolYear,
            $superAdminName
        ));


        return response()->json(['message' => 'Certificate of Registration email sent successfully.'], 200);
    }
}
