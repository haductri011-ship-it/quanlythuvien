@props(['active'])

@php
$classes = ($active ?? false)
            ? 'nav-item-link inline-flex items-center whitespace-nowrap shrink-0 px-2 py-1 text-xs xl:text-sm font-bold leading-5 text-slate-700 dark:text-white focus:outline-none transition-colors duration-200 cursor-pointer relative'
            : 'nav-item-link inline-flex items-center whitespace-nowrap shrink-0 px-2 py-1 text-xs xl:text-sm font-medium leading-5 text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white focus:outline-none transition-colors duration-200 cursor-pointer relative';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}
   data-nav-active="{{ ($active ?? false) ? 'true' : 'false' }}"
   @mouseenter="typeof updateIndicator === 'function' && updateIndicator($el)"
   @focus="typeof updateIndicator === 'function' && updateIndicator($el)">
    {{ $slot }}
</a>
