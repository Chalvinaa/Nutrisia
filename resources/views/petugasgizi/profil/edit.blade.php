@extends('layouts.petugasgizi')
@section('title', 'Profil Saya')

@php $akun = ['nama'=>$user->name,'username'=>$user->username,'email'=>$user->email,'role'=>$user->isKepalaGizi()?'Kepala Gizi':'Petugas Gizi','inisial'=>$user->inisial()]; @endphp

@section('content')
    <div class="mb-5">
        <p class="font-display italic text-[15px] text-accent-600">Akun Saya</p>
        <h2 class="font-display text-2xl font-semibold text-ink">Profil Saya</h2>
        <p class="text-sm text-[#64748b]">Kelola data pribadi akun Anda.</p>
    </div>

    {{-- Kartu identitas (full width) --}}
    <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-col items-center gap-4 text-center sm:flex-row sm:text-left sm:gap-5">
            <span class="grid place-items-center w-20 h-20 rounded-full bg-brand-100 text-brand-700 font-display text-2xl font-semibold shrink-0">{{ $akun['inisial'] }}</span>
            <div>
                <h3 class="font-display text-xl font-semibold text-ink">{{ $akun['nama'] }}</h3>
                <p class="text-sm text-[#64748b]">{{ '@'.$akun['username'] }}</p>
                <div class="mt-2 flex justify-center sm:justify-start">
                    <span class="rounded-full bg-[#f0e6d3] text-[#8a6a3f] px-3 py-1 text-xs font-medium">{{ $akun['role'] }}</span>
                </div>
            </div>
        </div>
        <div class="rounded-xl bg-[#f8fafc] border border-[#e2e8f0] px-4 py-3 text-xs text-[#64748b] lg:max-w-xs">
            Username &amp; peran ditetapkan oleh sistem dan tidak dapat diubah dari halaman ini. Hubungi Kepala Gizi untuk perubahan akun.
        </div>
    </div>

    {{-- Dua form bersebelahan (mengisi lebar) --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Informasi akun --}}
        <div>
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 h-full flex flex-col">
                <h3 class="font-display text-lg font-semibold text-ink mb-1">Informasi Akun</h3>
                <p class="text-xs text-[#64748b] mb-4">Informasi akun hanya dapat diubah oleh Kepala Gizi. Anda dapat mengubah password sendiri di sebelah.</p>
                <div class="space-y-5 flex-1">
                    <x-input label="Nama lengkap" name="nama" :value="$akun['nama']" disabled class="bg-[#eef2f7] text-[#64748b] cursor-not-allowed" />
                    <x-input label="Username" name="username" :value="$akun['username']" disabled class="bg-[#eef2f7] text-[#64748b] cursor-not-allowed" />
                    <x-input label="Email (untuk login)" name="email" :value="$akun['email']" disabled class="bg-[#eef2f7] text-[#64748b] cursor-not-allowed" />
                    <x-input label="Peran" name="role" :value="$akun['role']" disabled class="bg-[#eef2f7] text-[#64748b] cursor-not-allowed" />
                </div>
            </div>
        </div>

        {{-- Ubah password --}}
        <form action="{{ route('petugasgizi.profil.password') }}" method="POST">
            @csrf @method('PUT')
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 h-full flex flex-col">
                <h3 class="font-display text-lg font-semibold text-ink mb-1">Ubah Password</h3>
                <p class="text-sm text-[#64748b] mb-4">Gunakan password yang kuat untuk menjaga keamanan akun.</p>
                <div class="space-y-5 flex-1">
                    <x-input label="Password lama" name="password_lama" type="password" placeholder="••••••••" required />
                    <x-input label="Password baru" name="password_baru" type="password" placeholder="••••••••" required />
                    <x-input label="Konfirmasi password" name="password_baru_confirmation" type="password" placeholder="••••••••" required />
                </div>
                <div class="mt-5 flex justify-end"><x-button type="submit" variant="accent" icon="key">Ubah Password</x-button></div>
            </div>
        </form>
    </div>
@endsection
