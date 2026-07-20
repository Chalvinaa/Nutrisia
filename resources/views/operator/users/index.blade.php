@extends('layouts.operator')
@section('title', 'Manajemen User')

@php
$users = $usersDb->map(fn($u)=>[
    'id'=>$u->id,'nama'=>$u->name,'username'=>$u->username,'email'=>$u->email,
    'role'=>$u->isOperator()?'Operator':'Ahli Gizi','aktif'=>$u->is_active,
])->all();
@endphp

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-display italic text-[15px] text-accent-600">Akun Sistem</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Manajemen User</h2>
        </div>
        <x-button href="{{ route('operator.users.create') }}" icon="plus">Tambah User</x-button>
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
                    (u.nama.toLowerCase().includes(this.search.trim().toLowerCase()) || u.email.toLowerCase().includes(this.search.trim().toLowerCase())) &&
                    (this.role==='' || u.role===this.role) &&
                    (this.status==='' || (this.status==='aktif') === u.aktif)
                );
            }
        }" class="rounded-lg bg-[#fffdfa] border border-[#ece5d6] overflow-hidden">

        <div class="flex flex-col gap-3 p-4 lg:flex-row lg:items-center border-b border-[#f3ede0]">
            <div class="flex items-center gap-2 rounded-md border border-[#e4ddd0] bg-[#fbf9f5] px-3 py-2.5 text-sm lg:w-72">
                <x-icon name="search" class="w-4 h-4 text-[#8b8578]" />
                <input type="text" x-model="search" placeholder="Cari nama / email..." class="w-full bg-transparent text-ink placeholder:text-[#8b8578]/70 focus:outline-none" />
            </div>
            <select x-model="role" class="rounded-md border border-[#e4ddd0] bg-[#fbf9f5] px-3 py-2.5 text-sm text-[#6b7680] focus:outline-none focus:border-accent-500 lg:w-44">
                <option value="">Semua peran</option>
                <option value="Operator">Operator</option>
                <option value="Ahli Gizi">Ahli Gizi</option>
            </select>
            <select x-model="status" class="rounded-md border border-[#e4ddd0] bg-[#fbf9f5] px-3 py-2.5 text-sm text-[#6b7680] focus:outline-none focus:border-accent-500 lg:w-40 lg:ml-auto">
                <option value="">Semua status</option>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
            </select>
        </div>

        <div class="overflow-x-auto scroll-slim">
            <table class="w-full text-sm min-w-[640px]">
                <thead>
                    <tr class="text-center text-[11.5px] uppercase tracking-wide text-[#8b8578] bg-[#f8f4ec]">
                        <th class="px-5 py-3 font-medium text-left">Nama</th>
                        <th class="px-5 py-3 font-medium">Username</th>
                        <th class="px-5 py-3 font-medium">Peran</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="u in paged" :key="u.id">
                        <tr class="border-t border-[#f3ede0] hover:bg-[#faf5ea] transition text-center">
                            <td class="px-5 py-3.5 font-medium text-ink text-left" x-text="u.nama"></td>
                            <td class="px-5 py-3.5 text-[#8b8578]" x-text="u.email"></td>
                            <td class="px-5 py-3.5 text-[#8b8578]" x-text="u.role"></td>
                            <td class="px-5 py-3.5">
                                <span class="inline-block rounded-full px-3 py-1 text-xs font-medium"
                                      :class="u.aktif ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0dede] text-[#9a5b5b]'"
                                      x-text="u.aktif ? 'Aktif' : 'Nonaktif'"></span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-center gap-3">
                                    <a :href="'/operator/users/' + u.id + '/edit'" class="text-sm font-medium text-accent-700 hover:text-accent-600">Edit</a>
                                    <form :action="'/operator/users/' + u.id" method="POST" onsubmit="return confirm('Ubah status aktif user ini?')" class="inline">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-[#9a5b5b] hover:text-rose-700" x-text="u.aktif ? 'Nonaktifkan' : 'Aktifkan'"></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <tr x-show="result.length === 0"><td colspan="5" class="px-5 py-10 text-center text-[#8b8578]">Tidak ada user yang cocok.</td></tr>
                </tbody>
            </table>
        </div>
        @include('partials.pagination', ['label' => 'user'])
    </div>
@endsection
