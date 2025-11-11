<?php

namespace Database\Factories;

use App\Models\Parents;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ParentInfoFactory extends Factory
{
    protected $model = Parents::class;

    public function definition()
    {
        return [
            'user_id' => User::factory(),
            'first_name' => $this->faker->firstName,
            'last_name' => $this->faker->lastName,
            'middle_name' => $this->faker->firstName,
            'suffix' => $this->faker->randomElement(['', 'Jr.', 'Sr.', 'III']),
            'gender' => $this->faker->randomElement(['Male', 'Female', 'Other']),
            'civil_status' => $this->faker->randomElement(['Single', 'Married', 'Widowed', 'Divorced']),
            'house_no' => $this->faker->buildingNumber,
            'street_name' => $this->faker->streetName,
            'barangay' => $this->faker->word,
            'city' => $this->faker->city,
            'province' => $this->faker->state,
            'telephone' => $this->faker->phoneNumber,
            'cellphone' => $this->faker->phoneNumber,
            'email' => $this->faker->unique()->safeEmail,
            'occupation' => $this->faker->jobTitle,
            'uuid' => $this->faker->uuid,
            'is_active' => 1,
            'created_by' => 1,
        ];
    }
}
