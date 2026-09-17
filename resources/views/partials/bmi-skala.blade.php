@php
    $bmiVal = (float) ($bmi ?? 0);
    $minB = 15; $maxB = 35; $spanB = $maxB - $minB;
    $posB = max(0, min(100, ($bmiVal - $minB) / $spanB * 100));
    $segsB = [
        ['Kurang',   '< 18,5',      15, 18.5, '#e0a92e'],
        ['Normal',   '18,5 – 22,9', 18.5, 23, '#3f9b57'],
        ['Berlebih', '23,0 – 24,9', 23, 25,   '#e0812b'],
        ['Obesitas', '≥ 25,0',      25, 35,   '#d15b5b'],
    ];
    $katB = $bmiVal < 18.5 ? 'Kurang' : ($bmiVal < 23 ? 'Normal' : ($bmiVal < 25 ? 'Berlebih' : 'Obesitas'));
@endphp
<div class="rounded-xl bg-[#ffffff] border border-[#e2e8f0] shadow-sm p-5">
    <div class="flex items-center justify-between mb-1">
        <h4 class="font-display text-lg font-semibold text-ink">Skala BMI</h4>
        <span class="text-sm text-[#64748b]">BMI pasien: <b class="text-ink">{{ number_format($bmiVal, 2, ',', '.') }}</b> · <span class="font-medium">{{ $katB }}</span></span>
    </div>
    <div class="relative pt-6 pb-1">
        {{-- penunjuk posisi BMI --}}
        <div class="absolute top-0 -translate-x-1/2 text-center" style="left: {{ round($posB,1) }}%;">
            <div class="text-[11px] font-semibold text-ink leading-none">{{ number_format($bmiVal, 1, ',', '.') }}</div>
            <div class="mx-auto mt-0.5" style="width:0;height:0;border-left:5px solid transparent;border-right:5px solid transparent;border-top:7px solid #111827;"></div>
        </div>
        {{-- bar bersegmen --}}
        <div class="flex h-3.5 rounded-full overflow-hidden border border-[#e2e8f0]">
            @foreach($segsB as [$nm,$rg,$a,$b,$c])
                <div style="width: {{ round(($b-$a)/$spanB*100,3) }}%; background: {{ $c }};"></div>
            @endforeach
        </div>
    </div>
    {{-- label rentang tiap kategori --}}
    <div class="flex mt-1.5 text-[10.5px]">
        @foreach($segsB as [$nm,$rg,$a,$b,$c])
            <div style="width: {{ round(($b-$a)/$spanB*100,3) }}%;" class="text-center leading-tight {{ $katB===$nm ? 'font-bold text-ink' : 'text-[#64748b]' }}">
                <div>{{ $nm }}</div>
                <div class="text-[9.5px]">{{ $rg }}</div>
            </div>
        @endforeach
    </div>
    <p class="mt-2 text-[11px] text-[#94a3b8]">Klasifikasi IMT dewasa Asia-Pasifik (kg/m²).</p>
</div>
