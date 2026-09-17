@extends('layouts.operator')
@section('title', 'Edit User')

@php $u = ['nama'=>$user->name,'username'=>$user->username,'email'=>$user->email,'role'=>$user->roleLabel(),'aktif'=>$user->is_active]; @endphp

@section('content')
    <div class="mb-4">
        <a href="{{ route('operator.users.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-500 hover:text-brand-700">
            <x-icon name="arrow-left" class="w-4 h-4" /> Kembali ke daftar user
        </a>
    </div>
    <x-page-header title="Edit User" subtitle="Perbarui data akun & peran pengguna." icon="user" />

    <form action="{{ route('operator.users.update', $user->id) }}" method="POST" class="max-w-2xl">
        @csrf @method('PUT')
        <x-card class="p-6 space-y-5">
            <x-input label="Nama lengkap" name="nama" :value="$u['nama']" required />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input label="Username" name="username" :value="$u['username']" required />
                <x-input label="Email (untuk login)" name="email" type="email" :value="$u['email']" required />
                <x-select label="Peran" name="role" :options="['Ahli Gizi'=>'Ahli Gizi','Operator'=>'Operator','Operator + Ahli Gizi'=>'Keduanya (Operator + Ahli Gizi)']" :selected="$u['role']" required />
            </div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50/60 px-4 py-3">
                <div>
                    <p class="text-sm font-semibold text-slate-700">Status akun</p>
                    <p class="text-xs text-slate-400">Non-aktifkan bila user tidak lagi bertugas.</p>
                </div>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="checkbox" class="peer sr-only" checked>
                    <div class="h-6 w-11 rounded-full bg-slate-200 peer-checked:bg-brand-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:transition peer-checked:after:translate-x-5"></div>
                </label>
            </div>
        </x-card>
        <div class="mt-5 flex justify-end gap-2">
            <x-button variant="ghost" href="{{ route('operator.users.index') }}">Batal</x-button>
            <x-button type="submit" icon="save">Simpan Perubahan</x-button>
        </div>
    </form>
@endsection
