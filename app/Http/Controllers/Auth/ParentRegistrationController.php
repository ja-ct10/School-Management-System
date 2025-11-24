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
use Illuminate\Support\Facades\DB;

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
            $fName = preg_replace('/\s+/', '', $firstName);
            $lName = preg_replace('/\s+/', '', $lastName);
            $username = strtolower($fName . '.' . $lName . $random);
        } while (User::where('username', $username)->exists());

        return $username;
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param  array  $data
     * @return \Illuminate\Contracts\Validation\Validator
     */
    protected function validator(array $data)
    {
        return Validator::make($data, [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'suffix' => ['nullable', 'string', 'max:10'],
            'email' => [
                'required', 'string', 'email', 'max:255', 'unique:users',
                function ($attribute, $value, $fail) {
                    if (!Str::endsWith($value, ['@gmail.com', '@yahoo.com'])) {
                        $fail('Please contact system administrator.');
                    }
                },
            ],
            'tel_no' => ['nullable', 'string', 'max:20'],
            'cp_no' => ['nullable', 'string', 'max:11'],
            'gender' => ['required', 'string', 'max:10'],
            'civil_status' => ['required', 'string', 'max:20'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'house_no' => ['nullable', 'string', 'max:255'],
            'street_name' => ['nullable', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:255'],
            'city_municipality' => ['nullable', 'string', 'max:255'],
            'province' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * Create a new user instance after a valid registration.
     *
     * @param  array  $data
     * @return \App\Models\User
     */
    protected function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            // Concatenate full name
            $fullName = $data['first_name']
                        . ' '
                        . ($data['middle_name'] ?? '')
                        . ' '
                        . $data['last_name']
                        . (!empty($data['suffix']) ? ' ' . $data['suffix'] : '');
            $fullName = trim(preg_replace('/\s+/', ' ', $fullName));

            // Auto-generate username
            $username = strtolower($data['first_name'] . '.' . $data['last_name']);

            // Auto-generate password
            $rawPassword = $data['last_name'] . rand(1000, 9999);
            $hashedPassword = Hash::make($rawPassword);

            // Create user record
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'suffix' => $data['suffix'] ?? null,
                'name' => $fullName,
                'username' => $username,
                'email' => $data['email'],
                'tel_no' => $data['tel_no'] ?? null,
                'cp_no' => $data['cp_no'] ?? null,
                'password' => $hashedPassword,
                'Profile' => 1, // Parent
                'Parents' => 1,
                'uuid' => Str::uuid(),
                'is_active' => 0,
                'created_by' => 1,
                'email_verification_token' => Str::random(60),
                'email_verification_token_expires_at' => now()->addHours(24),
            ]);

            // Concatenate full address
            $fullAddress = ($data['house_no'] ?? '') . ' ' . ($data['street_name'] ?? '') . ', '
                         . ($data['barangay'] ?? '') . ', '
                         . ($data['city_municipality'] ?? '') . ', '
                         . ($data['province'] ?? '');
            $fullAddress = trim(preg_replace('/(,\s)+/', ', ', $fullAddress, -1));

            // Create parent_info record
            Parents::create([
                'user_id' => $user->id,
                'gender' => $data['gender'],
                'civil_status' => $data['civil_status'],
                'occupation' => $data['occupation'] ?? null,
                'house_no' => $data['house_no'] ?? null,
                'street_name' => $data['street_name'] ?? null,
                'barangay' => $data['barangay'] ?? null,
                'city_municipality' => $data['city_municipality'] ?? null,
                'province' => $data['province'] ?? null,
                'address' => $fullAddress,
            ]);

            // Return user with raw password for display or email
            $user->raw_password = $rawPassword;
            return $user;
        });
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
            'city_municipality' => 'required|string|max:255',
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

        // Concatenate full address
        $fullAddress = ($request->house_no ?? '') . ' ' . ($request->street_name ?? '') . ', ' .
                       ($request->barangay ?? '') . ', ' . ($request->city_municipality ?? '') . ', ' .
                       ($request->province ?? '');
        $fullAddress = trim(preg_replace('/(,\s)+/', ', ', $fullAddress, -1));

        // Create the parent record
        $parent = Parents::create([
            'user_id' => $user->id,
            'gender' => $request->gender,
            'civil_status' => $request->civil_status,
            'occupation' => $request->occupation,
            'house_no_street' => ($request->house_no ?? '') . ' ' . ($request->street_name ?? ''),
            'barangay' => $request->barangay,
            'city_municipality' => $request->city_municipality,
            'province' => $request->province,
            'address' => $fullAddress,
            'uuid' => Str::uuid(),
            'created_by' => 1, // System user
            'updated_by' => null,
        ]);

        // Send verification email
        Mail::to($user->email)->send(new ParentWelcomeVerification($user, $password));

        return response()->json([
            'message' => 'Registration successful. Please check your email for verification and login credentials.',
            'user_id' => $user->id
        ], 201);
    }

    /**
     * Generate a secure password with at least 12 characters
     * containing at least one uppercase, one lowercase, one digit, and one special character
     *
     * @return string
     */
    private function generateSecurePassword()
    {
        $length = 12;
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $digits = '0123456789';
        $special = '@$!#%&*';

        $password = $lowercase[rand(0, strlen($lowercase) - 1)] .
                   $uppercase[rand(0, strlen($uppercase) - 1)] .
                   $digits[rand(0, strlen($digits) - 1)] .
                   $special[rand(0, strlen($special) - 1)];

        $allChars = $lowercase . $uppercase . $digits . $special;
        for ($i = strlen($password); $i < $length; $i++) {
            $password .= $allChars[rand(0, strlen($allChars) - 1)];
        }

        return str_shuffle($password);
    }
}
