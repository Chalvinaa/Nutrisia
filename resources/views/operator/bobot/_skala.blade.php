<div class="rounded-lg border border-[#e2e8f0] bg-[#f8fafc] p-4 mb-5">
    <p class="text-[12px] font-semibold text-ink mb-2.5">Keterangan Skala Tingkat Kepentingan (1–10)</p>
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 text-[12px]">
        @foreach([['1 – 2','Tidak penting'],['3 – 4','Kurang penting'],['5 – 6','Cukup penting'],['7 – 8','Penting'],['9 – 10','Sangat penting']] as [$rentang,$arti])
            <div class="rounded-md bg-[#ffffff] border border-[#e2e8f0] px-3 py-2">
                <p class="font-semibold text-ink">{{ $rentang }}</p>
                <p class="text-[#64748b]">{{ $arti }}</p>
            </div>
        @endforeach
    </div>
    <p class="mt-2.5 text-[11.5px] text-[#64748b]">Isikan tingkat kepentingan tiap kriteria (1–10). Sistem akan menghitung bobot secara otomatis melalui normalisasi (total bobot = 100%).</p>
</div>
