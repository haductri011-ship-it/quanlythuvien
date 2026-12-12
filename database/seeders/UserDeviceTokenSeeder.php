<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserDeviceToken;
use Illuminate\Database\Seeder;

class UserDeviceTokenSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::all();
        foreach ($users as $user) {
            UserDeviceToken::factory()->count(2)->create([
                'user_id' => $user->id,
            ]);
        }
    }
}
