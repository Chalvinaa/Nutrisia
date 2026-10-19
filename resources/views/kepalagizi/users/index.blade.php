@extends('layouts.kepalagizi')
@section('title', 'Manajemen User')

@php
$users = $usersDb->map(fn($u)=>[
    'id'=>rawurlencode($u->getKey()),'nip'=>$u->nip,'nipSementara'=>str_starts_with($u->nip,'TEMP-'),'nama'=>$u->name,'username'=>$u->username,'email'=>$u->email,
    'role'=>$u->roleLabel(),'aktif'=>$u->is_active,
])->all();
@endphp

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-display italic text-[15px] text-accent-600">Akun Sistem</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Manajemen User</h2>
        </div>
        <x-button href="{{ route('kepalagizi.users.create') }}" icon="plus">Tambah User</x-button>
    </div>

    <div x-data="{
            search:'', role:'', status:'',
            users: @js($users),
            page: 1, perPage: 10,
            get totalPages(){ return Math.max(1, Math.ceil(this.result.length / this.perPage)); },
            get curPage(){ return Math.min(this.page, this.totalPages); },
            get paged(){ const s = (this.curPage - 1) * this.perPage; return this.result.slice(s, s + this.perPage); },
            get pageNumbers(){ const t = this.totalPages, c = this.curPage; let a = Math.max(1, c - 2), b = Math.min(t, a + 4); a = Math.max(1, b - 4); return Array.from({length: b - a + 1}, (_, i) => a + i); },
            get result(){
                return this.users.filter(u =>
                    (u.nama.toLowerCase().includes(this.search.trim().toLowerCase()) || u.email.toLowerCase().includes(this.search.trim().toLowerCase()) || u.nip.toLowerCase().includes(this.search.trim().toLowerCase())) &&
                    (this.role==='' || u.role===this.role) &&
                    (this.status==='' || (this.status==='aktif') === u.aktif)
                );
            }
        }" class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm overflow-hidden">

        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center border-b border-[#eef2f7]">
            <div class="flex items-center gap-2 rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm lg:w-72">
                <x-icon name="search" class="w-4 h-4 text-[#64748b]" />
                <input type="text" x-model="search" placeholder="Cari nama / NIP / email..." class="w-full bg-transparent text-ink placeholder:text-[#64748b]/70 focus:outline-none" />
            </div>
            <select x-model="role" class="rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm text-[#64748b] focus:outline-none focus:border-accent-500 lg:w-44">
                <option value="">Semua peran</option>
                <option value="Kepala Gizi">Kepala Gizi</option>
                <option value="Petugas Gizi">Petugas Gizi</option>
                <option value="Kepala Gizi dan Petugas Gizi">Kepala Gizi dan Petugas Gizi</option>
            </select>
            <select x-model="status" class="rounded-md border border-[#e2e8f0] bg-[#f8fafc] px-3 py-2.5 text-sm text-[#64748b] focus:outline-none focus:border-accent-500 lg:w-40 lg:ml-auto">
                <option value="">Semua status</option>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
            </select>
        </div>

        <div class="overflow-x-auto scroll-slim">
            <table class="w-full text-sm min-w-[760px]">
                <thead>
                    <tr class="text-center text-[11.5px] uppercase tracking-wide text-[#64748b] bg-[#eef2f7]">
                        <th class="px-5 py-3 font-medium text-left">Nama</th>
                        <th class="px-5 py-3 font-medium">NIP</th>
                        <th class="px-5 py-3 font-medium">Email</th>
                        <th class="px-5 py-3 font-medium">Peran</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="u in paged" :key="u.id">
                        <tr class="border-t border-[#eef2f7] hover:bg-[#faf5ea] transition text-center">
                            <td class="px-5 py-3.5 font-medium text-ink text-left" x-text="u.nama"></td>
                            <td class="px-5 py-3.5 text-[#64748b]">
                                <span x-text="u.nip"></span>
                                <span x-show="u.nipSementara" x-cloak class="block text-[11px] text-[#9a5b5b]">belum diisi</span>
                            </td>
                            <td class="px-5 py-3.5 text-[#64748b]" x-text="u.email"></td>
                            <td class="px-5 py-3.5 text-[#64748b]" x-text="u.role"></td>
                            <td class="px-5 py-3.5">
                                <span class="inline-block rounded-full px-3 py-1 text-xs font-medium"
                                      :class="u.aktif ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0dede] text-[#9a5b5b]'"
                                      x-text="u.aktif ? 'Aktif' : 'Nonaktif'"></span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-center gap-3">
                                    <a :href="'/kepala-gizi/users/' + u.id + '/edit'" class="text-sm font-medium text-accent-700 hover:text-accent-600">Edit</a>
                                    <form :action="'/kepala-gizi/users/' + u.id" method="POST" onsubmit="return confirm('Ubah status aktif user ini?')" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-[#9a5b5b] hover:text-rose-700" x-text="u.aktif ? 'Nonaktifkan' : 'Aktifkan'"></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="result.length === 0"><td colspan="5" class="px-5 py-10 text-center text-[#64748b]">Tidak ada user yang cocok.</td></tr>
                </tbody>
            </table>
        </div>
        @include('partials.pagination', ['label' => 'user'])
    </div>
@endsection
