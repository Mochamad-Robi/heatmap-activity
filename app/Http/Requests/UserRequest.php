<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessMenu('master-role') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => trim((string) $this->input('username')),
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
            'phone' => User::normalizePhone($this->input('phone')),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        /** @var User|null $editing */
        $editing = $this->route('user');
        $id = $editing?->id;

        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'regex:/^[A-Za-z0-9._-]{3,50}$/', Rule::unique('users', 'username')->ignore($id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id)],
            'phone' => ['nullable', 'regex:/^0\d{7,14}$/', Rule::unique('users', 'phone')->ignore($id)],
            'role' => ['required', new Enum(Role::class)],
            'dealer_id' => ['nullable', 'required_if:role,' . Role::Dealer->value, 'integer', 'exists:dealers,id'],
            'is_active' => ['boolean'],
            // Minimal 10 karakter, huruf besar + kecil + angka (aturan di AppServiceProvider).
            'password' => [$editing ? 'nullable' : 'required', 'string', 'max:100', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.regex' => 'Username 3–50 karakter: huruf, angka, titik, garis bawah, atau strip (tanpa spasi).',
            'username.unique' => 'Username sudah dipakai.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah dipakai pengguna lain.',
            'phone.regex' => 'No. telepon harus 8–15 digit, contoh 081234567890.',
            'phone.unique' => 'No. telepon sudah dipakai pengguna lain.',
            'role.required' => 'Pilih role pengguna.',
            'dealer_id.required_if' => 'Role Dealer wajib memilih nama dealer.',
            'dealer_id.exists' => 'Dealer tidak ditemukan.',
            'password.required' => 'Password wajib diisi untuk pengguna baru.',
            'password.max' => 'Password maksimal 100 karakter.',
        ];
    }
}