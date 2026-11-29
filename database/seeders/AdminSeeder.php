<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Seed the administrator account (§9).
     *
     * `admin@example.com` is this application's administrator — §9 prints that
     * address — so re-running re-asserts that identity, promoting it on a database
     * seeded before the role column existed. The role is assigned explicitly rather
     * than inherited from the column default, and the password is set as a direct
     * property rather than through `updateOrCreate()`: the hash is salted and differs
     * every run, so keying a lookup on it would insert a second row and die on the
     * unique email, and `role` is not mass-assignable.
     */
    public function run(): void
    {
        $admin = User::firstOrNew(['email' => 'admin@example.com']);

        $admin->name = 'Admin';
        $admin->password = Hash::make('Admin@123');
        $admin->role = 'admin';

        $admin->save();
    }
}
