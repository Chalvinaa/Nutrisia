@props(['padding' => 'p-6'])
<div {{ $attributes->merge(['class' => 'card-clinical '.$padding]) }}>
    {{ $slot }}
</div>
