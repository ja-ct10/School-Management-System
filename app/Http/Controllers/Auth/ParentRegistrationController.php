<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Models\Parents;
use App\Models\User;
use App\Mail\ParentWelcomeVerification;
use Illuminate\Support\Facades\Mail;

class ParentRegistrationController extends Controller
{
    /**
     * Generate a unique username for parent users
     * Format: firstname.lastnameXX (XX = 2 random digits)
     *
     * @param string $firstName
     * @param string $lastName
     * @return string
     */
    private function generateUsername($firstName, $lastName)
    {
        do {
            $random = str_pad(mt_rand(0, 99), 2, '0', STR_PAD_LEFT);
            $username = strtolower($firstName . '.' . $lastName . $random);
        } while (User::where('username', $username)->exists());

        return $username;
    }

    /**
     * Generate a secure password
     * Requirements: min 8 chars, 1 upper, 1 lower, 1 number, 1 special !@#$
     * Avoid confusing characters: O0I1*&
     *
     * @return string
     */
    private function generateSecurePassword()
    {
        $length = 12;
        $lowercase = 'abcdefghjkmnpqrstuvwxyz'; // Excluded: i,l,o
        $uppercase = 'ABCDEFGHJKMNPQRSTUVWXYZ'; // Excluded: I,L,O
        $digits = '23456789'; // Excluded: 0,1
        $special = '!@#$'; // Only these special chars

        // Ensure at least one of each required character type
        $password = $lowercase[rand(0, strlen($lowercase) - 1)] .
                   $uppercase[rand(0, strlen($uppercase) - 1)] .
                   $digits[rand(0, strlen($digits) - 1)] .
                   $special[rand(0, strlen($special) - 1)];

        // Fill the rest randomly
        $allChars = $lowercase . $uppercase . $digits . $special;
        for ($i = strlen($password); $i < $length; $i++) {
            $password .= $allChars[rand(0, strlen($allChars) - 1)];
        }

        // Shuffle to randomize order
        return str_shuffle($password);
    }

    public function register(Request $request)
    {
        // Validate the incoming request data
        $validator = Validator::make($request->all(), [
            'role' => 'required|string|in:parent',
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'suffix' => 'nullable|string|max:10',
            'gender' => 'required|string|in:Male,Female,Other',
            'civil_status' => 'required|string|in:Single,Married,Widowed,Divorced',
            'occupation' => 'required|string|max:255',
            'house_no' => 'nullable|string|max:255',
            'street_name' => 'nullable|string|max:255',
            'barangay' => 'nullable|string|max:255',
            'city' => 'required|string|max:255',
            'province' => 'required|string|max:255',
            'telephone' => 'nullable|string|max:20',
            'cellphone' => 'required|string|max:20',
            'email' => 'required|string|email|max:255|unique:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        // Generate username and password
        $username = $this->generateUsername($request->first_name, $request->last_name);
        $password = $this->generateSecurePassword();

        // Create the user
        $user = User::create([
            'name' => $request->first_name . ' ' . $request->last_name,
            'first_name' => $request->first_name,
            'middle_name' => $request->middle_name,
            'last_name' => $request->last_name,
            'tel_no' => $request->telephone,
            'cp_no' => $request->cellphone,
            'email' => $request->email,
            'username' => $username,
            'password' => Hash::make($password),
            'Profile' => 1, // Parent profile
            'Parents' => 1,
            'uuid' => Str::uuid(),
            'is_active' => 0, // Inactive until email verification
            'created_by' => 1, // System user
            'email_verification_token' => Str::random(60),
            'email_verification_token_expires_at' => now()->addHours(24),
        ]);

        // Create the parent record
        $parent = Parents::create([
            'user_id' => $user->id,
            'first_name' => $request->first_name,
            'middle_name' => $request->middle_name,
            'last_name' => $request->last_name,
            'suffix' => $request->suffix,
            'gender' => $request->gender,
            'civil_status' => $request->civil_status,
            'occupation' => $request->occupation,
            'house_no' => $request->house_no,
            'street_name' => $request->street_name,
            'barangay' => $request->barangay,
            'city' => $request->city,
            'province' => $request->province,
            'telephone' => $request->telephone,
            'cellphone' => $request->cellphone,
            'email' => $request->email,
            'uuid' => Str::uuid(),
            'created_by' => 1, // System user
            'is_active' => 1,
        ]);

        // Send verification email
        Mail::to($user->email)->send(new ParentWelcomeVerification($user, $password));

        return response()->json([
            'message' => 'Registration successful. Please check your email for verification and login credentials.',
            'user_id' => $user->id
        ], 201);
    }
}
