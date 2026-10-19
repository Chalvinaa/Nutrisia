@extends('layouts.kepalagizi')
@section('title', 'Edit User')

@php $u = ['nama'=>$user->name,'nip'=>str_starts_with($user->nip,'TEMP-') ? '' : $user->nip,'username'=>$user->username,'email'=>$user->email,'role'=>$user->roleLabel(),'aktif'=>$user->is_active]; @endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('kepalagizi.users.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
            <x-icon name="arrow-left" class="w-4 h-4" /> Kembali ke daftar user
        </a>
    </div>
    <x-page-header title="Edit User" subtitle="Perbarui data akun & peran pengguna." icon="user" />

    <form action="{{ route('kepalagizi.users.update', $user->getKey()) }}" method="POST" class="max-w-2xl">
        @csrf @method('PUT')
        <x-card class="p-6 space-y-5">
            <x-input label="Nama lengkap" name="nama" :value="$u['nama']" required />
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <x-input label="NIP (18 digit)" name="nip" :value="$u['nip']" required />
                    @if(str_starts_with($user->nip, 'TEMP-'))
                        <p class="mt-1.5 text-xs text-[#9a5b5b]">NIP belum diisi (sementara {{ $user->nip }}). Isi dengan NIP asli.</p>
                    @endif
                </div>
                <x-input label="Username" name="username" :value="$u['username']" required />
                <x-input label="Email (untuk login)" name="email" type="email" :value="$u['email']" required />
                <x-select label="Peran" name="role" :options="['Petugas Gizi'=>'Petugas Gizi','Kepala Gizi'=>'Kepala Gizi','Kepala Gizi dan Petugas Gizi'=>'Kepala Gizi dan Petugas Gizi']" :selected="$u['role']" required />
            </div>
        </x-card>

        <x-card class="mt-5 p-6 space-y-5">
            <div>
                <h3 class="font-display text-base font-semibold text-ink">Kata Sandi</h3>
                <p class="text-xs text-slate-400">Lihat sandi terakhir yang tersimpan, atau setel sandi baru bila pengguna lupa.</p>
            </div>

            <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-4 py-3">
                <div>
                    <p class="text-sm font-semibold text-slate-700">Sandi terakhir tersimpan</p>
                    <p class="text-xs text-slate-400">Sandi terakhir yang diset lewat sistem.</p>
                </div>
                @if($user->sandi_terakhir)
                    <div class="flex items-center gap-2" x-data="{ show:false }">
                        <span class="font-mono text-sm text-slate-800" x-text="show ? @js($user->sandi_terakhir) : '••••••'"></span>
                        <button type="button" @click="show=!show" class="text-xs font-medium text-brand-700 hover:text-brand-600" x-text="show ? 'Sembunyikan' : 'Lihat'"></button>
                    </div>
                @else
                    <span class="text-xs text-slate-400">Belum tercatat</span>
                @endif
            </div>

            <div>
                <x-input label="Setel / Reset Password" name="password" type="text"
                         placeholder="Kosongkan bila tidak ingin mengubah"
                         hint="Isi hanya bila ingin mengganti sandi pengguna (minimal 6 karakter). Sandi baru otomatis tercatat sebagai sandi terakhir." />
                @error('password')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
            </div>
        </x-card>

        <div class="mt-5 flex justify-end gap-2">
            <x-button variant="ghost" href="{{ route('kepalagizi.users.index') }}">Batal</x-button>
            <x-button type="submit" icon="save">Simpan Perubahan</x-button>
        </div>
    </form>
@endsection
