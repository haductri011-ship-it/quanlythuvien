<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-slate-900 dark:bg-slate-100 border border-transparent rounded-xl font-bold text-xs text-white dark:text-slate-900 uppercase tracking-widest hover:bg-black dark:hover:bg-white focus:bg-black dark:focus:bg-white active:bg-black dark:active:bg-slate-200 focus:outline-none focus:ring-0 focus:ring-offset-0 shadow-sm transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
