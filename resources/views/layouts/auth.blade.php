<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') — Nutrisia SPK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans">
    <div class="min-h-full lg:grid lg:grid-cols-2">

        {{-- Panel kiri: latar biru awal, tipografi baru (Inter, teks gelap) --}}
        <div class="relative hidden lg:flex flex-col justify-between overflow-hidden px-16 py-14 text-white"
             style="background:linear-gradient(160deg,#5c7fb8 0%,#3d5379 100%);">
            <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full" style="background:rgba(255,255,255,0.12);"></div>
            <div class="pointer-events-none absolute -left-20 bottom-8 h-56 w-56 rounded-full" style="background:rgba(255,255,255,0.06);"></div>

            {{-- brand --}}
            <div class="relative flex items-center gap-3">
                <div class="flex h-10 w-10 items-center justify-center rounded-xl" style="background:linear-gradient(145deg,#d9b784,#c19a5a);">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="#111827" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6"/></svg>
                </div>
                <span class="text-lg font-bold uppercase tracking-[0.18em] text-white">Nutrisia<span class="text-accent-300"> SPK</span></span>
            </div>

            {{-- headline --}}
            <div class="relative max-w-md">
                <h1 class="text-[2.6rem] font-semibold leading-[1.2] tracking-tight text-white">
                    Rekomendasi menu diet yang tepat untuk setiap pasien.
                </h1>
                <p class="mt-5 text-[15px] leading-relaxed text-white/75">
                    Sistem Pendukung Keputusan berbasis metode MOORA bagi penderita Diabetes Melitus Tipe 2 dengan penyakit penyerta.
                </p>
            </div>

            {{-- tags --}}
            <div class="relative flex flex-wrap gap-2">
                @foreach(['PERKENI','Metode MOORA','Gizi Klinis'] as $tag)
                    <span class="rounded-full border border-white/30 px-3 py-1 text-[12px] font-medium tracking-wide text-white/80">{{ $tag }}</span>
                @endforeach
            </div>
        </div>

        {{-- Panel kanan: form (gaya lama) --}}
        <div class="flex min-h-screen items-center justify-center bg-[#ffffff] p-6 lg:p-16">
            <div class="w-full max-w-sm">
                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
