<x-guest-layout>
    <div x-data="{
        showPassword: false,
        email: '{{ old('email', '') }}',
        password: '',
        errorMessage: '',
        emailError: '',
        passwordError: '',
        fillDemo(demoEmail) {
            this.email = demoEmail;
            this.password = '';
            this.clearAllErrors();
            $nextTick(() => {
                const emailEl = document.getElementById('email');
                const passEl = document.getElementById('password');
                if (emailEl) emailEl.value = demoEmail;
                if (passEl) {
                    passEl.value = '';
                    passEl.focus();
                }
            });
        },
        clearAllErrors() {
            this.errorMessage = '';
            this.emailError = '';
            this.passwordError = '';
        },
        handleSubmit(e) {
            this.clearAllErrors();

            const trimmedEmail = (this.email || '').trim();
            const trimmedPass = (this.password || '').trim();

            if (!trimmedEmail && !trimmedPass) {
                e.preventDefault();
                this.errorMessage = 'Vui lòng nhập Email và Mật khẩu!';
                this.emailError = 'Vui lòng nhập địa chỉ email';
                this.passwordError = 'Vui lòng nhập mật khẩu';
                return false;
            }

            if (!trimmedEmail) {
                e.preventDefault();
                this.errorMessage = 'Vui lòng nhập địa chỉ Email của bạn!';
                this.emailError = 'Vui lòng nhập địa chỉ email';
                return false;
            }

            // Kiểm tra cấu trúc định dạng email cơ bản
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(trimmedEmail)) {
                e.preventDefault();
                this.errorMessage = 'Địa chỉ email không đúng định dạng!';
                this.emailError = 'Email không hợp lệ (Ví dụ: name@example.com)';
                return false;
            }

            if (!trimmedPass) {
                e.preventDefault();
                this.errorMessage = 'Vui lòng nhập Mật khẩu của bạn!';
                this.passwordError = 'Vui lòng nhập mật khẩu';
                return false;
            }

            return true;
        }
    }">
        <!-- Tiêu đề & Lời chào mở đầu (Gọn gàng vừa vặn trong màn hình) -->
        <div class="mb-3 text-center">
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-amber-500/10 dark:bg-amber-400/10 border border-amber-500/20 text-amber-700 dark:text-amber-300 text-[11px] font-bold mb-1">
                <span>Cổng Đăng Nhập Độc Giả</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white tracking-tight">Chào mừng trở lại!</h1>
            <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5">Đăng nhập để đọc sách trực tuyến và quản lý tủ sách cá nhân</p>
        </div>

        <!-- Session Status (Thông báo trạng thái) -->
        <x-auth-session-status class="mb-2 text-xs" :status="session('status')" />

        <!-- Dòng thông báo lỗi nhỏ gọn: Khi ấn vào ô nhập là biến mất ngay, không làm tràn trang -->
        <div x-show="errorMessage" 
             x-cloak 
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-1 scale-98"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-1 scale-98"
             class="mb-2.5 px-3 py-1.5 rounded-xl bg-amber-500/15 dark:bg-amber-500/20 border border-amber-500/35 dark:border-amber-400/35 text-amber-900 dark:text-amber-200 text-xs font-bold flex items-center justify-between gap-2 shadow-xs">
            <div class="flex items-center gap-1.5 min-w-0">
                <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span class="truncate leading-none" x-text="errorMessage"></span>
            </div>
            <button type="button" @click="clearAllErrors()" class="text-amber-700/70 dark:text-amber-300/70 hover:text-amber-950 dark:hover:text-white p-0.5 rounded transition cursor-pointer shrink-0" title="Đóng thông báo">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('login') }}" @submit="handleSubmit" novalidate class="space-y-3">
            @csrf

            @if (request()->filled('redirect') || session()->has('url.intended'))
                <input type="hidden" name="redirect" value="{{ request('redirect', session('url.intended')) }}">
            @endif

            <!-- Email Address -->
            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1">
                    Địa chỉ Email <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.206"/>
                        </svg>
                    </div>
                    <input id="email" 
                           class="block w-full pl-10 pr-4 py-2.5 rounded-2xl border bg-white/80 dark:bg-slate-800/60 text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none transition-all shadow-xs" 
                           :class="emailError ? 'border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500' : 'border-slate-300/80 dark:border-slate-700/80 focus:border-amber-500 dark:focus:border-amber-400 focus:ring-2 focus:ring-amber-500/10'"
                           type="email" 
                           name="email" 
                           x-model="email"
                           @focus="clearAllErrors()"
                           @click="clearAllErrors()"
                           @input="clearAllErrors()"
                           @keydown="clearAllErrors()"
                           value="{{ old('email') }}" 
                           placeholder="name@example.com"
                           autofocus 
                           autocomplete="username" />
                </div>
                <p x-show="emailError" x-cloak class="mt-1 text-[11px] font-bold text-rose-500 dark:text-rose-400 leading-tight" x-text="emailError"></p>
                <x-input-error :messages="$errors->get('email')" class="mt-1 text-xs" />
            </div>

            <!-- Password -->
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                        Mật khẩu <span class="text-rose-500">*</span>
                    </label>
                    @if (Route::has('password.request'))
                        <a class="text-xs font-medium text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 transition-colors" href="{{ route('password.request') }}">
                            Quên mật khẩu?
                        </a>
                    @endif
                </div>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <input id="password" 
                           class="block w-full pl-10 pr-11 py-2.5 rounded-2xl border bg-white/80 dark:bg-slate-800/60 text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none transition-all shadow-xs"
                           :class="passwordError ? 'border-rose-500 ring-2 ring-rose-500/20 focus:border-rose-500' : 'border-slate-300/80 dark:border-slate-700/80 focus:border-amber-500 dark:focus:border-amber-400 focus:ring-2 focus:ring-amber-500/10'"
                           :type="showPassword ? 'text' : 'password'"
                           name="password"
                           x-model="password"
                           @focus="clearAllErrors()"
                           @click="clearAllErrors()"
                           @input="clearAllErrors()"
                           @keydown="clearAllErrors()"
                           placeholder="••••••••"
                           autocomplete="current-password" />
                    <!-- Nút Ẩn / Hiện mật khẩu -->
                    <button type="button" 
                            @click="showPassword = !showPassword" 
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors cursor-pointer"
                            title="Ẩn / Hiện mật khẩu">
                        <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        <svg x-show="showPassword" style="display: none;" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                        </svg>
                    </button>
                </div>
                <p x-show="passwordError" x-cloak class="mt-1 text-[11px] font-bold text-rose-500 dark:text-rose-400 leading-tight" x-text="passwordError"></p>
                <x-input-error :messages="$errors->get('password')" class="mt-1 text-xs" />
            </div>

            <!-- Remember Me -->
            <div class="flex items-center justify-between pt-0.5">
                <label for="remember_me" class="inline-flex items-center cursor-pointer select-none group">
                    <input id="remember_me" 
                           type="checkbox" 
                           class="w-4 h-4 rounded-md border-slate-300 dark:border-slate-700 text-amber-500 focus:ring-amber-500/30 dark:bg-slate-800 transition-colors cursor-pointer" 
                           name="remember">
                    <span class="ms-2 text-xs text-slate-600 dark:text-slate-400 group-hover:text-slate-900 dark:group-hover:text-slate-200 transition-colors">
                        Ghi nhớ đăng nhập
                    </span>
                </label>
            </div>

            <!-- Submit Button (Nút Đăng Nhập chính) -->
            <div class="pt-0.5">
                <button type="submit" 
                        class="w-full py-3 rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-500 hover:from-amber-400 hover:to-orange-400 text-slate-950 font-black text-sm sm:text-base tracking-wide shadow-lg shadow-amber-500/25 hover:shadow-amber-500/40 hover:scale-[1.01] active:scale-[0.99] transition-all flex items-center justify-center gap-2 cursor-pointer border border-amber-300/80 group">
                    <span>ĐĂNG NHẬP NGAY</span>
                    <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>
            </div>
        </form>

        <!-- Chuyển sang Đăng ký: Chữ trắng/xám sáng, hover mới chuyển màu cam -->
        <div class="text-center mt-2.5 pt-2 border-t border-slate-200/80 dark:border-slate-800/80">
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Bạn chưa có tài khoản? 
                <a href="{{ route('register', request()->filled('redirect') ? ['redirect' => request('redirect')] : []) }}" class="font-bold text-slate-700 dark:text-slate-200 hover:text-amber-500 dark:hover:text-amber-400 transition-colors ml-1">
                    Đăng ký thành viên mới
                </a>
            </p>
        </div>

        <!-- Gợi ý tài khoản trải nghiệm hệ thống -->
        <div class="mt-2 pt-2 border-t border-dashed border-slate-200/80 dark:border-slate-800/80 flex items-center justify-center gap-2 text-xs">
            <span class="text-[11px] font-medium text-slate-400 dark:text-slate-500">Tài khoản trải nghiệm:</span>
            <button type="button" 
                    @click="fillDemo('admin@example.com')"
                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800/70 dark:hover:bg-slate-700/80 text-slate-700 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700/80 text-[11px] font-semibold hover:border-amber-500/40 dark:hover:border-amber-400/40 hover:text-amber-600 dark:hover:text-amber-400 transition-all cursor-pointer flex items-center gap-1"
                    title="Điền email Quản trị viên (Mật khẩu tự điền)">
                <span>Quản trị viên</span>
            </button>
            <button type="button" 
                    @click="fillDemo('user@example.com')"
                    class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-800/70 dark:hover:bg-slate-700/80 text-slate-700 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700/80 text-[11px] font-semibold hover:border-amber-500/40 dark:hover:border-amber-400/40 hover:text-amber-600 dark:hover:text-amber-400 transition-all cursor-pointer flex items-center gap-1"
                    title="Điền email Độc giả (Mật khẩu tự điền)">
                <span>Độc giả</span>
            </button>
        </div>
    </div>
</x-guest-layout>