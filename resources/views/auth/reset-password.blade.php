@extends('layouts.auth')
@section('title', 'Atur Kata Sandi Baru')

@section('content')
    <div class="lg:hidden mb-8">
        <p class="font-display text-2xl tracking-[0.14em] uppercase text-ink/90">Nutrisia <em class="not-italic">SPK</em></p>
    </div>

    <p class="font-display italic text-[15px] text-brand-600">Akun Kepala Gizi</p>
    <h2 class="mt-1 font-display text-4xl font-semibold text-ink">Kata Sandi Baru</h2>
    <p class="mt-2 text-sm text-ink/60">Buat kata sandi baru untuk akun Kepala Gizi Anda.</p>

    @if($errors->any())
        <div class="mt-5 flex items-start gap-2 rounded-md border border-rose-200 bg-rose-50 px-3.5 py-3 text-sm text-rose-700">
            <x-icon name="alert" class="w-4 h-4 mt-0.5 shrink-0" /><span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form action="{{ route('kepalagizi.password.update') }}" method="POST" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label for="email" class="block text-sm text-ink/70 mb-1.5">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required readonly
                   class="w-full rounded-md border border-brand-200 bg-[#eef2f7] px-3.5 py-3 text-sm text-ink/70 focus:outline-none" />
        </div>
        <div>
            <label for="password" class="block text-sm text-ink/70 mb-1.5">Kata Sandi Baru</label>
            <div x-data="{ show:false }" class="relative">
                <input :type="show ? 'text' : 'password'" id="password" name="password" required placeholder="Minimal 6 karakter" autocomplete="new-password"
                       class="w-full rounded-md border border-brand-200 bg-[#f8fafc] px-3.5 py-3 pr-11 text-sm text-ink placeholder:text-ink/40 focus:ring-2 focus:ring-brand-500/20 focus:outline-none focus:border-brand-500" />
                <button type="button" x-on:click="show=!show" class="absolute right-3 top-1/2 -translate-y-1/2 text-ink/40 hover:text-ink/70"><x-icon name="eye" class="w-5 h-5" /></button>
            </div>
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm text-ink/70 mb-1.5">Konfirmasi Kata Sandi</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required placeholder="Ulangi kata sandi baru" autocomplete="new-password"
                   class="w-full rounded-md border border-brand-200 bg-[#f8fafc] px-3.5 py-3 text-sm text-ink placeholder:text-ink/40 focus:ring-2 focus:ring-brand-500/20 focus:outline-none focus:border-brand-500" />
        </div>
        <div class="pt-2">
            <x-button type="submit" class="w-full">Simpan Kata Sandi Baru</x-button>
        </div>
    </form>

    <p class="mt-6 text-center text-[13px] text-ink/55">
        <a href="{{ route('login') }}" class="font-medium text-brand-700 hover:text-brand-800">&larr; Kembali ke halaman masuk</a>
    </p>
@endsection
