@props([
    'variant' => 'white', // 'white', 'dark', 'adaptive' (dark in light theme, white in dark theme)
    'class' => 'w-5 h-5 object-contain',
    'alt' => 'Biểu tượng bách khoa toàn thư',
])

@php
    $whiteSrc = asset('images/icons/encyclopedia-books-white.png') . '?v=1';
    $darkSrc = asset('images/icons/encyclopedia-books-dark.png') . '?v=1';
@endphp

@if ($variant === 'dark')
    <img src="{{ $darkSrc }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => $class]) }} />
@elseif ($variant === 'adaptive')
    <img src="{{ $darkSrc }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => $class . ' dark:hidden']) }} />
    <img src="{{ $whiteSrc }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => $class . ' hidden dark:block']) }} />
@else
    <img src="{{ $whiteSrc }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => $class]) }} />
@endif
