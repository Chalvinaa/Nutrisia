{{--
    Kontrol halaman (pagination) untuk tabel berbasis Alpine.
    Membutuhkan variabel Alpine: page, perPage, result, totalPages, curPage, pageNumbers.
    Sisipkan lewat: @include('partials.pagination', ['label' => 'menu'])
--}}
@php $label = $label ?? 'data'; @endphp

<div class="flex flex-col gap-3 border-t border-[#eef2f7] px-5 py-3 sm:flex-row sm:items-center sm:justify-between no-print">
    <p class="text-sm text-[#64748b]">
        Menampilkan
        <span class="font-semibold text-ink" x-text="paged.length"></span>
        dari <span class="font-semibold text-ink" x-text="result.length"></span> {{ $label }}
        <span x-show="totalPages > 1" x-cloak>
            · Halaman <span x-text="curPage"></span>/<span x-text="totalPages"></span>
        </span>
    </p>

    <div class="flex items-center gap-1.5" x-show="totalPages > 1" x-cloak>
        {{-- Tampilkan lebih banyak per halaman --}}
        <select x-model.number="perPage" x-on:change="page = 1"
                class="mr-2 rounded-lg border border-[#e2e8f0] bg-[#f8fafc] px-2 py-1.5 text-xs text-ink focus:outline-none focus:border-accent-500">
            <option value="10">10 / halaman</option>
            <option value="25">25 / halaman</option>
            <option value="50">50 / halaman</option>
        </select>

        <button type="button" x-on:click="page = Math.max(1, curPage - 1)" :disabled="curPage <= 1"
                class="grid place-items-center w-8 h-8 rounded-lg border border-[#e2e8f0] text-ink/70 transition"
                :class="curPage <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:border-accent-400 hover:text-accent-700'"
                title="Sebelumnya">&lsaquo;</button>

        <template x-for="n in pageNumbers" :key="n">
            <button type="button" x-on:click="page = n" x-text="n"
                    class="w-8 h-8 rounded-lg border text-xs font-medium transition"
                    :class="n === curPage
                        ? 'bg-brand-900 text-white border-brand-900'
                        : 'border-[#e2e8f0] text-ink/70 hover:border-accent-400 hover:text-accent-700'"></button>
        </template>

        <button type="button" x-on:click="page = Math.min(totalPages, curPage + 1)" :disabled="curPage >= totalPages"
                class="grid place-items-center w-8 h-8 rounded-lg border border-[#e2e8f0] text-ink/70 transition"
                :class="curPage >= totalPages ? 'opacity-40 cursor-not-allowed' : 'hover:border-accent-400 hover:text-accent-700'"
                title="Berikutnya">&rsaquo;</button>
    </div>
</div>
