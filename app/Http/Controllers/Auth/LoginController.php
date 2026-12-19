<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\Captcha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;      // per kombinasi login + IP
    private const DECAY_SECONDS = 60;

    public function show(): View
    {
        return view('auth.login');
    }

    public function captcha(): Response
    {
        return response(Captcha::png(Captcha::generate()), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
            'captcha' => ['required', 'string', 'max:10'],
        ], [
            'login.required' => 'Username, email, atau no. telepon wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'captcha.required' => 'Kode captcha wajib diisi.',
        ]);

        $key = 'login:' . Str::lower(trim($data['login'])) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages([
                'login' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        if (! Captcha::check($data['captcha'])) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            throw ValidationException::withMessages([
                'captcha' => 'Kode captcha salah atau kedaluwarsa. Ketik kode pada gambar yang baru.',
            ]);
        }

        $user = User::findForLogin($data['login']);

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            ActivityLogger::log(
                'login_gagal',
                'Login gagal: username/email/telepon atau password salah.',
                user: $user,
                userLabel: Str::limit($data['login'], 100, ''),
            );
            throw ValidationException::withMessages([
                'login' => 'Username/email/no. telepon atau password salah.',
            ]);
        }

        if (! $user->is_active) {
            ActivityLogger::log('login_gagal', 'Login ditolak: akun nonaktif.', user: $user);
            throw ValidationException::withMessages([
                'login' => 'Akun Anda nonaktif. Hubungi Super Admin.',
            ]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        ActivityLogger::log('login', 'Login berhasil.', user: $user);

        return redirect()->intended(route('dashboard'))->with('welcome', true);
    }

    public function logout(Request $request): RedirectResponse
    {
        ActivityLogger::log('logout', 'Logout.');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}