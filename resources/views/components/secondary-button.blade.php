<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center px-4 py-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 rounded-xl font-bold text-xs text-slate-700 dark:text-slate-300 uppercase tracking-widest shadow-xs hover:bg-slate-100 dark:hover:bg-slate-700/80 focus:outline-none focus:ring-0 focus:ring-offset-0 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
