@props([
    'destination',
    'alt' => null,
    'class' => 'w-full h-48 object-cover',
    'sizes' => '(max-width: 768px) 100vw, 420px',
    'priority' => false,
])

@php
    $media = $destination->coverMedia();
    $altText = $alt ?? $destination->name;
@endphp

<picture>
    @if($media['webp_srcset'])
        <source type="image/webp" srcset="{{ $media['webp_srcset'] }}" sizes="{{ $sizes }}">
    @else
        <source type="image/webp" srcset="{{ $media['webp'] }}">
    @endif
    <img
        src="{{ $media['fallback'] }}"
        @if($media['fallback_srcset']) srcset="{{ $media['fallback_srcset'] }}" sizes="{{ $sizes }}" @endif
        alt="{{ $altText }}"
        width="{{ $media['width'] }}"
        height="{{ $media['height'] }}"
        decoding="async"
        @if($priority)
            fetchpriority="high"
        @else
            loading="lazy"
        @endif
        class="{{ $class }}"
    >
</picture>
