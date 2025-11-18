<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_verifies_email_with_valid_token()
    {
        $user = User::factory()->create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'username' => 'testuser1',
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'created_by' => 1,
            'email_verified_at' => null,
            'is_active' => 0,
            'email_verification_token' => 'valid-token-123',
            'email_verification_token_expires_at' => Carbon::now()->addHours(24),
        ]);

        $response = $this->get("/verify-email/{$user->email_verification_token}");

        $response->assertStatus(200);
        $response->assertViewIs('auth.verify-success');

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertEquals(1, $user->is_active);
        $this->assertNull($user->email_verification_token);
        $this->assertNull($user->email_verification_token_expires_at);
    }

    /** @test */
    public function it_fails_verification_with_invalid_token()
    {
        $response = $this->get('/verify-email/invalid-token');

        $response->assertStatus(200);
        $response->assertViewIs('auth.verify-error');
    }

    /** @test */
    public function it_fails_verification_with_expired_token()
    {
        $user = User::factory()->create([
            'first_name' => 'Jane',
            'last_name' => 'Smith',
            'username' => 'testuser2',
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'created_by' => 1,
            'email_verified_at' => null,
            'is_active' => 0,
            'email_verification_token' => 'expired-token-123',
            'email_verification_token_expires_at' => Carbon::now()->subHours(1), // Expired
        ]);

        $response = $this->get("/verify-email/{$user->email_verification_token}");

        $response->assertStatus(200);
        $response->assertViewIs('auth.verify-error');

        $user->refresh();
        $this->assertNull($user->email_verified_at);
        $this->assertEquals(0, $user->is_active);
    }

    /** @test */
    public function it_resends_verification_email()
    {
        $user = User::factory()->create([
            'first_name' => 'Alice',
            'last_name' => 'Brown',
            'username' => 'testuser3',
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'created_by' => 1,
            'email_verified_at' => null,
            'is_active' => 0,
            'email_verification_token' => 'old-token',
            'email_verification_token_expires_at' => Carbon::now()->addHours(24),
        ]);

        $response = $this->post('/parent/resend-verification', [
            'email' => $user->email,
        ]);

        $response->assertStatus(200)
                 ->assertJson(['success' => true]);

        $user->refresh();
        $this->assertNotEquals('old-token', $user->email_verification_token);
        $this->assertNotNull($user->email_verification_token_expires_at);
    }

    /** @test */
    public function it_blocks_login_for_unverified_parent()
    {
        $user = User::factory()->create([
            'first_name' => 'Bob',
            'last_name' => 'Wilson',
            'username' => 'testuser4',
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'created_by' => 1,
            'email' => 'parent@example.com',
            'password' => Hash::make('password123'),
            'Profile' => 1, // Parent
            'email_verified_at' => null,
            'is_active' => 0,
        ]);

        $response = $this->post('/login', [
            'login' => 'parent@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');
        $response->assertSessionHasErrors(['login' => 'Your email address is not verified. Please check your email for verification instructions.']);
    }

    /** @test */
    public function it_allows_login_for_verified_parent()
    {
        $user = User::factory()->create([
            'first_name' => 'Charlie',
            'last_name' => 'Davis',
            'username' => 'testuser5',
            'uuid' => (string) \Illuminate\Support\Str::uuid(),
            'created_by' => 1,
            'email' => 'parent@example.com',
            'password' => Hash::make('password123'),
            'Profile' => 1, // Parent
            'email_verified_at' => Carbon::now(),
            'is_active' => 1,
        ]);

        $response = $this->post('/login', [
            'login' => 'parent@example.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/parent/dashboard'); // Assuming parent dashboard route
    }
}
