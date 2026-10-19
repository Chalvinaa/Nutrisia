@extends('layouts.kepalagizi')
@section('title', 'Pembagian Waktu Makan')

@php
    $aktif = $rows->where('aktif', true);
    $totalAktif = $aktif->sum('persentase');
    $fmt = fn($v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
@endphp

@section('content')
<div class="w-full">

    {{-- Header --}}
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="font-display italic text-[15px] text-accent-600">Parameter Gizi</p>
            <h2 class="font-display text-2xl font-semibold text-ink">Pembagian Waktu Makan</h2>
            <p class="text-sm text-[#64748b] mt-1 max-w-2xl">Pembagian persentase kebutuhan kalori harian untuk tiap waktu makan. Nilai ini dipakai sistem saat membagi kalori pada hasil konsultasi.</p>
        </div>
        <a href="{{ route('kepalagizi.pembagian-makan.edit') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg> Edit Data
        </a>
    </div>

    {{-- Notifikasi --}}
    @if (session('status'))
        <div class="mb-5 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            <x-icon name="check" class="w-4 h-4 shrink-0"/> {{ session('status') }}
        </div>
    @endif

    {{-- Ringkasan --}}
    <div class="mb-5 grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl border border-[#e2e8f0] shadow-sm bg-white p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-[#64748b]">Waktu Makan Aktif</p>
            <p class="mt-1 text-2xl font-bold text-ink">{{ $aktif->count() }} <span class="text-sm font-medium text-[#94a3b8]">dari {{ $rows->count() }}</span></p>
        </div>
        <div class="rounded-xl border border-[#e2e8f0] shadow-sm bg-white p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-[#64748b]">Total Persentase Aktif</p>
            <p class="mt-1 text-2xl font-bold {{ abs($totalAktif - 100) < 0.01 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $fmt($totalAktif) }}%</p>
        </div>
    </div>

    {{-- Tabel informasi (read-only) --}}
    <div class="w-full overflow-hidden rounded-xl border border-[#e2e8f0] shadow-sm bg-white">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-[#eef2f7] text-left text-[11px] font-semibold uppercase tracking-wide text-[#64748b]">
                    <th class="px-4 py-3 w-12">No</th>
                    <th class="px-4 py-3">Waktu Makan</th>
                    <th class="px-4 py-3 w-32 text-center">Prefiks Kode</th>
                    <th class="px-4 py-3 w-36 text-right">Persentase</th>
                    <th class="px-4 py-3 w-32 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-[#eef2f7]">
                @forelse($rows as $i => $r)
                    <tr class="{{ $r->aktif ? '' : 'bg-[#f8fafc] text-[#94a3b8]' }}">
                        <td class="px-4 py-3 text-[#94a3b8]">{{ $i + 1 }}</td>
                        <td class="px-4 py-3 font-medium {{ $r->aktif ? 'text-ink' : '' }}">{{ $r->label }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="rounded bg-[#eef2f7] px-2 py-0.5 text-[11px] font-semibold tracking-wide text-brand-700">{{ $r->kode_prefix }}</span>
                        </td>
                        <td class="px-4 py-3 text-right font-semibold {{ $r->aktif ? 'text-ink' : '' }}">{{ $fmt($r->persentase) }}%</td>
                        <td class="px-4 py-3 text-center">
                            @if($r->aktif)
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-700 border border-emerald-200">Aktif</span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-[#f1f5f9] px-2.5 py-1 text-[11px] font-semibold text-[#64748b] border border-[#e2e8f0]">Nonaktif</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-[#94a3b8]">Belum ada data waktu makan.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="bg-[#eef2f7] font-semibold text-ink">
                    <td class="px-4 py-3" colspan="3">Total (aktif)</td>
                    <td class="px-4 py-3 text-right {{ abs($totalAktif - 100) < 0.01 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $fmt($totalAktif) }}%</td>
                    <td colspan="1"></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <p class="mt-3 text-xs text-[#94a3b8]">Untuk menambah, mengubah, menonaktifkan, atau menghapus waktu makan, tekan tombol <b>Edit Data</b> di atas.</p>
</div>
@endsection
