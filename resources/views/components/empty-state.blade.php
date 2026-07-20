@props(['message' => 'Belum ada data.'])
<div class="text-center py-14">
  <div class="text-[14px] text-muted mb-4">{{ $message }}</div>
  @isset($action){{ $action }}@endisset
</div>
