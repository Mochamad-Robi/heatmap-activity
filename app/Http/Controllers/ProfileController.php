<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Menu Profile (BRD 8.3): semua role bisa melihat.
 * Mengubah data & password hanya untuk Super Admin.
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('profile.show', [
            'user' => $request->user()->load('dealer.kabupaten'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403, 'Perubahan profil hanya dapat dilakukan oleh Super Admin.');

        $request->merge([
            'username' => trim((string) $request->input('username')),
            'email' => $request->filled('email') ? strtolower(trim((string) $request->input('email'))) : null,
            'phone' => User::normalizePhone($request->input('phone')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]{3,50}$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^0\d{7,14}$/', Rule::unique('users', 'phone')->ignore($user->id)],
        ], [
            'username.regex' => 'Username 3–50 karakter: huruf, angka, titik, garis bawah, atau strip (tanpa spasi).',
            'username.unique' => 'Username sudah dipakai.',
            'email.unique' => 'Email sudah dipakai pengguna lain.',
            'phone.regex' => 'No. telepon harus 8–15 digit, contoh 081234567890.',
            'phone.unique' => 'No. telepon sudah dipakai pengguna lain.',
        ]);

        $user->forceFill($data);
        $changed = array_keys($user->getDirty());
        $user->save();

        if ($changed) {
            ActivityLogger::log('update', 'Mengubah profil sendiri.', $user, ['kolom' => $changed]);
        }

        return back()->with('status', 'Profil berhasil disimpan.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isSuperAdmin(), 403, 'Ubah password hanya dapat dilakukan oleh Super Admin.');

        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'max:100', 'confirmed', 'different:current_password', Password::defaults()],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini salah.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak sama.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $user->password = $request->input('password'); // di-hash otomatis
        $user->save();

        ActivityLogger::log('update', 'Mengganti password sendiri.', $user);

        return back()->with('status', 'Password berhasil diganti.');
    }
}