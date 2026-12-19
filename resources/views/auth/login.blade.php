@php
    $outline = \App\Support\BantenOutline::get();
    $photo = file_exists(public_path('images/login-bg.jpg')) ? asset('images/login-bg.jpg') : null;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Heatmap Activity</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-msk-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @keyframes in-up { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
        @keyframes draw { from { stroke-dashoffset: 1; } to { stroke-dashoffset: 0; } }
        @keyframes ring { 0% { r: 3; opacity: .8; } 100% { r: 18; opacity: 0; } }
        @keyframes scan { from { transform: translateY(-100%); } to { transform: translateY(100vh); } }
        @keyframes shake { 20%, 60% { transform: translateX(-5px); } 40%, 80% { transform: translateX(5px); } }

        .in-up { animation: in-up .6s ease-out both; animation-delay: var(--d, 0ms); }
        .kec { fill: none; stroke: rgb(255 255 255 / .22); stroke-width: .7; stroke-dasharray: 1; stroke-dashoffset: 1;
               animation: draw 2.4s ease-out forwards; animation-delay: var(--d, 0ms); pointer-events: all; }
        .kec:hover { stroke: rgb(248 113 113); fill: rgb(220 38 38 / .18); transition: all .2s; }
        .ping { animation: ring 2.6s ease-out infinite; animation-delay: var(--d, 0ms); }
        .scanline { position: absolute; inset-inline: 0; height: 30%; pointer-events: none;
                    background: linear-gradient(to bottom, transparent, rgb(220 38 38 / .07), transparent); animation: scan 9s linear infinite; }
        .shake { animation: shake .4s ease both; }
        @media (prefers-reduced-motion: reduce) {
            .in-up, .ping, .scanline, .shake { animation: none !important; }
            .kec { animation: none; stroke-dashoffset: 0; }
        }
    </style>
</head>
<body class="min-h-screen bg-white text-slate-800 antialiased">
<div class="grid min-h-screen lg:grid-cols-[1.2fr_1fr]">

    {{-- ========================= KIRI: peta Banten ========================= --}}
    <section class="relative hidden overflow-hidden bg-[#0d0f13] text-white lg:block">
        @if ($photo)
            <img src="{{ $photo }}" alt="" class="absolute inset-0 h-full w-full object-cover opacity-35">
            <div class="absolute inset-0 bg-gradient-to-t from-[#0d0f13] via-[#0d0f13]/70 to-[#0d0f13]/40"></div>
        @endif

        {{-- Grid koordinat --}}
        <div class="absolute inset-0 opacity-[.07]" style="background-image: linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px); background-size: 64px 64px;"></div>
        <div class="scanline"></div>

        {{-- Peta batas kecamatan (dari Data Heatmap) --}}
        @if ($outline)
            <svg viewBox="{{ $outline['viewBox'] }}" preserveAspectRatio="xMidYMid meet"
                 class="absolute inset-x-[6%] top-[14%] h-[66%] w-[88%]" aria-hidden="true">
                <g>
                    @foreach ($outline['paths'] as $i => $d)
                        <path class="kec" pathLength="1" d="{{ $d }}" style="--d: {{ ($i % 40) * 35 }}ms"/>
                    @endforeach
                </g>
                @foreach ($outline['dots'] as $i => [$x, $y])
                    <circle class="ping" cx="{{ $x }}" cy="{{ $y }}" r="3" fill="none" stroke="#ef4444" stroke-width="1.5" style="--d: {{ 1500 + $i * 380 }}ms"/>
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="3" fill="#ef4444" class="in-up" style="--d: {{ 1500 + $i * 380 }}ms"/>
                @endforeach
            </svg>
        @endif

        {{-- Penanda sudut ala peta cetak --}}
        <div class="pointer-events-none absolute inset-6 border border-white/10"></div>
        <span class="absolute left-8 top-[13%] font-mono text-[10px] tracking-widest text-white/35">05°48′ S</span>
        <span class="absolute bottom-[20%] left-8 font-mono text-[10px] tracking-widest text-white/35">07°01′ S</span>
        <span class="absolute right-8 top-8 font-mono text-[10px] tracking-widest text-white/35">105°06′ E — 106°47′ E</span>

        {{-- Logo --}}
        <div class="in-up absolute left-10 top-10 flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-lg bg-white p-1">
                <img src="{{ asset('images/logo-msk-icon.png') }}" alt="MSK" class="h-full w-full object-contain">
            </span>
            <div class="leading-tight">
                <p class="text-sm font-bold">PT. Mitra Sendang Kemakmuran</p>
                <p class="text-xs text-white/50">Main Dealer Sepeda Motor Honda Banten</p>
            </div>
        </div>

        {{-- Judul --}}
        <div class="absolute bottom-10 left-10 right-10">
            <p class="in-up font-mono text-[11px] uppercase tracking-[.3em] text-red-400" style="--d: 150ms">Provinsi Banten · {{ $outline['count'] ?? 106 }} kecamatan · 5 kab/kota</p>
            <h1 class="in-up mt-3 text-4xl font-bold tracking-tight xl:text-5xl" style="--d: 250ms">Heatmap Activity</h1>
            <p class="in-up mt-2 max-w-md text-sm leading-relaxed text-white/60" style="--d: 350ms">
                Pemetaan titik event BTL Honda &amp; Yamaha per kecamatan, kategori wilayah, dan potensi pasar.
            </p>
        </div>
    </section>

    {{-- ========================= KANAN: form ========================= --}}
    <section class="flex items-center justify-center px-6 py-12 sm:px-10">
        <div class="w-full max-w-sm">
            <img src="{{ asset('images/logo-msk.png') }}" alt="PT. Mitra Sendang Kemakmuran" class="in-up h-12 w-auto">

            <div class="in-up mt-10" style="--d: 100ms">
                <h2 class="text-2xl font-bold tracking-tight text-slate-900">Masuk</h2>
                <p class="mt-1 text-sm text-slate-500">Gunakan akun yang diberikan Super Admin.</p>
            </div>

            @if ($errors->any())
                <div class="shake mt-6 border-l-4 border-red-600 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-5"
                  x-data="{ show: false, busy: false, caps: false }" @submit="busy = true">
                @csrf

                <div class="in-up" style="--d: 180ms">
                    <label for="login" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Username / Email / No. Telepon</label>
                    <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username"
                           class="mt-2 w-full border-0 border-b-2 border-slate-200 bg-transparent px-0 py-2 text-base transition focus:border-red-600 focus:outline-none focus:ring-0 @error('login') border-red-400 @enderror">
                </div>

                <div class="in-up" style="--d: 240ms">
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Password</label>
                    <div class="relative">
                        <input id="password" name="password" :type="show ? 'text' : 'password'" required autocomplete="current-password"
                               @keyup="caps = $event.getModifierState && $event.getModifierState('CapsLock')"
                               class="mt-2 w-full border-0 border-b-2 border-slate-200 bg-transparent px-0 py-2 pe-16 text-base transition focus:border-red-600 focus:outline-none focus:ring-0">
                        <button type="button" @click="show = !show" class="absolute bottom-2 right-0 text-xs font-semibold text-slate-400 hover:text-red-600"
                                x-text="show ? 'SEMBUNYI' : 'LIHAT'">LIHAT</button>
                    </div>
                    <p x-show="caps" x-cloak class="mt-1 text-xs text-amber-600">Caps Lock aktif</p>
                </div>

                <div class="in-up" style="--d: 300ms">
                    <label for="captcha" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Kode Captcha</label>
                    <div class="mt-2 flex items-center gap-3">
                        <img id="captcha-img" src="{{ route('captcha') }}?t={{ now()->timestamp }}" alt="Kode captcha"
                             width="200" height="52" class="h-[52px] w-[200px] border border-slate-200 transition-opacity duration-300">
                        <button type="button" id="captcha-refresh" class="text-xs font-semibold text-slate-400 hover:text-red-600">GANTI</button>
                    </div>
                    <input id="captcha" name="captcha" type="text" required autocomplete="off" maxlength="10" placeholder="5 karakter pada gambar"
                           class="mt-2 w-full border-0 border-b-2 border-slate-200 bg-transparent px-0 py-2 font-mono text-base uppercase tracking-[.4em] transition placeholder:font-sans placeholder:normal-case placeholder:tracking-normal placeholder:text-slate-300 focus:border-red-600 focus:outline-none focus:ring-0 @error('captcha') border-red-400 @enderror">
                </div>

                <label class="in-up flex items-center gap-2 text-sm text-slate-600" style="--d: 340ms">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember')) class="h-4 w-4 rounded-sm border-slate-300 text-red-600 focus:ring-red-200">
                    Ingat saya
                </label>

                <button type="submit" :disabled="busy" style="--d: 380ms"
                        class="in-up group flex w-full items-center justify-between bg-red-600 px-5 py-3.5 text-sm font-semibold text-white transition hover:bg-red-700 disabled:cursor-wait disabled:opacity-80">
                    <span x-text="busy ? 'Memproses…' : 'Masuk'">Masuk</span>
                    <span class="transition-transform duration-200 group-hover:translate-x-1">→</span>
                </button>
            </form>

            <p class="in-up mt-10 text-xs text-slate-400" style="--d: 450ms">
                Lupa password? Hubungi Super Admin.<br>© {{ now()->year }} PT. Mitra Sendang Kemakmuran
            </p>
        </div>
    </section>
</div>

<script>
    document.getElementById('captcha-refresh').addEventListener('click', function () {
        const img = document.getElementById('captcha-img');
        img.style.opacity = '.2';
        img.onload = () => { img.style.opacity = '1'; };
        img.src = @json(route('captcha')) + '?t=' + Date.now();
        const input = document.getElementById('captcha');
        input.value = '';
        input.focus();
    });
    @if ($errors->has('captcha'))
        document.getElementById('captcha').focus();
    @endif
</script>
</body>
</html>