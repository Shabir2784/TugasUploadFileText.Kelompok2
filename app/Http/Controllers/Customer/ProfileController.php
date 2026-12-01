<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        return view('customer.profil', compact('user'));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'nomor_telepon' => ['nullable', 'string', 'max:20'],
            'foto_profil' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
            ],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan.',
            'nomor_telepon.max' => 'Nomor telepon maksimal 20 karakter.',
            'foto_profil.image' => 'File harus berupa gambar.',
            'foto_profil.mimes' => 'Foto harus berformat JPG, JPEG, atau PNG.',
            'foto_profil.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        if ($request->hasFile('foto_profil')) {
            $fotoLama = $user->foto_profil;

            $fotoBaru = $request->file('foto_profil')
                ->store('foto-profil', 'public');

            $validated['foto_profil'] = $fotoBaru;

            if ($fotoLama) {
                Storage::disk('public')->delete($fotoLama);
            }
        }

        $user->update([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'nomor_telepon' => $validated['nomor_telepon'] ?? null,
            'foto_profil' => $validated['foto_profil'] ?? $user->foto_profil,
        ]);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'password_lama' => [
                'required',
                'current_password',
            ],
            'password_baru' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ], [
            'password_lama.current_password' => 'Password lama tidak sesuai.',
            'password_baru.required' => 'Password baru wajib diisi.',
            'password_baru.min' => 'Password minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $request->user()->update([
            'kata_sandi' => $validated['password_baru'],
        ]);

        return back()->with('success_password', 'Password berhasil diperbarui.');
    }
    public function editPassword()
    {
        return view('customer.update-password');
    }
}
