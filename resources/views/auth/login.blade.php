@extends('layouts.auth')
@section('title', 'Masuk')

@section('content')
    <div class="lg:hidden mb-8">
        <p class="font-display text-2xl tracking-[0.14em] uppercase text-ink/90">Nutrisia <em class="not-italic">SPK</em></p>
    </div>

    <p class="font-display italic text-[15px] text-accent-600">Selamat Datang</p>
    <h2 class="mt-1 font-display text-4xl font-semibold text-ink">Masuk ke Sistem</h2>

    {{-- Pesan error: email/password salah atau akun nonaktif --}}
    @if($errors->any())
        <div class="mt-5 flex items-start gap-2 rounded-md border border-rose-200 bg-rose-50 px-3.5 py-3 text-sm text-rose-700">
            <x-icon name="alert" class="w-4 h-4 mt-0.5 shrink-0" />
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    {{-- Pesan status, mis. setelah logout --}}
    @if(session('status'))
        <div class="mt-5 rounded-md border border-accent-200 bg-accent-50 px-3.5 py-3 text-sm text-accent-700">
            {{ session('status') }}
        </div>
    @endif

    <form action="{{ route('login.attempt') }}" method="POST" class="mt-8 space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm text-ink/70 mb-1.5">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   placeholder="mis. nama@nutrisia.id" required autofocus autocomplete="email"
                   class="w-full rounded-md border bg-[#f8fafc] px-3.5 py-3 text-sm text-ink placeholder:text-ink/40 focus:ring-2 focus:ring-accent-500/20 focus:outline-none {{ $errors->any() ? 'border-rose-300 focus:border-rose-400' : 'border-accent-200 focus:border-accent-500' }}" />
        </div>

        <div>
            <label for="password" class="block text-sm text-ink/70 mb-1.5">Password</label>
            <div x-data="{ show:false }" class="relative">
                <input :type="show ? 'text' : 'password'" id="password" name="password" required
                       placeholder="••••••••" autocomplete="current-password"
                       class="w-full rounded-md border bg-[#f8fafc] px-3.5 py-3 pr-11 text-sm text-ink placeholder:text-ink/40 focus:ring-2 focus:ring-accent-500/20 focus:outline-none {{ $errors->any() ? 'border-rose-300 focus:border-rose-400' : 'border-accent-200 focus:border-accent-500' }}" />
                <button type="button" x-on:click="show=!show"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-ink/40 hover:text-ink/70">
                    <x-icon name="eye" class="w-5 h-5" />
                </button>
            </div>
        </div>

        <div class="flex items-center justify-between gap-3">
            <label class="flex items-center gap-2 text-[13px] text-ink/60 select-none">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))
                       class="rounded border-brand-300 text-brand-600 focus:ring-brand-400" />
                Ingat saya
            </label>
            <a href="{{ route('kepalagizi.password.forgot') }}" class="text-[13px] font-medium text-brand-700 hover:text-brand-800">Lupa kata sandi?</a>
        </div>

        <div class="pt-2">
            <x-button type="submit" class="w-full">Masuk</x-button>
        </div>
    </form>

    <p class="mt-6 text-center text-[13px] text-ink/45">
        Sistem akan mengarahkan Anda sesuai peran akun. Hubungi Kepala Gizi bila lupa password.
    </p>
@endsection
