@props(['size' => 'large'])
@once
    <link rel="stylesheet" href="{{ asset('css/brand-mark.css') }}">
@endonce
<span {{ $attributes->class(['brand-mark-3d', 'brand-mark-3d-'.($size === 'small' ? 'small' : 'large')]) }} aria-hidden="true">
    <span class="brand-mark-3d-body">
        <span class="brand-mark-3d-layer"></span>
        <span class="brand-mark-3d-layer"></span>
        <span class="brand-mark-3d-layer"></span>
        <span class="brand-mark-3d-layer"></span>
        <span class="brand-mark-3d-layer"></span>
        <img class="brand-mark-3d-face brand-mark-3d-face-back" src="{{ asset('afree-mark.svg') }}" alt="">
        <img class="brand-mark-3d-face brand-mark-3d-face-front" src="{{ asset('afree-mark.svg') }}" alt="">
    </span>
</span>
