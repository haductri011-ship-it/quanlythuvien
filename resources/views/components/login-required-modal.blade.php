<!-- ================= GLOBAL MODAL: YÊU CẦU ĐĂNG NHẬP KHI THÊM GIỎ / THUÊ / MƯỢN SÁCH ================= -->
<div x-show="$store.authModal.open" 
     x-cloak 
     style="display: none;" 
     class="fixed inset-0 z-50 flex items-center justify-center p-4"
     @keydown.escape.window="$store.authModal.close()"
     role="dialog" 
     aria-modal="true"
     aria-labelledby="login-required-modal-title">

    <!-- Backdrop nền mờ tối -->
    <div x-show="$store.authModal.open"
         x-transition:enter="transition-opacity ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="$store.authModal.close()"
         class="fixed inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity"></div>

    <!-- Modal Dialog Panel -->
    <div x-show="$store.authModal.open"
         x-transition:enter="transition ease-out duration-250 transform"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="relative bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto text-center p-6 sm:p-8 z-10">

        <!-- Nút đóng góc phải -->
        <button type="button" 
                @click="$store.authModal.close()" 
                class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 p-1.5 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                aria-label="Đóng popup">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        <!-- Icon Ổ khóa / Độc giả phát sáng -->
        <div class="mx-auto w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-amber-50 dark:bg-amber-950/60 text-amber-500 border border-amber-200/80 dark:border-amber-800/60 flex items-center justify-center shadow-lg shadow-amber-500/20 mb-5 relative group">
            <span class="absolute inset-0 rounded-full bg-amber-500/20 animate-ping opacity-50"></span>
            <svg class="w-8 h-8 sm:w-10 sm:h-10 text-amber-600 dark:text-amber-400 drop-shadow-sm transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>

        <!-- Tiêu đề & Thông báo đúng chuẩn yêu cầu -->
        <h3 class="text-xl sm:text-2xl font-black text-slate-700 dark:text-white tracking-tight" id="login-required-modal-title" x-text="$store.authModal.title">
            Yêu cầu đăng nhập
        </h3>
        
        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 mt-2.5 leading-relaxed font-medium" x-text="$store.authModal.message">
            Bạn cần có tài khoản Độc giả để thêm sách vào giỏ mượn hoặc đọc online.
        </p>

        <!-- Nút bấm: Nút chính 'Đăng nhập ngay' và Nút phụ 'Hủy / Để sau' -->
        <div class="mt-6 sm:mt-7 space-y-3">
            <a :href="$store.authModal.loginUrl" 
               class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl bg-gradient-to-r from-amber-500 via-amber-600 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-extrabold text-sm sm:text-base shadow-lg shadow-amber-500/25 transition-all duration-200 hover:scale-[1.02] active:scale-[0.98] cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
                </svg>
                <span>Đăng nhập ngay</span>
            </a>

            <button type="button" 
                    @click="$store.authModal.close()" 
                    class="w-full px-6 py-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 font-bold text-xs sm:text-sm transition cursor-pointer">
                Hủy / Để sau
            </button>
        </div>
    </div>
</div>
