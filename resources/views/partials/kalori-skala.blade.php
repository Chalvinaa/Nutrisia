@php
    $kalVal = (float) ($kalori ?? 0);
    $minK = 1300; $maxK = 2500; $spanK = $maxK - $minK;
    $posK = max(0, min(100, ($kalVal - $minK) / $spanK * 100));
    $ticks = [1300, 1500, 1700, 1900, 2100, 2300, 2500];
@endphp
<div class="rounded-xl bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
    <div class="flex items-center justify-between mb-1">
        <h4 class="font-display text-lg font-semibold text-ink">Skala Kebutuhan Kalori</h4>
        <span class="text-sm text-[#64748b]">Kebutuhan: <b class="text-ink">{{ number_format($kalVal, 0, ',', '.') }}</b> kkal/hari</span>
    </div>
    <div class="relative pt-6 pb-1">
        {{-- penunjuk posisi --}}
        <div class="absolute top-0 -translate-x-1/2 text-center" style="left: {{ round($posK,1) }}%;">
            <div class="text-[11px] font-semibold text-ink leading-none whitespace-nowrap">{{ number_format($kalVal, 0, ',', '.') }}</div>
            <div class="mx-auto mt-0.5" style="width:0;height:0;border-left:5px solid transparent;border-right:5px solid transparent;border-top:7px solid #111827;"></div>
        </div>
        {{-- bar + tick tingkat diet standar --}}
        <div class="relative h-3.5 rounded-full border border-[#e2e8f0]" style="background:#dbe4f5;">
            @foreach($ticks as $t)
                <div class="absolute top-0 bottom-0" style="left: {{ round(($t-$minK)/$spanK*100,3) }}%; width:1px; background:#9db2ce;"></div>
            @endforeach
        </div>
    </div>
    {{-- label tiap tingkat diet --}}
    <div class="relative mt-1" style="height:15px;">
        @foreach($ticks as $t)
            <span class="absolute -translate-x-1/2 text-[9px] text-[#64748b]" style="left: {{ round(($t-$minK)/$spanK*100,3) }}%;">{{ number_format($t, 0, ',', '.') }}</span>
        @endforeach
    </div>
    <p class="mt-2 text-[11px] text-[#94a3b8]">Rentang kebutuhan kalori diet DM: 1.300–2.500 kkal/hari (mengacu tingkatan diet standar PERKENI).</p>
</div>
