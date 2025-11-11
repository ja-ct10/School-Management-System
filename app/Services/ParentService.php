<?php

namespace App\Services;

use App\Models\Parents;
use App\Models\User;
use App\Mail\ParentWelcomeVerification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Exception;

class ParentService
{
    /**
     * Create a new parent with associated user.
     */
    public function create(array $data)
    {
        $requestId = Str::uuid();

        try {
            DB::beginTransaction();

            // Create User
            $user = User::create([
                'name' => $data['first_name'] . ' ' . $data['last_name'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'username' => $data['username'],
                'email' => $data['email'],
                'tel_no' => $data['tel_no'] ?? null,
                'cp_no' => $data['cp_no'] ?? null,
                'Profile' => 1, // Parent profile
                'is_active' => 1,
                'created_by' => auth()->id(),
                'uuid' => Str::uuid(),
                'email_verification_token' => Str::random(64),
                'email_verification_token_expires_at' => now()->addHours(24),
                // Password will be set via email verification flow
                'password' => bcrypt(Str::random(12)), // Temporary password
            ]);

            // Create ParentInfo
            $parent = Parents::create([
                'user_id' => $user->id,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'suffix' => $data['suffix'] ?? null,
                'gender' => $data['gender'],
                'civil_status' => $data['civil_status'],
                'house_no' => $data['house_no'] ?? null,
                'street_name' => $data['street_name'] ?? null,
                'barangay' => $data['barangay'] ?? null,
                'city' => $data['city'],
                'province' => $data['province'],
                'telephone' => $data['tel_no'] ?? null,
                'cellphone' => $data['cp_no'] ?? null,
                'email' => $data['email'],
                'occupation' => $data['occupation'] ?? null,
                'is_active' => 1,
                'created_by' => auth()->id(),
                'uuid' => Str::uuid(),
            ]);

            DB::commit();

            // Send welcome email with verification and password setup
            $this->sendWelcomeEmail($user, $requestId);

            Log::info('Parent created successfully', [
                'user_id' => auth()->id(),
                'parent_id' => $parent->id,
                'request_id' => $requestId,
            ]);

            return $parent;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to create parent', [
                'user_id' => auth()->id(),
                'request_id' => $requestId,
                'error' => $e->getMessage(),
                'data' => array_diff_key($data, array_flip(['password'])), // Redact sensitive data
            ]);
            throw new Exception('Failed to create parent: ' . $e->getMessage());
        }
    }

    /**
     * Update an existing parent.
     */
    public function update($uuid, array $data)
    {
        $requestId = Str::uuid();

        try {
            DB::beginTransaction();

            $parent = Parents::where('uuid', $uuid)->firstOrFail();
            $user = $parent->user;

            // Update User
            $user->update([
                'name' => $data['first_name'] . ' ' . $data['last_name'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'username' => $data['username'],
                'email' => $data['email'],
                'tel_no' => $data['tel_no'] ?? null,
                'cp_no' => $data['cp_no'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            // Update ParentInfo
            $parent->update([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'middle_name' => $data['middle_name'] ?? null,
                'suffix' => $data['suffix'] ?? null,
                'gender' => $data['gender'],
                'civil_status' => $data['civil_status'],
                'house_no' => $data['house_no'] ?? null,
                'street_name' => $data['street_name'] ?? null,
                'barangay' => $data['barangay'] ?? null,
                'city' => $data['city'],
                'province' => $data['province'],
                'telephone' => $data['tel_no'] ?? null,
                'cellphone' => $data['cp_no'] ?? null,
                'email' => $data['email'],
                'occupation' => $data['occupation'] ?? null,
                'updated_by' => auth()->id(),
            ]);

            DB::commit();

            Log::info('Parent updated successfully', [
                'user_id' => auth()->id(),
                'parent_id' => $parent->id,
                'request_id' => $requestId,
            ]);

            return $parent;
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Failed to update parent', [
                'user_id' => auth()->id(),
                'parent_id' => $parent->id ?? null,
                'request_id' => $requestId,
                'error' => $e->getMessage(),
                'data' => array_diff_key($data, array_flip(['password'])),
            ]);
            throw new Exception('Failed to update parent: ' . $e->getMessage());
        }
    }

    /**
     * Send welcome email with verification and password setup.
     */
    private function sendWelcomeEmail(User $user, $requestId)
    {
        try {
            $plainPassword = $this->generateSecurePassword();
            $user->update([
                'password' => \Illuminate\Support\Facades\Hash::make($plainPassword)
            ]);
            Mail::to($user->email)->send(new ParentWelcomeVerification($user, $plainPassword));
            Log::info('Welcome email queued', [
                'user_id' => $user->id,
                'request_id' => $requestId,
            ]);
        } catch (Exception $e) {
            Log::error('Failed to queue welcome email', [
                'user_id' => $user->id,
                'request_id' => $requestId,
                'error' => $e->getMessage(),
            ]);
            // Don't throw here to avoid failing parent creation
        }
    }

    /**
     * Generate a secure password (duplicate from registration controller)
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
