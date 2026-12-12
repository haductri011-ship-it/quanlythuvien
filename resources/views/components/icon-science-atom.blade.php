@props([
    'variant' => 'white', // 'white', 'dark', 'adaptive' (dark in light theme, white in dark theme)
    'class' => 'w-5 h-5 object-contain',
    'alt' => 'Biểu tượng khoa học',
])

@php
    $whiteSrc = asset('images/icons/science-flask-white.png') . '?v=3';
    $darkSrc = asset('images/icons/science-flask-dark.png') . '?v=3';
@endphp

@if ($variant === 'dark')
    <img src="{{ $darkSrc }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => $class]) }} />
@elseif ($variant === 'adaptive')
    <img src="{{ $darkSrc }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => $class . ' dark:hidden']) }} />
    <img src="{{ $whiteSrc }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => $class . ' hidden dark:block']) }} />
@else
    <img src="{{ $whiteSrc }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => $class]) }} />
@endif
