<?php

namespace Database\Seeders;

use App\Models\Dosen;
use App\Models\User;
use App\Models\Role;
use App\Models\Mahasiswa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ==================== ADMIN ====================
        $admin = User::updateOrCreate(
            ['email' => 'admin@unisba.ac.id'],
            [
                'name' => 'Admin Sistem',
                'username' => 'admin',
                'password' => Hash::make('password123'),
                'is_default_password' => false,
                'is_active' => true,
            ]
        );
        Role::updateOrCreate(
            ['user_id' => $admin->id],
            ['role' => 'admin']
        );

        // ==================== REVIEWER ====================
        $reviewers = [
            [
                'email' => 'reviewer@unisba.ac.id',
                'name' => 'Reviewer 1',
                'username' => 'reviewer',
                'password' => 'password123',
            ],
            [
                'email' => 'anggi.nur@unisba.ac.id',
                'name' => 'Anggi Nur Rahmat, S.Kom',
                'username' => 'A210473',
                'password' => 'A210473',
            ],
            [
                'email' => 'noer.fitriani@unisba.ac.id',
                'name' => 'Noer Fitriani Prakosa, S.Psi',
                'username' => 'A180405',
                'password' => 'A180405',
            ],
            [
                'email' => 'muchammad.faisal@unisba.ac.id',
                'name' => 'Muchamamad Faisal Abdillah, S.Kom',
                'username' => 'A210472',
                'password' => 'A210472',
            ],
            [
                'email' => 'yopi.okta@unisba.ac.id',
                'name' => 'Yopi Okta Setya, S.Kom',
                'username' => 'A120262',
                'password' => 'A120262',
            ],
        ];

        foreach ($reviewers as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'password' => Hash::make($data['password']),
                    'is_default_password' => false,
                    'is_active' => true,
                ]
            );

            Role::updateOrCreate(
                ['user_id' => $user->id],
                ['role' => 'reviewer']
            );
        }
    }
}
