<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\Parents;
use App\Models\User;
use App\Mail\ParentWelcomeVerification;
use App\Rules\PhilippineMobileRule;

class ParentRegistrationController extends Controller
{
    /**
     * Handle parent registration
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(Request $request)
    {
        // Validate the request
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'suffix' => 'nullable|string|max:50',

            'gender' => 'required|in:Male,Female,Other',
            'civil_status' => 'required|in:Single,Married,Widowed,Divorced',
            'occupation' => 'required|string|max:255',
            'house_no' => 'nullable|string|max:255',
            'street_name' => 'nullable|string|max:255',
            'barangay' => 'nullable|string|max:255',
            'city' => 'required|string|max:255',
            'province' => 'required|string|max:255',
            'telephone' => 'nullable|string|max:20',
            'cellphone' => ['required', 'string', new PhilippineMobileRule],
            'email' => 'required|string|email|max:255|unique:users,email',
            'role' => 'required|in:parent',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = null;
        $parent = null;
        $plainPassword = null;

        try {
            // Generate unique username and secure password
            $username = $this->generateUniqueUsername($request->first_name, $request->last_name);
            $plainPassword = $this->generateSecurePassword();

            // Generate verification token
            $verificationToken = Str::random(64);
            $tokenExpiresAt = now()->addHours(env('PARENT_VERIFY_TTL', 24));

            DB::beginTransaction();

            // Create user account (inactive until verified)
            $user = User::create([
                'name' => $request->first_name . ' ' . $request->last_name,
                'first_name' => $request->first_name,
                'middle_name' => $request->middle_name,
                'last_name' => $request->last_name,
                'tel_no' => $request->telephone,
                'cp_no' => $request->cellphone,
                'email' => $request->email,
                'username' => $username,
                'password' => Hash::make($plainPassword),
                'Profile' => 1, // Parent profile
                'Parents' => 1,
                'uuid' => (string) Str::uuid(),
                'is_active' => 0, // Inactive until verified
                'is_deleted' => 0,
                'email_verified_at' => null,
                'email_verification_token' => $verificationToken,
                'email_verification_token_expires_at' => $tokenExpiresAt,
                'created_by' => 0, // System created
                'updated_by' => null,
            ]);

            // Create parent profile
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
                'uuid' => (string) Str::uuid(),
                'created_by' => 0, // System created
                'updated_by' => null,
                'is_active' => 0, // Inactive until verified
                'is_deleted' => 0,
            ]);

            // Queue the welcome verification email
            try {
                Mail::to($user->email)->queue(new ParentWelcomeVerification($user, $plainPassword));
            } catch (\Exception $mailException) {
                Log::error('Failed to queue welcome verification email for user ' . $user->id . ': ' . $mailException->getMessage());
                // Continue with registration even if mail fails
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Registration successful. Check your email to verify your account.',
                'data' => [
                    'user_id' => $user->uuid,
                    'email' => $user->email,
                ]
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            // Clean up created records if any
            if ($user) {
                $user->delete();
            }
            if ($parent) {
                $parent->delete();
            }

            Log::error('Parent registration failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Registration failed. Please try again.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate a unique username in format: parent_[first_name][last_initial][random_number]
     *
     * @param string $firstName
     * @param string $lastName
     * @return string
     */
    private function generateUniqueUsername($firstName, $lastName)
    {
        $firstName = strtolower(preg_replace('/[^a-zA-Z]/', '', $firstName));
        $lastInitial = strtolower(substr($lastName, 0, 1));
        $randomDigits = rand(100, 999); // 3-4 digits

        $username = "parent_{$firstName}{$lastInitial}{$randomDigits}";

        // Ensure uniqueness
        $counter = 1;
        $originalUsername = $username;
        while (User::where('username', $username)->exists()) {
            $username = $originalUsername . $counter;
            $counter++;
        }

        return $username;
    }

    /**
     * Generate a secure password with at least 12 characters
     * containing uppercase, lowercase, digit, and special character
     *
     * @return string
     */
    private function generateSecurePassword()
    {
        $length = 12;
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $digits = '0123456789';
        $special = '!@#$%^&*()_+-=[]{}|;:,.<>?';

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
}
