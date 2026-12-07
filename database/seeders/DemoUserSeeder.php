<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public const PASSWORD = 'Password@123';

    public const USERS = [
        ['name' => 'System Super Admin', 'email' => 'superadmin@leaflet.test', 'role' => User::SUPER_ADMIN, 'job_title' => 'ICT Director'],
        ['name' => 'Amina Bello', 'email' => 'admin@leaflet.test', 'role' => User::ADMINISTRATOR, 'job_title' => 'Deputy Registrar'],
        ['name' => 'Chinedu Okafor', 'email' => 'staff@leaflet.test', 'role' => User::STAFF, 'job_title' => 'Verification Officer'],
        ['name' => 'Fatima Yusuf', 'email' => 'staff2@leaflet.test', 'role' => User::STAFF, 'job_title' => 'Admissions Officer'],
    ];

    public function run(): void
    {
        foreach (self::USERS as $data) {
            $user = User::query()->firstOrNew(['email' => $data['email']]);
            if (! $user->exists) {
                $user->fill(['name' => $data['name'], 'job_title' => $data['job_title'], 'password' => self::PASSWORD]);
                $user->is_active = true;
                $user->email_verified_at = now();
                $user->save();
            }
            $user->syncRoles([$data['role']]);
        }
    }
}
