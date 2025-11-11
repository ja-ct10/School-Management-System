<?php

namespace Tests\Feature;

use App\Models\Parents;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ParentCreationTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_creates_a_parent_successfully()
    {
        Mail::fake();

        $admin = User::factory()->create([
            'Super_Admin' => 1,
            'email_verified_at' => now(),
            'Profile' => 0, // Admin profile
        ]);

        // Create parent info for admin to have complete profile
        \Database\Factories\ParentInfoFactory::new()->create([
            'user_id' => $admin->id,
            'first_name' => 'Admin',
            'last_name' => 'User',
            'city' => 'Manila',
            'province' => 'Metro Manila',
        ]);

        $data = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'username' => 'johndoe',
            'email' => 'john@example.com',
            'gender' => 'Male',
            'civil_status' => 'Single',
            'city' => 'Manila',
            'province' => 'Metro Manila',
        ];

        $response = $this->actingAs($admin)->post('/client-admin/PARENT-save-data', $data);

        $response->assertStatus(200)
                 ->assertJson(['remarks' => 'success']);

        $this->assertDatabaseHas('users', [
            'username' => 'johndoe',
            'email' => 'john@example.com',
            'Profile' => 1,
            'email_verified_at' => null, // Should be unverified
        ]);

        $this->assertDatabaseHas('parent_infos', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'city' => 'Manila',
            'province' => 'Metro Manila',
        ]);

        Mail::assertQueued(\App\Mail\ParentWelcomeVerification::class);
    }

    /** @test */
    public function it_validates_required_fields()
    {
        $admin = User::factory()->create([
            'Super_Admin' => 1,
            'email_verified_at' => now(),
            'Profile' => 0,
        ]);

        // Create parent info for admin to have complete profile
        \Database\Factories\ParentInfoFactory::new()->create([
            'user_id' => $admin->id,
            'first_name' => 'Admin',
            'last_name' => 'User',
            'city' => 'Manila',
            'province' => 'Metro Manila',
        ]);

        $data = [
            'first_name' => 'John',
            // Missing last_name, city, province
        ];

        $response = $this->actingAs($admin)->post('/client-admin/PARENT-save-data', $data);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['last_name', 'city', 'province']);
    }

    /** @test */
    public function it_prevents_duplicate_username()
    {
        User::factory()->create(['username' => 'johndoe']);

        $admin = User::factory()->create([
            'Super_Admin' => 1,
            'email_verified_at' => now(),
            'Profile' => 0,
        ]);

        // Create parent info for admin to have complete profile
        \Database\Factories\ParentInfoFactory::new()->create([
            'user_id' => $admin->id,
            'first_name' => 'Admin',
            'last_name' => 'User',
            'city' => 'Manila',
            'province' => 'Metro Manila',
        ]);

        $data = [
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'username' => 'johndoe', // Duplicate
            'email' => 'jane@example.com',
            'city' => 'Manila',
            'province' => 'Metro Manila',
        ];

        $response = $this->actingAs($admin)->post('/client-admin/PARENT-save-data', $data);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['username']);
    }

    /** @test */
    public function it_requires_admin_authorization()
    {
        $user = User::factory()->create([
            'Super_Admin' => 0,
            'email_verified_at' => now(),
            'Profile' => 1, // Parent profile
        ]);

        // Create parent info for the user to have complete profile
        \Database\Factories\ParentInfoFactory::new()->create([
            'user_id' => $user->id,
            'first_name' => 'Test',
            'last_name' => 'User',
            'city' => 'Manila',
            'province' => 'Metro Manila',
        ]);

        $data = [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'username' => 'johndoe',
            'email' => 'john@example.com',
            'city' => 'Manila',
            'province' => 'Metro Manila',
        ];

        $response = $this->actingAs($user)->post('/client-admin/PARENT-save-data', $data);

        $response->assertStatus(403); // Unauthorized
    }
}
