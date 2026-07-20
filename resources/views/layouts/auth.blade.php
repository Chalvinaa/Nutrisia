<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') — Nutrisia SPK</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans">
    <div class="min-h-full lg:grid lg:grid-cols-2">
        {{-- Panel kiri: identitas produk (biru-abu lembut) --}}
        <div class="relative hidden lg:flex flex-col justify-between overflow-hidden p-14 text-ink"
             style="background: linear-gradient(160deg,#a9c4d4 0%,#8fb3c6 100%);">
            <div class="relative">
                <p class="font-display text-2xl tracking-[0.14em] uppercase text-ink/90">Nutrisia <em class="not-italic text-ink">SPK</em></p>
                <div class="mt-3 h-px w-12 bg-ink/30"></div>
            </div>

            <div class="relative max-w-md">
                <h1 class="font-display text-5xl leading-[1.15] font-medium text-ink">
                    Sistem rekomendasi menu diet yang <em class="italic font-normal">dipersonalisasi</em> untuk setiap pasien.
                </h1>
                <p class="mt-6 text-ink/70 leading-relaxed">
                    Sistem Pendukung Keputusan berbasis metode MOORA bagi penderita Diabetes Melitus Tipe 2 dengan penyakit penyerta.
                </p>
            </div>

            <p class="relative text-sm tracking-wide text-ink/60">PERKENI &middot; MOORA &middot; Gizi Klinis</p>
        </div>

        {{-- Panel kanan: form --}}
        <div class="flex min-h-screen items-center justify-center bg-[#fffdfa] p-6 lg:p-16">
            <div class="w-full max-w-sm">
                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
