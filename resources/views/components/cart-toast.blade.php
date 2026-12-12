<!-- Global Toast Thông báo giỏ sách -->
<div x-show="$store.cart.toast.show" 
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 translate-y-3 sm:translate-y-0 sm:translate-x-4"
     x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0"
     x-transition:leave="transition ease-in duration-200"
     x-transition:leave-start="opacity-100 translate-y-0 sm:translate-x-0"
     x-transition:leave-end="opacity-0 translate-y-3 sm:translate-y-0 sm:translate-x-4"
     class="fixed bottom-5 right-5 sm:bottom-6 sm:right-6 z-50 max-w-sm w-full pointer-events-none" 
     style="display: none;">
    <div class="pointer-events-auto p-4 rounded-2xl shadow-xl border backdrop-blur-md flex items-center gap-3 transition-colors"
         :class="{
             'bg-slate-900/95 text-white border-slate-750 dark:bg-slate-800/95': $store.cart.toast.type === 'success',
             'bg-rose-950/90 text-white border-rose-800/80': $store.cart.toast.type === 'error',
             'bg-blue-950/90 text-white border-blue-800/80': $store.cart.toast.type === 'info'
         }">
        <div class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0"
             :class="{
                 'bg-emerald-500/20 text-emerald-400': $store.cart.toast.type === 'success',
                 'bg-rose-500/20 text-rose-400': $store.cart.toast.type === 'error',
                 'bg-blue-500/20 text-blue-400': $store.cart.toast.type === 'info'
             }">
            <template x-if="$store.cart.toast.type === 'success'">
                <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </template>
            <template x-if="$store.cart.toast.type === 'error'">
                <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </template>
            <template x-if="$store.cart.toast.type === 'info'">
                <svg class="w-4 h-4 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </template>
        </div>

        <div class="flex-1 text-xs sm:text-sm font-semibold leading-snug" x-text="$store.cart.toast.message"></div>

        <button type="button" 
                @click="$store.cart.toast.show = false" 
                class="text-slate-400 hover:text-white transition p-1 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
</div>
