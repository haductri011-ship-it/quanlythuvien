@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-slate-300 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 focus:outline-none focus:ring-0 focus:ring-offset-0 focus:border-slate-800 dark:focus:border-slate-400 rounded-xl shadow-xs text-sm']) }}>
