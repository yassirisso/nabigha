<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class NabighaAiUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrNew([
            'email' => 'ai@nabigha.invalid',
        ]);

        if ($user->exists) {
            if ($user->role !== 'ai') {
                throw new RuntimeException(
                    'The AI email is already assigned to another role.'
                );
            }

            return;
        }

        $user->name = 'Nabigha AI';
        $user->role = 'ai';
        $user->password = Str::random(64);

        $user->save();
    }
}
