<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Halaman profil — menampilkan data sesuai role user.
     */
    public function show()
    {
        $user     = Auth::user();
        $userRole = $user->role->role ?? null;

        $mahasiswa = null;
        $dosen     = null;

        if ($userRole === 'mahasiswa') {
            $mahasiswa = $user->mahasiswa;
        } elseif ($userRole === 'dosen') {
            $dosen = $user->dosen;
        }

        return view('profile.show', compact('user', 'userRole', 'mahasiswa', 'dosen'));
    }

    /**
     * Update profil — nama & email bisa diubah semua user.
     * Mahasiswa juga bisa ubah no_hp, tempat_lahir, tanggal_lahir.
     * Field SIAKAD (npm, dosen_wali, ipk) & NIK tetap read-only.
     */
    public function update(Request $request)
    {
        $user     = Auth::user();
        $userRole = $user->role->role ?? null;

        $rules = [
            'name'  => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ];

        if ($userRole === 'mahasiswa' && $user->mahasiswa) {
            $rules['no_hp']         = 'nullable|string|max:20';
            $rules['tempat_lahir']  = 'nullable|string|max:255';
            $rules['tanggal_lahir'] = 'nullable|date';
        }

        $request->validate($rules, [
            'name.required'  => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique'   => 'Email sudah digunakan pengguna lain.',
        ]);

        $user->update([
            'name'  => $request->name,
            'email' => $request->email,
        ]);

        if ($userRole === 'mahasiswa' && $user->mahasiswa) {
            $user->mahasiswa->update([
                'no_hp'         => $request->no_hp,
                'tempat_lahir'  => $request->tempat_lahir,
                'tanggal_lahir' => $request->tanggal_lahir,
            ]);
        }

        return redirect()->route('profile.show')
            ->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Ubah password langsung dari halaman profil (opsional).
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:6|confirmed',
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.required'         => 'Password baru wajib diisi.',
            'password.min'              => 'Password minimal 6 karakter.',
            'password.confirmed'        => 'Konfirmasi password tidak cocok.',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password lama salah.'])->withInput();
        }

        $user->update([
            'password'            => Hash::make($request->password),
            'is_default_password' => false,
        ]);

        return redirect()->route('profile.show')
            ->with('success_password', 'Password berhasil diubah.');
    }
}
