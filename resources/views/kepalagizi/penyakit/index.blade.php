@extends('layouts.kepalagizi')
@section('title', 'Penyakit Penyerta')

@php
$penyakit = $penyakitDb->map(fn($p)=>[
    'id'=>$p->getKey(),'nama'=>$p->nama,'desc'=>filled($p->deskripsi) ? \Illuminate\Support\Str::limit($p->deskripsi, 60) : '—','aktif'=>$p->aktif,
    'pasien'=>(int)($p->pasien_count ?? 0),'konsul'=>(int)($p->konsultasi_count ?? 0),
    'dipakai'=>(int)($p->pasien_count ?? 0) + (int)($p->konsultasi_count ?? 0),
])->all();
@endphp

@section('content')
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="font-display italic text-[15px] text-accent-600">Basis Kriteria</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Penyakit Penyerta</h2>
        </div>
        <x-button href="{{ route('kepalagizi.penyakit.create') }}" icon="plus">Tambah Penyakit</x-button>
    </div>

    <div x-data="{
            search: '', items: @js($penyakit),
            get result(){ return this.items.filter(p => p.nama.toLowerCase().includes(this.search.trim().toLowerCase())); },
            bolehHapus(p) {
                if (p.dipakai > 0) {
                    let rincian = [];
                    if (p.pasien) rincian.push(p.pasien + ' pasien');
                    if (p.konsul) rincian.push(p.konsul + ' riwayat konsultasi');
                    alert('Penyakit ' + p.nama + ' tidak dapat dihapus karena sudah dipakai pada ' + rincian.join(' dan ') + '.\n\nGunakan tombol Nonaktifkan agar penyakit ini tidak dipilih lagi pada data baru.');
                    return false;
                }
                return confirm('Hapus permanen penyakit ' + p.nama + ' ?\nBobot kriterianya ikut terhapus dan tidak dapat dibatalkan.');
            }
        }">
        <div class="mb-4 flex items-center gap-2 rounded-md border border-[#e2e8f0] bg-[#ffffff] px-3 py-2.5 text-sm sm:w-80">
            <x-icon name="search" class="w-4 h-4 text-[#64748b]" />
            <input type="text" x-model="search" placeholder="Cari penyakit..." class="w-full bg-transparent text-ink placeholder:text-[#64748b]/70 focus:outline-none" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <template x-for="p in result" :key="p.id">
                <div class="rounded-lg bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5 flex flex-col">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-display text-lg font-semibold text-ink" x-text="p.nama"></h3>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-medium shrink-0" :class="p.aktif ? 'bg-[#dcebe0] text-[#3f7a52]' : 'bg-[#f0dede] text-[#9a5b5b]'" x-text="p.aktif ? 'Aktif' : 'Nonaktif'"></span>
                    </div>
                    <p class="mt-1.5 text-sm text-[#64748b] flex-1" x-text="p.desc"></p>
                    <div class="mt-4 flex items-center gap-3 border-t border-[#eef2f7] pt-3">
                        <a :href="'/kepala-gizi/penyakit/' + p.id" class="text-sm font-medium text-[#4a6572] hover:text-brand-700">Detail</a>
                        <a :href="'/kepala-gizi/penyakit/' + p.id + '/edit'" class="text-sm font-medium text-accent-700 hover:text-accent-600">Edit</a>

                        <div class="ml-auto flex items-center gap-1.5">
                            {{-- Aktifkan / Nonaktifkan --}}
                            <form :action="'/kepala-gizi/penyakit/' + p.id + '/toggle'" method="POST" class="inline">
                                @csrf
                                <button type="submit"
                                        :title="p.aktif ? 'Nonaktifkan penyakit' : 'Aktifkan penyakit'"
                                        class="grid place-items-center w-8 h-8 rounded-lg transition"
                                        :class="p.aktif ? 'text-[#8a6a3f] hover:bg-[#f0e6d3]' : 'text-[#3f7a52] hover:bg-[#dcebe0]'">
                                    <span x-show="p.aktif"><x-icon name="x" class="w-4 h-4" /></span>
                                    <span x-show="!p.aktif" x-cloak><x-icon name="check" class="w-4 h-4" /></span>
                                </button>
                            </form>

                            {{-- Hapus permanen (ditolak bila sudah dipakai) --}}
                            <form :action="'/kepala-gizi/penyakit/' + p.id" method="POST" class="inline"
                                  x-on:submit="if (! bolehHapus(p)) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <button type="submit"
                                        :title="p.dipakai ? 'Sudah dipakai — tidak dapat dihapus' : 'Hapus penyakit'"
                                        class="grid place-items-center w-8 h-8 rounded-lg transition"
                                        :class="p.dipakai ? 'text-[#cbd5e1] cursor-not-allowed' : 'text-[#9a5b5b] hover:bg-[#f0dede]'">
                                    <x-icon name="trash" class="w-4 h-4" />
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </template>
        </div>
        <p x-show="result.length === 0" class="text-center text-[#64748b] py-10">Tidak ada penyakit yang cocok.</p>
    </div>
@endsection
