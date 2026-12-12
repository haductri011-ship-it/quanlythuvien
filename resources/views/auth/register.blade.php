<x-guest-layout>
    <div x-data="{
        showPassword: false,
        name: '{{ old('name', '') }}',
        email: '{{ old('email', '') }}',
        password: '',
        passwordConfirmation: '',
        errorMessage: '',
        nameError: '',
        emailError: '',
        passwordError: '',
        confirmationError: '',
        clearErrors(field) {
            if (field === 'name') this.nameError = '';
            if (field === 'email') this.emailError = '';
            if (field === 'password') this.passwordError = '';
            if (field === 'password_confirmation') this.confirmationError = '';
            if (!this.nameError && !this.emailError && !this.passwordError && !this.confirmationError) {
                this.errorMessage = '';
            }
        },
        handleSubmit(e) {
            this.errorMessage = '';
            this.nameError = '';
            this.emailError = '';
            this.passwordError = '';
            this.confirmationError = '';

            const trimmedName = (this.name || '').trim();
            const trimmedEmail = (this.email || '').trim();
            const trimmedPass = (this.password || '').trim();
            const trimmedConfirm = (this.passwordConfirmation || '').trim();

            if (!trimmedName && !trimmedEmail && !trimmedPass) {
                e.preventDefault();
                this.errorMessage = 'Vui lòng điền đầy đủ các thông tin đăng ký bắt buộc!';
                this.nameError = 'Vui lòng nhập họ và tên';
                this.emailError = 'Vui lòng nhập địa chỉ email';
                this.passwordError = 'Vui lòng nhập mật khẩu';
                $nextTick(() => document.getElementById('name')?.focus());
                return false;
            }

            if (!trimmedName) {
                e.preventDefault();
                this.errorMessage = 'Vui lòng nhập họ và tên của bạn!';
                this.nameError = 'Vui lòng nhập họ và tên';
                $nextTick(() => document.getElementById('name')?.focus());
                return false;
            }

            if (!trimmedEmail) {
                e.preventDefault();
                this.errorMessage = 'Vui lòng nhập địa chỉ email của bạn!';
                this.emailError = 'Vui lòng nhập địa chỉ email';
                $nextTick(() => document.getElementById('email')?.focus());
                return false;
            }

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(trimmedEmail)) {
                e.preventDefault();
                this.errorMessage = 'Địa chỉ email không đúng định dạng (Ví dụ: name@example.com)!';
                this.emailError = 'Địa chỉ email không đúng định dạng';
                $nextTick(() => document.getElementById('email')?.focus());
                return false;
            }

            if (!trimmedPass) {
                e.preventDefault();
                this.errorMessage = 'Vui lòng nhập mật khẩu của bạn!';
                this.passwordError = 'Vui lòng nhập mật khẩu';
                $nextTick(() => document.getElementById('password')?.focus());
                return false;
            }

            if (trimmedPass.length < 8) {
                e.preventDefault();
                this.errorMessage = 'Mật khẩu phải có độ dài tối thiểu từ 8 ký tự trở lên!';
                this.passwordError = 'Mật khẩu tối thiểu 8 ký tự';
                $nextTick(() => document.getElementById('password')?.focus());
                return false;
            }

            if (!trimmedConfirm) {
                e.preventDefault();
                this.errorMessage = 'Vui lòng nhập xác nhận lại mật khẩu!';
                this.confirmationError = 'Vui lòng xác nhận mật khẩu';
                $nextTick(() => document.getElementById('password_confirmation')?.focus());
                return false;
            }

            if (trimmedPass !== trimmedConfirm) {
                e.preventDefault();
                this.errorMessage = 'Mật khẩu xác nhận không trùng khớp với mật khẩu đã nhập!';
                this.confirmationError = 'Mật khẩu xác nhận không khớp';
                $nextTick(() => document.getElementById('password_confirmation')?.focus());
                return false;
            }

            return true;
        }
    }">
        <!-- Tiêu đề & Lời chào mở đầu -->
        <div class="mb-4 sm:mb-5 text-center">
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-500/10 dark:bg-amber-400/10 border border-amber-500/20 text-amber-700 dark:text-amber-300 text-xs font-bold mb-1.5">
                <span>Tạo Tài Khoản Độc Giả</span>
            </div>
            <h1 class="text-2xl sm:text-[26px] font-black text-slate-800 dark:text-white tracking-tight">Đăng ký thành viên</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">Đăng ký để mượn sách, đọc trực tuyến và tích lũy EXP</p>
        </div>

        <!-- Hộp thông báo lỗi nổi bật khi bấm Đăng ký mà chưa điền thông tin -->
        <div x-show="errorMessage" 
             x-cloak 
             x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="opacity-0 -translate-y-2 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
             class="mb-4 p-3.5 sm:p-4 rounded-2xl bg-amber-500/15 dark:bg-amber-500/20 border border-amber-500/40 dark:border-amber-400/40 text-amber-900 dark:text-amber-200 text-xs sm:text-sm flex items-start gap-3 shadow-md shadow-amber-500/10">
            <div class="w-7 h-7 rounded-xl bg-amber-500/20 text-amber-700 dark:text-amber-300 flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-black text-amber-950 dark:text-amber-100">Cần điền thông tin đăng ký</p>
                <p class="mt-0.5 font-medium leading-relaxed" x-text="errorMessage"></p>
            </div>
            <button type="button" @click="errorMessage = ''" class="text-amber-700 dark:text-amber-300 hover:text-amber-950 dark:hover:text-white p-1 rounded-lg transition cursor-pointer" title="Đóng thông báo">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('register') }}" @submit="handleSubmit" novalidate class="space-y-3.5 sm:space-y-4">
            @csrf

            @if (request()->filled('redirect') || session()->has('url.intended'))
                <input type="hidden" name="redirect" value="{{ request('redirect', session('url.intended')) }}">
            @endif

            <!-- Name -->
            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                    Họ và tên <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <input id="name" 
                           class="block w-full pl-10 pr-4 py-3 rounded-2xl border bg-white/80 dark:bg-slate-800/60 text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none transition-all shadow-xs" 
                           :class="nameError ? 'border-rose-500 ring-4 ring-rose-500/15 focus:border-rose-500' : 'border-slate-300/80 dark:border-slate-700/80 focus:border-amber-500 dark:focus:border-amber-400 focus:ring-4 focus:ring-amber-500/10'"
                           type="text" 
                           name="name" 
                           x-model="name"
                           @input="clearErrors('name')"
                           value="{{ old('name') }}" 
                           placeholder="Nguyễn Văn A"
                           autofocus 
                           autocomplete="name" />
                </div>
                <p x-show="nameError" x-cloak class="mt-1.5 text-xs font-bold text-rose-500 dark:text-rose-400 flex items-center gap-1.5" x-text="nameError"></p>
                <x-input-error :messages="$errors->get('name')" class="mt-1.5 text-xs" />
            </div>

            <!-- Email Address -->
            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                    Địa chỉ Email <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.206"/>
                        </svg>
                    </div>
                    <input id="email" 
                           class="block w-full pl-10 pr-4 py-3 rounded-2xl border bg-white/80 dark:bg-slate-800/60 text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none transition-all shadow-xs" 
                           :class="emailError ? 'border-rose-500 ring-4 ring-rose-500/15 focus:border-rose-500' : 'border-slate-300/80 dark:border-slate-700/80 focus:border-amber-500 dark:focus:border-amber-400 focus:ring-4 focus:ring-amber-500/10'"
                           type="email" 
                           name="email" 
                           x-model="email"
                           @input="clearErrors('email')"
                           value="{{ old('email') }}" 
                           placeholder="name@example.com"
                           autocomplete="username" />
                </div>
                <p x-show="emailError" x-cloak class="mt-1.5 text-xs font-bold text-rose-500 dark:text-rose-400 flex items-center gap-1.5" x-text="emailError"></p>
                <x-input-error :messages="$errors->get('email')" class="mt-1.5 text-xs" />
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                    Mật khẩu <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </div>
                    <input id="password" 
                           class="block w-full pl-10 pr-11 py-3 rounded-2xl border bg-white/80 dark:bg-slate-800/60 text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none transition-all shadow-xs"
                           :class="passwordError ? 'border-rose-500 ring-4 ring-rose-500/15 focus:border-rose-500' : 'border-slate-300/80 dark:border-slate-700/80 focus:border-amber-500 dark:focus:border-amber-400 focus:ring-4 focus:ring-amber-500/10'"
                           :type="showPassword ? 'text' : 'password'"
                           name="password"
                           x-model="password"
                           @input="clearErrors('password')"
                           placeholder="••••••••"
                           autocomplete="new-password" />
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
                <p x-show="passwordError" x-cloak class="mt-1.5 text-xs font-bold text-rose-500 dark:text-rose-400 flex items-center gap-1.5" x-text="passwordError"></p>
                <x-input-error :messages="$errors->get('password')" class="mt-1.5 text-xs" />
            </div>

            <!-- Confirm Password -->
            <div>
                <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300 mb-1.5">
                    Xác nhận mật khẩu <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </div>
                    <input id="password_confirmation" 
                           class="block w-full pl-10 pr-4 py-3 rounded-2xl border bg-white/80 dark:bg-slate-800/60 text-slate-800 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:outline-none transition-all shadow-xs"
                           :class="confirmationError ? 'border-rose-500 ring-4 ring-rose-500/15 focus:border-rose-500' : 'border-slate-300/80 dark:border-slate-700/80 focus:border-amber-500 dark:focus:border-amber-400 focus:ring-4 focus:ring-amber-500/10'"
                           :type="showPassword ? 'text' : 'password'"
                           name="password_confirmation" 
                           x-model="passwordConfirmation"
                           @input="clearErrors('password_confirmation')"
                           placeholder="••••••••"
                           autocomplete="new-password" />
                </div>
                <p x-show="confirmationError" x-cloak class="mt-1.5 text-xs font-bold text-rose-500 dark:text-rose-400 flex items-center gap-1.5" x-text="confirmationError"></p>
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5 text-xs" />
            </div>
            </div>

            <!-- Submit Button (Nút Đăng Ký chính) -->
            <div class="pt-1.5">
                <button type="submit" 
                        class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-500 hover:from-amber-400 hover:to-orange-400 text-slate-950 font-black text-sm sm:text-base tracking-wide shadow-lg shadow-amber-500/25 hover:shadow-amber-500/40 hover:scale-[1.01] active:scale-[0.99] transition-all flex items-center justify-center gap-2 cursor-pointer border border-amber-300/80 group">
                    <span>ĐĂNG KÝ THÀNH VIÊN</span>
                    <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>
            </div>
        </form>

        <!-- Chuyển sang Đăng nhập: Chữ trắng/xám sáng, hover sang màu cam -->
        <div class="text-center mt-4 pt-3.5 border-t border-slate-200/80 dark:border-slate-800/80">
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Đã là thành viên thư viện? 
                <a href="{{ route('login', request()->filled('redirect') ? ['redirect' => request('redirect')] : []) }}" class="font-bold text-slate-700 dark:text-slate-200 hover:text-amber-500 dark:hover:text-amber-400 transition-colors ml-1">
                    Đăng nhập tại đây
                </a>
            </p>
        </div>
    </div>
</x-guest-layout>