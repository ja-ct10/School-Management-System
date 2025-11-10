<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use App\Models\Parents;
use App\Models\User;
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
            'birthdate' => 'required|date|before:today',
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

        try {
            // Generate a unique username
            $username = $this->generateUniqueUsername($request->first_name, $request->last_name);

            // Create user account
            $user = User::create([
                'name' => $request->first_name . ' ' . $request->last_name,
                'first_name' => $request->first_name,
                'middle_name' => $request->middle_name,
                'last_name' => $request->last_name,
                'tel_no' => $request->telephone,
                'cp_no' => $request->cellphone,
                'email' => $request->email,
                'username' => $username,
                'password' => Hash::make($request->cellphone), // Use cellphone as initial password
                'Profile' => 1, // Parent profile
                'Parents' => 1,
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'is_active' => 1,
                'is_deleted' => 0,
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
                'birthdate' => $request->birthdate,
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
                'uuid' => (string) \Illuminate\Support\Str::uuid(),
                'created_by' => 0, // System created
                'updated_by' => null,
                'is_active' => 1,
                'is_deleted' => 0,
            ]);

            return response()->json([
                'success' => true,
                'message' => '🎉 Welcome aboard! Your parent account has been created successfully. You can now access the system.',
                'data' => [
                    'user' => $user,
                    'parent' => $parent,
                ]
            ], 201);

        } catch (\Exception $e) {
            // If user was created but parent creation failed, delete user
            if (isset($user)) {
                $user->delete();
            }

            return response()->json([
                'success' => false,
                'message' => 'Registration failed. Please try again.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate a unique username
     *
     * @param string $firstName
     * @param string $lastName
     * @return string
     */
    private function generateUniqueUsername($firstName, $lastName)
    {
        $baseUsername = strtolower($firstName . '.' . $lastName);
        $username = $baseUsername;
        $counter = 1;

        while (User::where('username', $username)->exists()) {
            $username = $baseUsername . $counter;
            $counter++;
        }

        return $username;
    }
}
