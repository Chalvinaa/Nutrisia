@php $steps = ['Perhitungan','Hasil MOORA','Simpan']; @endphp
<div class="flex items-center gap-3 mb-7 flex-wrap">
  @foreach($steps as $i => $s)
    @php $n=$i+1; $done=$n < $active; $cur=$n==$active; @endphp
    <div class="flex items-center gap-2 rounded-full px-4 py-2 text-[13px] border
      {{ $cur ? 'bg-inkdeep text-sbbright border-inkdeep' : ($done ? 'bg-okbg text-oktx border-okbg' : 'bg-card text-muted border-line') }}">
      <span class="w-5 h-5 grid place-items-center rounded-full text-[11px]
        {{ $cur ? 'bg-gold text-[#2f2415]' : ($done ? 'bg-oktx text-white' : 'bg-cardalt text-muted') }}">{{ $n }}</span>
      {{ $s }}
    </div>
    @if(!$loop->last)<span class="text-line">—</span>@endif
  @endforeach
</div>
