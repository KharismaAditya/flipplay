<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Demo User',
            'email' => 'user@flipplay.test',
            'role' => 'user',
        ]);

        $creator = User::factory()->create([
            'name' => 'Demo Creator',
            'email' => 'creator@flipplay.test',
            'role' => 'creator',
        ]);

        $users = User::factory(5)->create();
        $media = Media::factory(15)->create(['user_id' => $creator->id]);

        // Setiap user mengoleksi 1-4 media secara acak
        $users->each(function ($user) use ($media) {
            $user->media()->attach(
                $media->random(rand(1, 4))->pluck('id')
            );
        });
    }
}
