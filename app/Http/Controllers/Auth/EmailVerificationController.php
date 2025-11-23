<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Parents;

class EmailVerificationController extends Controller
{
    /**
     * Verify email using token
     *
     * @param string $token
     * @return \Illuminate\Http\Response
     */
    public function verify($token)
    {
        try {
            Log::info("Email verification attempt with token: {$token}");

            $user = User::where('email_verification_token', $token)
                       ->where('email_verification_token_expires_at', '>', now())
                       ->first();

            if (!$user) {
                Log::warning("Invalid or expired verification token attempted: {$token}");
                return view('auth.verify-error', [
                    'message' => 'Invalid or expired verification link. Please request a new verification email.'
                ]);
            }

            if ($user->email_verified_at) {
                Log::info("User {$user->id} already verified, showing success page");
                return view('auth.verify-success', [
                    'message' => 'Your email has already been verified. You can now log in to your account.',
                    'username' => $user->username
                ]);
            }

            DB::beginTransaction();

            // Verify email and activate account
            $user->update([
                'email_verified_at' => now(),
                'is_active' => 1,
                'email_verification_token' => null,
                'email_verification_token_expires_at' => null,
            ]);

            // Also activate parent profile
            $parent = Parents::where('user_id', $user->id)->first();
            if ($parent) {
                $parent->update(['is_active' => 1]);
                Log::info("Parent profile activated for user: {$user->id}");
            }

            DB::commit();

            Log::info("Email verified successfully for user: {$user->id}, account activated");

            return view('auth.verify-success', [
                'message' => 'Your email has been verified successfully! You can now log in to your account.',
                'username' => $user->username
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Email verification failed: ' . $e->getMessage(), [
                'token' => $token,
                'trace' => $e->getTraceAsString()
            ]);

            return view('auth.verify-error', [
                'message' => 'Verification failed. Please try again or contact support.'
            ]);
        }
    }

    /**
     * Resend verification email
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resend(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email'
        ]);

        try {
            $user = User::where('email', $request->email)
                       ->whereNull('email_verified_at')
                       ->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'No unverified account found with this email address.'
                ], 404);
            }

            // Generate new token
            $verificationToken = \Illuminate\Support\Str::random(64);
            $tokenExpiresAt = now()->addHours(env('PARENT_VERIFY_TTL', 24));

            $user->update([
                'email_verification_token' => $verificationToken,
                'email_verification_token_expires_at' => $tokenExpiresAt,
            ]);

            // Generate new password for security
            $plainPassword = $this->generateSecurePassword();

            $user->update([
                'password' => \Illuminate\Support\Facades\Hash::make($plainPassword)
            ]);

            // Send new verification email
            \Illuminate\Support\Facades\Mail::to($user->email)->send(
                new \App\Mail\ParentWelcomeVerification($user, $plainPassword)
            );

            Log::info("Verification email resent for user: {$user->id}");

            return response()->json([
                'success' => true,
                'message' => 'Verification email has been sent. Please check your email.'
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to resend verification email: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to send verification email. Please try again later.'
            ], 500);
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
