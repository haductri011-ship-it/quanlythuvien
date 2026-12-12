<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserDeviceToken;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UserDeviceToken>
 */
class UserDeviceTokenFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'device_id' => (string) Str::uuid(),
            'device_name' => fake()->randomElement(['iPhone 15 Pro', 'Samsung Galaxy S24', 'MacBook Air Chrome', 'Windows 11 Edge', 'iPad Pro']),
            'device_type' => fake()->randomElement(['mobile', 'desktop', 'tablet']),
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'access_token' => Str::random(64),
            'refresh_token' => Str::random(64),
            'access_token_expires_at' => now()->addDays(30),
            'refresh_token_expires_at' => now()->addDays(90),
            'last_used_at' => now(),
        ];
    }
}
