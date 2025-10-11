<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Str;

class ShareSlugSeeder extends Seeder
{
    public function run()
    {
        User::whereNull('share_slug')->orWhere('share_slug', '')->chunk(100, function($users){
            foreach($users as $user){
                $base = Str::slug($user->name ?: 'user');
                do {
                    $slug = $base . '-' . substr(Str::random(8),0,8);
                } while(User::where('share_slug', $slug)->exists());

                $user->share_slug = $slug;
                $user->save();
                $this->command->info('Updated user '.$user->id.' -> '.$slug);
            }
        });
    }
}
