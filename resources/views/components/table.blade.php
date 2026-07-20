@props(['head' => []])
<div class="bg-card border border-line rounded-xl overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full border-collapse text-[13.5px] min-w-[560px]">
      <thead>
        <tr class="text-left text-muted text-[11.5px] uppercase tracking-[0.06em] bg-[#f8f4ec]">
          @foreach($head as $h)<th class="px-5 py-3 font-medium">{{ $h }}</th>@endforeach
        </tr>
      </thead>
      <tbody>{{ $slot }}</tbody>
    </table>
  </div>
</div>
