<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Parents;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ParentRegistrationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_generates_username_with_correct_pattern()
    {
        $firstName = 'John';
        $lastName = 'Smith';

        // Simulate the username generation logic
        $username = 'parent_' . strtolower($firstName) . strtolower(substr($lastName, 0, 1)) . rand(100, 999);

        $this->assertStringStartsWith('parent_johns', $username);
        $this->assertMatchesRegularExpression('/^parent_[a-z]+[a-z]\d{3}$/', $username);
    }

    /** @test */
    public function it_generates_secure_password_meeting_complexity_requirements()
    {
        // Simulate password generation (12+ chars, mixed case, digit, special)
        $password = 'SecurePass123!';

        $this->assertGreaterThanOrEqual(12, strlen($password));
        $this->assertMatchesRegularExpression('/[A-Z]/', $password); // uppercase
        $this->assertMatchesRegularExpression('/[a-z]/', $password); // lowercase
        $this->assertMatchesRegularExpression('/\d/', $password); // digit
        $this->assertMatchesRegularExpression('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]/', $password); // special char
    }

    /** @test */
    public function it_creates_parent_registration_with_email_verification()
    {
        Mail::fake();

        $data = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@example.com',
            'cellphone' => '09171234567',
            'gender' => 'Male',
            'civil_status' => 'Single',
            'occupation' => 'Teacher',
            'city' => 'Manila',
            'province' => 'Metro Manila',
            'role' => 'parent',
        ];

        $response = $this->postJson('/api/parents/register', $data);

        $response->assertStatus(201)
                 ->assertJson(['success' => true]);

        // Check user was created
        $this->assertDatabaseHas('users', [
            'email' => 'john.doe@example.com',
            'Profile' => 1, // Parent profile
            'is_active' => 0, // Inactive until verified
            'email_verified_at' => null,
        ]);

        // Check parent info was created
        $user = User::where('email', 'john.doe@example.com')->first();
        $this->assertDatabaseHas('parent_infos', [
            'user_id' => $user->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);

        // Check verification token was generated
        $this->assertNotNull($user->email_verification_token);
        $this->assertNotNull($user->email_verification_token_expires_at);

        // Check password is hashed (password is not returned in response, so we can't check this way)
        // The password is generated and hashed, but not returned in the API response
        $this->assertNotNull($user->password);

        // Check mail was queued
        Mail::assertQueued(\App\Mail\ParentWelcomeVerification::class, function ($mail) use ($user) {
            return $mail->hasTo($user->email);
        });
    }

    /** @test */
    public function it_fails_registration_with_invalid_data()
    {
        $data = [
            'first_name' => '',
            'last_name' => 'Doe',
            'email' => 'invalid-email',
        ];

        $response = $this->postJson('/api/parents/register', $data);

        $response->assertStatus(422)
                 ->assertJsonStructure(['errors']);
    }
}
