<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Heatmap Activity</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-gradient-to-br from-slate-50 via-white to-red-50 text-slate-800 antialiased">
    <div
        class="mx-auto flex min-h-screen max-w-6xl flex-col justify-center gap-10 px-4 py-10 lg:flex-row lg:items-center">

        {{-- Kiri: judul & ilustrasi --}}
        <section class="lg:flex-1">
            <div class="flex items-center gap-3">
                <div class="grid h-9 w-9 place-items-center rounded-lg bg-red-600 text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold leading-tight">Heatmap Activity · Titik BTL</p>
                    <p class="text-xs text-slate-500">Provinsi Banten</p>
                </div>
            </div>

            <h1 class="mt-6 text-3xl font-extrabold leading-tight sm:text-4xl">
                Peta Persebaran <span class="text-red-600">Titik BTL</span><br>&amp; Aktivitas Wilayah Banten
            </h1>
            <p class="mt-3 max-w-lg text-sm text-slate-500">
                Masuk dengan akun Anda untuk mengakses peta heatmap activity, sebaran titik event,
                analisis kecamatan, dan manajemen wilayah dealer.
            </p>

            <div class="mt-6 hidden rounded-2xl border border-slate-200 bg-white/70 p-4 shadow-sm sm:block">
                <svg viewBox="0 0 480 220" class="w-full" aria-hidden="true">
                    <polygon points="60,70 170,40 210,110 120,150" fill="#bbf7d0" stroke="#4ade80" stroke-width="1.5"
                        opacity=".8" />
                    <polygon points="170,40 300,50 320,120 210,110" fill="#fde68a" stroke="#f59e0b" stroke-width="1.5"
                        opacity=".8" />
                    <polygon points="120,150 210,110 320,120 290,190 160,200" fill="#bfdbfe" stroke="#60a5fa"
                        stroke-width="1.5" opacity=".8" />
                    <polygon points="300,50 420,80 400,160 320,120" fill="#fecaca" stroke="#f87171" stroke-width="1.5"
                        opacity=".8" />
                    <circle cx="240" cy="110" r="38" fill="#fb923c" opacity=".18" />
                    <circle cx="100" cy="95" r="7" fill="#dc2626" />
                    <circle cx="240" cy="110" r="9" fill="#dc2626" />
                    <circle cx="360" cy="110" r="7" fill="#dc2626" />
                    <circle cx="200" cy="165" r="6" fill="#dc2626" />
                    <circle cx="150" cy="80" r="4" fill="#2563eb" />
                    <circle cx="280" cy="85" r="4" fill="#2563eb" />
                    <circle cx="330" cy="150" r="4" fill="#2563eb" />
                </svg>
                <div class="mt-2 flex flex-wrap gap-4 text-xs text-slate-500">
                    <span class="inline-flex items-center gap-1.5"><span
                            class="h-2.5 w-2.5 rounded-full bg-red-600"></span>Titik Honda</span>
                    <span class="inline-flex items-center gap-1.5"><span
                            class="h-2.5 w-2.5 rounded-full bg-blue-600"></span>Titik Kompetitor</span>
                    <span class="inline-flex items-center gap-1.5"><span
                            class="h-2.5 w-2.5 rounded-full bg-orange-400"></span>Area Heatmap</span>
                </div>
            </div>
        </section>

        {{-- Kanan: form login --}}
        <section class="w-full lg:max-w-md">
            <div class="rounded-2xl border-t-4 border-red-600 bg-white p-6 shadow-lg sm:p-8">
                <p class="text-xs font-semibold uppercase tracking-wider text-red-600">Titik BTL · Banten</p>
                <h2 class="mt-1 text-2xl font-bold">Masuk Akun</h2>
                <p class="text-sm text-slate-500">Silakan masukkan username dan password Anda.</p>

                @if ($errors->any())
                    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700"
                        role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" class="mt-5 space-y-4"
                    x-data="{ show: false, busy: false }" @submit="busy = true">
                    @csrf

                    <div>
                        <label for="login" class="block text-sm font-medium">Username / Email / No. Telepon</label>
                        <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus
                            autocomplete="username" placeholder="Masukkan username"
                            class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-red-500 focus:ring-2 focus:ring-red-200 focus:outline-none">
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium">Password</label>
                        <div class="relative mt-1">
                            <input id="password" name="password" :type="show ? 'text' : 'password'" required
                                autocomplete="current-password" placeholder="Masukkan password"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2 pe-10 text-sm focus:border-red-500 focus:ring-2 focus:ring-red-200 focus:outline-none">
                            <button type="button" @click="show = !show"
                                class="absolute inset-y-0 end-0 px-3 text-slate-400 hover:text-slate-600"
                                :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="captcha" class="block text-sm font-medium">Kode Captcha</label>
                        <div class="mt-1 flex items-center gap-2">
                            <img id="captcha-img" src="{{ route('captcha') }}?t={{ now()->timestamp }}"
                                alt="Kode captcha" width="200" height="52"
                                class="h-[52px] w-[200px] rounded-lg border border-slate-200">
                            <button type="button" id="captcha-refresh"
                                class="rounded-lg border border-slate-200 p-2 text-slate-500 hover:bg-slate-50"
                                aria-label="Ganti gambar captcha" title="Ganti gambar">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M4 4v6h6M20 20v-6h-6M5.5 15a7 7 0 0 0 12.2 2.5M18.5 9A7 7 0 0 0 6.3 6.5" />
                                </svg>
                            </button>
                        </div>
                        <input id="captcha" name="captcha" type="text" required autocomplete="off" maxlength="10"
                            placeholder="Ketik 5 karakter pada gambar"
                            class="mt-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm uppercase tracking-widest focus:border-red-500 focus:ring-2 focus:ring-red-200 focus:outline-none">
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                            class="rounded border-slate-300 text-red-600">
                        Ingat saya
                    </label>

                    <button type="submit" :disabled="busy"
                        class="flex w-full items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60">
                        <span x-text="busy ? 'Memproses…' : 'Masuk'">Masuk</span>
                    </button>
                </form>
            </div>
            <p class="mt-4 text-center text-xs text-slate-400">Lupa password? Hubungi Super Admin.</p>
        </section>
    </div>

    <script>
        document.getElementById('captcha-refresh').addEventListener('click', function () {
            document.getElementById('captcha-img').src = @json(route('captcha')) + '?t=' + Date.now();
            document.getElementById('captcha').value = '';
            document.getElementById('captcha').focus();
        });
    </script>
</body>

</html>