<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use App\Models\Dosen;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DosenSeeder extends Seeder
{
    public function run(): void
    {
        $dosens = [
            ['nik' => 'D070465', 'name' => 'Dr. Ali Mubarak, M.Psi. Psikolog', 'email' => 'ali.mubarak@unisba.ac.id'],
            ['nik' => 'D150656', 'name' => 'Andhita Nurul Khasanah, S.Psi., M.Psi. Psikolog', 'email' => 'andhita.nurul@unisba.ac.id'],
            ['nik' => 'D120557', 'name' => 'Anna Rozana, S.Psi., M.Psi. Psikolog', 'email' => 'anna.rozana@unisba.ac.id'],
            ['nik' => 'D150640', 'name' => 'Ayu Tuty Utami, S.Psi., M.Psi. Psikolog', 'email' => 'ayu.tuty@unisba.ac.id'],
            ['nik' => 'D130595', 'name' => 'Dinda Dwarawati, S.Psi., M.Psi. Psikolog', 'email' => 'dinda.dwarawati@unisba.ac.id'],
            ['nik' => 'D060427', 'name' => 'Dr. Dewi Rosiana, M.Psi. Psikolog', 'email' => 'dewi.rosiana@unisba.ac.id'],
            ['nik' => 'D940198', 'name' => 'Dr. Dewi Sartika, M.Si. Psikolog', 'email' => 'dewi.sartika@unisba.ac.id'],
            ['nik' => 'D970265', 'name' => 'Dr. Endah Nawangsih, Dra., M.Psi. Psikolog', 'email' => 'endah.nawangsih@unisba.ac.id'],
            ['nik' => 'D970266', 'name' => 'Dr. Eneng Nurlaili Wangi, M.Psi. Psikolog', 'email' => 'eneng.nurlaili@unisba.ac.id'],
            ['nik' => 'D940199', 'name' => 'Dr. Ihsana Sabriani Borualogo, M.Si. Psikolog', 'email' => 'ihsana.borualogo@unisba.ac.id'],
            ['nik' => 'D040388', 'name' => 'Dr. Lilim Halimah, BHSc., MHSPY.', 'email' => 'lilim.halimah@unisba.ac.id'],
            ['nik' => 'D930176', 'name' => 'Dr. Muhammad Ilmi Hatta, M.Psi. Psikolog', 'email' => 'ilmi.hatta@unisba.ac.id'],
            ['nik' => 'D070464', 'name' => 'Dr. Oki Mardiawan, M.Psi., Psikolog', 'email' => 'oki.mardiawan@unisba.ac.id'],
            ['nik' => 'D900112', 'name' => 'Dr. Siti Qodariah, M.Psi. Psikolog', 'email' => 'siti.qodariah@unisba.ac.id'],
            ['nik' => 'D990302', 'name' => 'Dr. Suci Nugraha, M.Psi. Psikolog', 'email' => 'suci.nugraha@unisba.ac.id'],
            ['nik' => 'D070463', 'name' => 'Dr. Yunita Sari, M.Psi., Psikolog', 'email' => 'yunita.sari@unisba.ac.id'],
            ['nik' => 'D080472', 'name' => 'Dr. Fanni Putri Diantina, M.Psi. Psikolog', 'email' => 'fanni.diantina@unisba.ac.id'],
            ['nik' => 'D080470', 'name' => 'Farida Coralia, S.Psi., M.Psi. Psikolog', 'email' => 'farida.coralia@unisba.ac.id'],
            ['nik' => 'D080471', 'name' => 'Dr. Indri Utami Sumaryanti, M.Psi. Psikolog', 'email' => 'indri.sumaryanti@unisba.ac.id'],
            ['nik' => 'D990303', 'name' => 'Milda Yanuvianti, S.Psi., M.A.', 'email' => 'milda.yanuvianti@unisba.ac.id'],
            ['nik' => 'D233979', 'name' => 'Prof. Dr. Saifuddin Azwar, M.A', 'email' => 'saifuddin.azwar@unisba.ac.id'],
            ['nik' => 'D150673', 'name' => 'Rizka Hadian Permana, S.Psi., M.Psi. Psikolog', 'email' => 'rizka.permana@unisba.ac.id'],
            ['nik' => 'D130594', 'name' => 'Stephani Raihana Hamdan, S.Psi., M.Psi. Psikolog', 'email' => 'stephani.hamdan@unisba.ac.id'],
            ['nik' => 'D000329', 'name' => 'Suhana, S.Psi., M.Psi. Psikolog', 'email' => 'suhana@unisba.ac.id'],
            ['nik' => 'D970264', 'name' => 'Susandari, S.Psi., M.Psi. Psikolog', 'email' => 'susandari@unisba.ac.id'],
            ['nik' => 'D000330', 'name' => 'Temi Damayanti Djamhoer, S.Psi., M.A.', 'email' => 'temi.damayanti@unisba.ac.id'],
            ['nik' => 'D230011', 'name' => 'Tia Inayatillah, S.Psi., M.Psi. Psikolog', 'email' => 'tia.inayatillah@unisba.ac.id'],
            ['nik' => 'D190788', 'name' => 'Vici Sofianna Putera, S.Psi., M.Psi.T.', 'email' => 'vici.putera@unisba.ac.id'],
        ];

        foreach ($dosens as $data) {
            // Buat user untuk dosen
            $password = $dosens['nik'];
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'username' => $data['nik'],
                    'password' => Hash::make($password),
                    'is_default_password' => true
                ]
            );

            // Assign role dosen
            Role::updateOrCreate(
                ['user_id' => $user->id],
                ['role' => 'dosen']
            );

            // Buat data dosen
            Dosen::updateOrCreate(
                ['nik' => $data['nik']],
                [
                    'user_id' => $user->id,
                    'name' => $data['name'],
                    'is_active' => true
                ]
            );
        }
    }
}
