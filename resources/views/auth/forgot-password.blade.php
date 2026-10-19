@extends('layouts.auth')
@section('title', 'Lupa Kata Sandi')

@section('content')
    <div class="lg:hidden mb-8">
        <p class="font-display text-2xl tracking-[0.14em] uppercase text-ink/90">Nutrisia <em class="not-italic">SPK</em></p>
    </div>

    <p class="font-display italic text-[15px] text-brand-600">Akun Kepala Gizi</p>
    <h2 class="mt-1 font-display text-4xl font-semibold text-ink">Lupa Kata Sandi</h2>
    <p class="mt-2 text-sm text-ink/60">Masukkan email akun Kepala Gizi Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>

    @if(session('status'))
        <div class="mt-5 rounded-md border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-sm text-emerald-700">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="mt-5 flex items-start gap-2 rounded-md border border-rose-200 bg-rose-50 px-3.5 py-3 text-sm text-rose-700">
            <x-icon name="alert" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form action="{{ route('kepalagizi.password.email') }}" method="POST" class="mt-8 space-y-5">
        @csrf
        <div>
            <label for="email" class="block text-sm text-ink/70 mb-1.5">Email Kepala Gizi</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="mis. nama@nutrisia.id" required autofocus
                   class="w-full rounded-md border bg-[#f8fafc] px-3.5 py-3 text-sm text-ink placeholder:text-ink/40 focus:ring-2 focus:ring-brand-500/20 focus:outline-none {{ $errors->any() ? 'border-rose-300 focus:border-rose-400' : 'border-brand-200 focus:border-brand-500' }}" />
        </div>
        <div class="pt-2">
            <x-button type="submit" class="w-full">Kirim Tautan Reset</x-button>
        </div>
    </form>

    <p class="mt-6 text-center text-[13px] text-ink/55">
        <a href="{{ route('login') }}" class="font-medium text-brand-700 hover:text-brand-800">&larr; Kembali ke halaman masuk</a>
    </p>
@endsection
