<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ModeratorSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::where('slug', Role::MODERATOR)->firstOrFail();
        $email = Str::lower(config('auth.moderator.email'));
        $password = config('auth.moderator.password');

        $user = User::firstOrNew(['email' => $email]);
        if (! $user->exists || ! $user->hasRole(Role::MODERATOR)) {
            $user->name = 'Модератор';
            $user->password = Hash::make($password ?: Str::password(24));
        } elseif ($password && ! Hash::check($password, $user->password)) {
            $user->password = Hash::make($password);
        }

        $user->role()->associate($role);
        $user->save();
    }
}
