@extends('layouts.operator')
@section('title', 'Tambah User')
@php
$lbl = 'block text-[11.5px] uppercase tracking-wide text-[#64748b] mb-1.5';
$inp = 'w-full rounded-[5px] border border-[#e2e8f0] bg-[#f8fafc] px-3.5 py-2.5 text-sm text-ink placeholder:text-[#64748b]/70 focus:outline-none focus:border-accent-500';
@endphp

@section('content')
    <div class="w-full">
        <div class="mb-4">
            <a href="{{ route('operator.users.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
                <x-icon name="arrow-left" class="w-4 h-4"/> Kembali ke daftar user
            </a>
        </div>
        <div class="mb-5">
            <p class="font-display italic text-[15px] text-accent-600">Akun Sistem</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Tambah User Baru</h2>
            <p class="text-sm text-[#64748b]">Buat akun akses untuk ahli gizi atau operator. Akun otomatis aktif setelah dibuat.</p>
        </div>

        <form action="{{ route('operator.users.store') }}" method="POST">
            @csrf
            <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-6 sm:p-7 space-y-6">
                <div>
                    <label class="{{ $lbl }}">Nama Lengkap</label>
                    <input type="text" name="nama" placeholder="mis. Bagas Nugroho" class="{{ $inp }}" required />
                </div>
                <div class="grid gap-x-5 gap-y-6 sm:grid-cols-2">
                    <div>
                        <label class="{{ $lbl }}">Username</label>
                        <input type="text" name="username" placeholder="mis. bagas.gizi" class="{{ $inp }}" required />
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Email</label>
                        <input type="email" name="email" placeholder="mis. bagas@nutrisia.id" class="{{ $inp }}" required />
                        <p class="mt-1.5 text-xs text-[#64748b]">Dipakai untuk login.</p>
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Peran</label>
                        <select name="role" class="{{ $inp }}" required>
                            <option value="">Pilih peran</option>
                            <option value="Ahli Gizi">Ahli Gizi</option>
                            <option value="Operator">Operator</option>
                            <option value="Keduanya">Keduanya (Operator + Ahli Gizi)</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="{{ $lbl }}">Password Awal</label>
                    <input type="text" name="password" placeholder="Password sementara" class="{{ $inp }}" required />
                    <p class="mt-1.5 text-xs text-[#64748b]">User dapat menggantinya sendiri setelah login.</p>
                </div>
            </div>
            <div class="mt-5 flex justify-end gap-2">
                <x-button variant="ghost" href="{{ route('operator.users.index') }}">Batal</x-button>
                <x-button type="submit" icon="save">Simpan User</x-button>
            </div>
        </form>
    </div>
@endsection
