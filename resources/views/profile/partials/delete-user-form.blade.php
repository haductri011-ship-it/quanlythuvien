<section class="space-y-5">
    <header class="flex items-center gap-3 pb-5 border-b border-rose-200/80 dark:border-rose-900/60">
        <div class="w-10 h-10 rounded-2xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-extrabold text-rose-900 dark:text-rose-200 tracking-tight">
                Khu vực nguy hiểm (Danger Zone) — Xóa tài khoản
            </h2>
            <p class="text-xs sm:text-sm text-rose-700/80 dark:text-rose-300/80 mt-0.5">
                Thao tác này sẽ hủy bỏ vĩnh viễn tài khoản đọc sách và không thể khôi phục lại.
            </p>
        </div>
    </header>

    <!-- Hộp thông báo cảnh báo hậu quả -->
    <div class="p-4 rounded-2xl bg-rose-100/60 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 text-xs sm:text-sm text-rose-800 dark:text-rose-300 leading-relaxed flex items-start gap-3">
        <svg class="w-5 h-5 text-rose-500 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <div>
            <span class="font-bold">Lưu ý quan trọng:</span> Một khi tài khoản của bạn bị xóa, toàn bộ thông tin cá nhân, lịch sử đọc sách, thẻ thành viên và các dữ liệu liên quan sẽ bị xóa vĩnh viễn khỏi máy chủ. Vui lòng cân nhắc kỹ trước khi tiếp tục.
        </div>
    </div>

    <!-- Nút Mở Modal Xác Nhận Xóa -->
    <div class="pt-2">
        <button type="button"
                x-data=""
                x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm shadow-md shadow-rose-600/20 hover:shadow-lg transition active:scale-95 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
            </svg>
            <span>Xóa tài khoản vĩnh viễn</span>
        </button>
    </div>

    <!-- CUSTOM MODAL XÁC NHẬN MẬT KHẨU TRƯỚC KHI XÓA TÀI KHOẢN -->
    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 sm:p-8" x-data="{ showModalPassword: false }">
            @csrf
            @method('delete')

            <!-- Modal Header với Icon Cảnh Báo -->
            <div class="flex items-center gap-3 mb-4">
                <div class="w-12 h-12 rounded-2xl bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-lg font-extrabold text-slate-700 dark:text-white tracking-tight">
                        Xác nhận xóa tài khoản vĩnh viễn
                    </h2>
                    <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-0.5">
                        Cảnh báo: Hành động này không thể hoàn tác!
                    </p>
                </div>
            </div>

            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed mb-6">
                Tất cả dữ liệu sách, thẻ đọc và thông tin cá nhân của bạn sẽ bị gỡ bỏ vĩnh viễn khỏi hệ thống. Vui lòng nhập mật khẩu tài khoản của bạn bên dưới để xác nhận thao tác này.
            </p>

            <!-- Ô nhập mật khẩu xác nhận (kèm Eye icon toggle) -->
            <div class="mb-6">
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                    Mật khẩu xác nhận <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>

                    <input id="password"
                           name="password"
                           :type="showModalPassword ? 'text' : 'password'"
                           placeholder="Nhập mật khẩu của bạn để xác nhận..."
                           class="w-full pl-10 pr-11 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white text-sm font-semibold focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition shadow-2xs">

                    <!-- Nút Icon Ẩn/Hiện Mật khẩu -->
                    <button type="button" 
                            @click="showModalPassword = !showModalPassword" 
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer transition focus:outline-none"
                            :title="showModalPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu'">
                        <svg x-show="!showModalPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg x-show="showModalPassword" class="w-4 h-4 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                        </svg>
                    </button>
                </div>

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <!-- Footer Modal với 2 nút hành động: Hủy & Xác nhận xóa -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                <button type="button" 
                        x-on:click="$dispatch('close')"
                        class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-750 text-slate-700 dark:text-slate-300 font-bold text-sm transition cursor-pointer active:scale-95">
                    Hủy bỏ
                </button>

                <button type="submit" 
                        class="px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm shadow-md shadow-rose-600/25 hover:shadow-lg transition cursor-pointer active:scale-95 flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Xác nhận xóa tài khoản</span>
                </button>
            </div>
        </form>
    </x-modal>
</section>
