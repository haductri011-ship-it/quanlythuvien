<!-- ================= GLOBAL MODAL: YÊU CẦU ĐĂNG NHẬP KHI THẢ TIM SÁCH YÊU THÍCH ================= -->
<div x-show="$store.favorites.authModalOpen" 
     x-cloak 
     style="display: none;" 
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     @keydown.escape.window="$store.favorites.closeAuthModal()"
     role="dialog" 
     aria-modal="true"
     aria-labelledby="favorite-auth-modal-title">

    <!-- Backdrop nền mờ tối -->
    <div x-show="$store.favorites.authModalOpen"
         x-transition:enter="transition-opacity ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="$store.favorites.closeAuthModal()"
         class="fixed inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity"></div>

    <!-- Modal Dialog Panel -->
    <div x-show="$store.favorites.authModalOpen"
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 translate-y-6 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="relative bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto text-center p-6 sm:p-8 z-10">

        <!-- Nút đóng góc phải -->
        <button type="button" 
                @click="$store.favorites.closeAuthModal()" 
                class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                aria-label="Đóng popup">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        <!-- Icon Trái tim yêu thích phát sáng nhẹ màu Rose/Đỏ -->
        <div class="mx-auto w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-rose-50 dark:bg-rose-950/60 text-rose-500 border border-rose-200/80 dark:border-rose-800/60 flex items-center justify-center shadow-lg shadow-rose-500/20 mb-5 relative group">
            <span class="absolute inset-0 rounded-full bg-rose-500/20 animate-ping opacity-60"></span>
            <svg class="w-8 h-8 sm:w-10 sm:h-10 fill-rose-500 text-rose-500 drop-shadow-sm transition-transform duration-200 group-hover:scale-110" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
            </svg>
        </div>

        <!-- Tiêu đề & Thông báo -->
        <h3 class="text-xl sm:text-2xl font-black text-slate-700 dark:text-white tracking-tight" id="favorite-auth-modal-title">
            Lưu sách yêu thích
        </h3>
        
        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 mt-2.5 leading-relaxed font-medium">
            Vui lòng đăng nhập để lưu sách vào danh sách yêu thích của bạn!
        </p>

        <!-- Cuốn sách đang thao tác (nếu có) -->
        <div x-show="$store.favorites.currentBookTitle" 
             style="display: none;" 
             class="mt-3.5 px-3.5 py-2 rounded-xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 text-xs text-slate-700 dark:text-slate-300 inline-flex items-center gap-2 max-w-full truncate shadow-inner">
            <span class="text-rose-500">📖</span>
            <span class="truncate font-semibold" x-text="$store.favorites.currentBookTitle"></span>
        </div>

        <!-- 2 Nút hành động: "Đăng nhập ngay" và "Để sau" -->
        <div class="mt-6 sm:mt-7 space-y-3">
            <a :href="window.authConfig?.loginUrl || '{{ route('login') }}'" 
               class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl bg-gradient-to-r from-rose-600 via-rose-500 to-pink-500 hover:from-rose-500 hover:to-pink-600 text-white font-extrabold text-sm sm:text-base shadow-lg shadow-rose-500/25 transition-all duration-200 hover:scale-[1.02] active:scale-[0.98] cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                </svg>
                <span>Đăng nhập ngay</span>
            </a>

            <button type="button" 
                    @click="$store.favorites.closeAuthModal()" 
                    class="w-full px-6 py-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 font-bold text-xs sm:text-sm transition cursor-pointer">
                Để sau
            </button>
        </div>
    </div>
</div>
