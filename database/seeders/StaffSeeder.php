<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StaffSeeder extends Seeder
{
    /**
     * Seed the staff account that owns the seeded catalogue.
     *
     * §2 describes several staff members, and owner isolation needs a course owned by a
     * normal user while admin access needs courses the administrator did not create.
     * `staff@example.com` / `Staff@123` mirrors `Admin@123`; the shared shape is a
     * recorded decision, not an oversight.
     */
    public function run(): void
    {
        $staff = User::firstOrNew(['email' => 'staff@example.com']);

        $staff->name = 'Staff Member';
        $staff->password = Hash::make('Staff@123');
        $staff->role = 'user';

        $staff->save();
    }
}
