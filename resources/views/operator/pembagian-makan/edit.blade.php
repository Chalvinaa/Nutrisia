@extends('layouts.operator')
@section('title', 'Pembagian Waktu Makan')

@php
$data = $rows->map(fn($r)=>[
    'id'          => $r->id,
    'label'       => $r->label,
    'kode_prefix' => $r->kode_prefix,
    'val'         => rtrim(rtrim(number_format($r->persentase, 2, '.', ''), '0'), '.'),
    'urutan'      => $r->urutan,
    'aktif'       => (bool) $r->aktif,
    'dipakai'     => (int) ($r->menus_count ?? 0) > 0,
])->all();
@endphp

@section('content')
<div class="w-full" x-data="pembagianMakan(@js($data))">

    <div class="mb-4">
        <a href="{{ route('operator.pembagian-makan.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-[#64748b] hover:text-brand-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M12 19l-7-7 7-7"/></svg> Kembali ke informasi
        </a>
    </div>
    <div class="mb-6">
        <p class="font-display italic text-[15px] text-accent-600">Parameter Gizi</p>
        <h2 class="font-display text-2xl font-semibold text-ink">Edit Pembagian Waktu Makan</h2>
        <p class="text-sm text-[#64748b] mt-1">Kelola waktu makan: tambah, ubah, aktifkan/nonaktifkan, atau hapus. Total persentase waktu makan <b>aktif</b> harus tepat 100%. Perubahan langsung dipakai pada perhitungan konsultasi berikutnya.</p>
    </div>

    @if (session('status'))
        <div class="mb-4 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <x-icon name="check" class="w-4 h-4 shrink-0"/> {{ session('status') }}
        </div>
    @endif
    @error('rows')
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</div>
    @enderror

    <form action="{{ route('operator.pembagian-makan.update') }}" method="POST">
        @csrf @method('PUT')

        {{-- id baris yang dihapus --}}
        <template x-for="d in deleted" :key="'del-'+d"><input type="hidden" name="deleted[]" :value="d"></template>

        <div class="w-full overflow-hidden rounded-xl border border-[#e2e8f0] shadow-sm bg-[#ffffff]">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-[#eef2f7] text-left text-[11px] font-semibold uppercase tracking-wide text-[#64748b]">
                        <th class="px-4 py-3">Nama Waktu Makan</th>
                        <th class="px-3 py-3 w-28">Prefiks Kode</th>
                        <th class="px-3 py-3 w-32">Persentase (%)</th>
                        <th class="px-3 py-3 w-24 text-center">Aktif</th>
                        <th class="px-3 py-3 w-20 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#eef2f7]">
                    <template x-for="(row, i) in rows" :key="row.uid">
                        <tr :class="row.aktif ? '' : 'opacity-50'">
                            <td class="px-4 py-2.5">
                                <input type="hidden" :name="`rows[${i}][id]`" :value="row.id">
                                <input type="text" x-model="row.label" :name="`rows[${i}][label]`" placeholder="mis. Makan Pagi"
                                       class="w-full rounded-md border border-[#e2e8f0] bg-white px-3 py-2 text-sm focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 focus:outline-none" required>
                            </td>
                            <td class="px-3 py-2.5">
                                <input type="text" x-model="row.kode_prefix" :name="`rows[${i}][kode_prefix]`" placeholder="MP" maxlength="4"
                                       @input="row.kode_prefix = row.kode_prefix.toUpperCase()"
                                       class="w-full rounded-md border border-[#e2e8f0] bg-white px-3 py-2 text-sm text-center font-semibold focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 focus:outline-none" required>
                            </td>
                            <td class="px-3 py-2.5">
                                <input type="number" step="0.01" min="0" max="100" x-model.number="row.val" :name="`rows[${i}][persentase]`"
                                       class="w-full rounded-md border border-[#e2e8f0] bg-white px-3 py-2 text-sm text-right focus:border-brand-500 focus:ring-2 focus:ring-brand-500/20 focus:outline-none" required>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <input type="hidden" :name="`rows[${i}][aktif]`" :value="row.aktif ? 1 : ''">
                                <button type="button" @click="row.aktif = !row.aktif"
                                        :class="row.aktif ? 'bg-brand-600' : 'bg-[#cbd5e1]'"
                                        class="relative inline-flex h-6 w-11 items-center rounded-full transition">
                                    <span :class="row.aktif ? 'translate-x-6' : 'translate-x-1'" class="inline-block h-4 w-4 rounded-full bg-white transition"></span>
                                </button>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <template x-if="!row.dipakai">
                                    <button type="button" @click="hapus(i)" class="text-rose-500 hover:text-rose-700" title="Hapus waktu makan">
                                        <x-icon name="trash" class="w-4 h-4"/>
                                    </button>
                                </template>
                                <template x-if="row.dipakai">
                                    <span class="inline-flex items-center gap-1 text-[10px] text-[#94a3b8]" title="Masih dipakai menu — cukup nonaktifkan, tidak bisa dihapus">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg> dipakai
                                    </span>
                                </template>
                            </td>
                        </tr>
                    </template>
                </tbody>
                <tfoot>
                    <tr class="bg-[#eef2f7] font-semibold text-ink">
                        <td class="px-4 py-3" colspan="2">Total (aktif)</td>
                        <td class="px-3 py-3 text-right" :class="valid ? 'text-emerald-700' : 'text-rose-600'">
                            <span x-text="totalAktif.toFixed(2).replace(/\.?0+$/,'')"></span>%
                        </td>
                        <td colspan="2" class="px-3 py-3">
                            <span x-show="!valid" class="text-xs font-normal text-rose-600">harus 100%</span>
                            <span x-show="valid" class="text-xs font-normal text-emerald-700">✓ sudah 100%</span>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-4 flex items-center justify-between gap-3">
            <button type="button" @click="tambah()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-brand-300 bg-white px-4 py-2.5 text-sm font-medium text-brand-700 shadow-sm hover:bg-brand-50">
                <x-icon name="plus" class="w-4 h-4"/> Tambah Waktu Makan
            </button>

            <button type="submit" :disabled="!valid"
                    :class="valid ? 'bg-brand-600 hover:bg-brand-700' : 'bg-[#cbd5e1] cursor-not-allowed'"
                    class="inline-flex items-center gap-2 rounded-lg px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition">
                Simpan Perubahan
            </button>
        </div>

        <p class="mt-3 text-xs text-[#94a3b8]">Catatan: menonaktifkan waktu makan membuatnya tidak dipakai pada konsultasi baru, tetapi datanya tetap tersimpan. Waktu makan yang masih dipakai menu tidak dapat dihapus (nonaktifkan saja).</p>
    </form>
</div>

<script>
function pembagianMakan(initial){
    return {
        rows: initial.map((r, i) => ({ uid: 'e'+i, id: r.id, label: r.label, kode_prefix: r.kode_prefix, val: r.val, urutan: r.urutan, aktif: r.aktif, dipakai: r.dipakai })),
        deleted: [],
        _n: 0,
        get totalAktif(){ return this.rows.filter(r=>r.aktif).reduce((s,r)=> s + (parseFloat(r.val)||0), 0); },
        get valid(){ return Math.abs(this.totalAktif - 100) < 0.01; },
        tambah(){ this.rows.push({ uid:'n'+(this._n++), id:null, label:'', kode_prefix:'', val:0, urutan:this.rows.length+1, aktif:true, dipakai:false }); },
        hapus(i){ const r=this.rows[i]; if(r.id) this.deleted.push(r.id); this.rows.splice(i,1); },
    };
}
</script>
@endsection
