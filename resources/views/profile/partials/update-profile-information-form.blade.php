<section>
    <header class="flex items-center gap-3 pb-5 border-b border-slate-100 dark:border-slate-800">
        <div class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
        </div>
        <div>
            <h2 class="text-lg font-extrabold text-slate-700 dark:text-white tracking-tight">
                Thông tin cá nhân (E-Reader Profile)
            </h2>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                Cập nhật thông tin độc giả và phương thức liên hệ nhận OTP / thông báo hệ thống.
            </p>
        </div>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <!-- Khối 2 cột: Mã độc giả & Họ tên -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <!-- 1. Mã độc giả (Reader ID) -->
            <div>
                <label for="reader_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                    Mã độc giả (Reader ID)
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                        <!-- Icon Thẻ độc giả -->
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                        </svg>
                    </div>
                    <input id="reader_id" 
                           type="text" 
                           value="GENZ-{{ str_pad($user->id, 5, '0', STR_PAD_LEFT) }}" 
                           disabled 
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-100/80 dark:bg-slate-800/80 text-slate-500 dark:text-slate-400 font-mono text-sm font-bold cursor-not-allowed select-none shadow-2xs">
                </div>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">Mã định danh cố định dùng để tra cứu mượn - trả sách.</p>
            </div>

            <!-- 2. Họ và tên (Icon Người ở đầu) -->
            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                    Họ và tên <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                        <!-- Icon Người -->
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                    </div>
                    <input id="name" 
                           name="name" 
                           type="text" 
                           value="{{ old('name', $user->name) }}" 
                           required 
                           autofocus 
                           autocomplete="name"
                           placeholder="Nhập họ và tên của bạn..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white text-sm font-semibold focus:outline-none focus:ring-0 focus:ring-offset-0 focus:border-amber-500 transition shadow-2xs">
                </div>
                <x-input-error class="mt-1" :messages="$errors->get('name')" />
            </div>
        </div>

        <!-- Khối 2 cột: Email & Số điện thoại -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <!-- 3. Địa chỉ Email (Icon Email ở đầu) -->
            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                    Địa chỉ Email <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                        <!-- Icon Email -->
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <input id="email" 
                           name="email" 
                           type="email" 
                           value="{{ old('email', $user->email) }}" 
                           required 
                           autocomplete="username"
                           placeholder="example@thuvien.vn"
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white text-sm font-semibold focus:outline-none focus:ring-0 focus:ring-offset-0 focus:border-amber-500 transition shadow-2xs">
                </div>
                <x-input-error class="mt-1" :messages="$errors->get('email')" />

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <div class="mt-2 text-xs text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 p-2.5 rounded-xl border border-amber-200/80 dark:border-amber-800/60">
                        <p class="font-medium">
                            Địa chỉ email chưa được xác thực.
                            <button form="send-verification" class="underline font-bold text-amber-800 dark:text-amber-300 hover:text-amber-900 cursor-pointer">
                                Gửi lại email xác thực
                            </button>
                        </p>

                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-1 font-bold text-emerald-600 dark:text-emerald-400">
                                Một liên kết xác minh mới đã được gửi tới email của bạn.
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            <!-- 4. Số điện thoại (Icon Điện thoại ở đầu - Dùng nhận OTP & thông báo hệ thống) -->
            <div>
                <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                    Số điện thoại (Nhận OTP / SMS)
                </label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400 dark:text-slate-500">
                        <!-- Icon Điện thoại -->
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                    </div>
                    <input id="phone" 
                           name="phone" 
                           type="tel" 
                           value="{{ old('phone', $user->phone) }}" 
                           placeholder="0912 345 678 (Nhận thông báo hạn trả sách)..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white text-sm font-semibold focus:outline-none focus:ring-0 focus:ring-offset-0 focus:border-amber-500 transition shadow-2xs">
                </div>
                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">Dùng để nhận OTP xác thực và tin nhắn nhắc hạn mượn/thuê sách.</p>
                <x-input-error class="mt-1" :messages="$errors->get('phone')" />
            </div>
        </div>

        <!-- Nút Lưu thay đổi -->
        <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center gap-4">
            <button type="submit" 
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:hover:bg-white dark:text-slate-900 font-bold text-sm shadow-sm hover:shadow transition active:scale-95 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>Lưu thông tin</span>
            </button>

            @if (session('status') === 'profile-updated')
                <div x-data="{ show: true }"
                     x-show="show"
                     x-transition
                     x-init="setTimeout(() => show = false, 3000)"
                     class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 px-3 py-1.5 rounded-full border border-emerald-200/80 dark:border-emerald-800/60">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Đã cập nhật hồ sơ thành công!</span>
                </div>
            @endif
        </div>
    </form>
</section>
