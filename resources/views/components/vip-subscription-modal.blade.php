<!-- ================= GLOBAL MODAL: BẢNG GIÁ ĐĂNG KÝ GÓI ĐỌC SÁCH ONLINE (VIP SUBSCRIPTION MODAL) ================= -->
@php
    $modalUser = Auth::user();
    $isYearlyVip = $modalUser ? $modalUser->hasActiveYearlySubscription() : false;
    $isMonthlyVip = $modalUser ? $modalUser->hasActiveMonthlySubscription() : false;
    $isSixMonthsVip = $modalUser ? $modalUser->hasActiveSixMonthsSubscription() : false;
    $hasActiveSubscription = $modalUser ? $modalUser->hasActiveSubscription() : false;
    $defaultPlan = $isMonthlyVip ? 'six_months' : 'yearly';
@endphp

<div x-data="{ 
        isOpen: false, 
        selectedPlan: '{{ $defaultPlan }}',
        open(plan = '{{ $defaultPlan }}') {
            this.selectedPlan = plan;
            this.isOpen = true;
            document.body.classList.add('overflow-hidden');
        },
        close() {
            this.isOpen = false;
            document.body.classList.remove('overflow-hidden');
            if (window.cleanupAllModalsAndBackdrops) {
                window.cleanupAllModalsAndBackdrops();
            }
        }
    }"
    @open-vip-modal.window="open($event.detail?.plan || '{{ $defaultPlan }}')"
    @keydown.escape.window="close()"
    x-show="isOpen" 
    x-cloak 
    class="fixed inset-0 z-50 flex items-center justify-center p-4" 
    aria-labelledby="vip-modal-title" 
    role="dialog" 
    aria-modal="true"
    style="display: none;">

    <!-- Backdrop -->
    <div x-show="isOpen" 
         x-transition:enter="ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="close()" 
         class="fixed inset-0 bg-slate-950/75 backdrop-blur-xs transition-opacity"></div>

    <!-- Panel Content -->
    <div x-show="isOpen" 
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 translate-y-6 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="relative z-10 w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-left shadow-2xl transition-all p-6 sm:p-8">
            
            <!-- Header Modal -->
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <div>
                        <h3 class="text-lg font-black text-slate-700 dark:text-white" id="vip-modal-title">
                            @if ($isYearlyVip)
                                Bạn đã là thành viên VIP
                            @elseif ($isMonthlyVip || $isSixMonthsVip)
                                Nâng Cấp Gói VIP Thành Viên
                            @else
                                Bảng Giá Đăng Ký & Nâng Cấp VIP
                            @endif
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            @if ($isYearlyVip)
                                Gói 1 Năm cao cấp nhất • Toàn quyền đọc sách không giới hạn
                            @else
                                Cộng điểm EXP trực tiếp vào tài khoản để kích hoạt cấp bậc VIP tương ứng.
                            @endif
                        </p>
                    </div>
                </div>
                <button type="button" @click="close()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition cursor-pointer p-1 rounded-xl">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            @auth
            @if ($isYearlyVip)
                <!-- ================= 1. ĐÃ MUA GÓI 1 NĂM: CHỈ HIỂN THỊ "BẠN ĐÃ LÀ THÀNH VIÊN VIP" ================= -->
                <div class="mt-6 space-y-6 text-center py-2 animate-fade-in">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider bg-gradient-to-r from-cyan-500 to-blue-600 text-white shadow-xs mb-2">
                            <span>MAX VIP • HẠNG KIM CƯƠNG</span>
                        </div>
                        <h3 class="text-2xl font-black text-slate-800 dark:text-white">
                            Bạn đã là thành viên VIP
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1.5 max-w-md mx-auto">
                            Tài khoản của bạn đã mua <strong class="text-slate-800 dark:text-white">Gói VIP 1 Năm</strong> — gói hội viên cao cấp nhất với toàn bộ đặc quyền đọc và mượn sách. Bạn không cần phải mua thêm gói nào nữa!
                        </p>
                    </div>

                    <!-- Hộp thông tin chi tiết -->
                    <div class="p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80 text-left space-y-3.5 max-w-md mx-auto">
                        <div class="flex items-center justify-between text-xs pb-3 border-b border-slate-200/70 dark:border-slate-700/70">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Gói đang sử dụng:</span>
                            <span class="font-extrabold text-slate-800 dark:text-white flex items-center gap-1.5">
                                Gói 1 Năm (Toàn diện)
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs pb-3 border-b border-slate-200/70 dark:border-slate-700/70">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Thời hạn sử dụng:</span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400 font-mono">
                                Đến ngày {{ $modalUser->subscription_expires_at?->format('d/m/Y') }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-slate-500 dark:text-slate-400 font-medium">Cấp bậc tích lũy:</span>
                            <span class="font-bold text-cyan-600 dark:text-cyan-400 flex items-center gap-1">
                                <span>Hạng Kim Cương</span>
                                <span class="text-slate-400 font-normal">({{ number_format($modalUser->subscription_exp ?? 200000, 0, ',', '.') }} EXP)</span>
                            </span>
                        </div>
                    </div>

                    <!-- Khung thông báo xác nhận không cần mua nữa -->
                    <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-xs font-semibold max-w-md mx-auto flex items-center justify-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                        <span>Bạn đã là thành viên VIP, không cần phải mua thêm gói nào nữa!</span>
                    </div>

                    <!-- Nút thao tác -->
                    <div class="flex items-center justify-center gap-3 pt-2">
                        <button type="button" @click="close()" class="px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                            Đóng cửa sổ
                        </button>
                        <a href="{{ route('products.index') }}" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 hover:from-amber-400 hover:to-orange-400 text-slate-950 font-black text-xs shadow-md shadow-amber-500/25 transition">
                            Khám phá kho sách ngay
                        </a>
                    </div>
                </div>

            @else
                <!-- ================= 2. TRƯỜNG HỢP MUA MỚI HOẶC NÂNG CẤP (CHO GÓI 1 THÁNG / 6 THÁNG / CHƯA CÓ GÓI) ================= -->
                <form method="POST" action="{{ route('profile.subscription') }}" class="mt-6 space-y-6">
                    @csrf
                    <input type="hidden" name="plan" :value="selectedPlan">

                    @if ($isMonthlyVip)
                        <!-- Thông báo đang dùng Gói 1 Tháng -->
                        <div class="p-4 rounded-2xl bg-gradient-to-r from-amber-50 via-white to-amber-50/50 dark:from-amber-950/30 dark:via-slate-850 dark:to-amber-950/20 border border-amber-300/80 dark:border-amber-700/80 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div>
                                    <div class="text-xs font-extrabold text-slate-800 dark:text-white">
                                        Bạn đang sử dụng: <strong class="text-amber-600 dark:text-amber-400">Gói 1 Tháng</strong>
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        Hạn sử dụng: đến ngày <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ $modalUser->subscription_expires_at?->format('d/m/Y') }}</span>
                                    </div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-amber-500 text-slate-950 shadow-2xs">
                                Gói hiện tại
                            </span>
                        </div>
                    @elseif ($isSixMonthsVip)
                        <!-- Thông báo đang dùng Gói 6 Tháng -->
                        <div class="p-4 rounded-2xl bg-gradient-to-r from-amber-50 via-white to-amber-50/50 dark:from-amber-950/30 dark:via-slate-850 dark:to-amber-950/20 border border-amber-300/80 dark:border-amber-700/80 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div>
                                    <div class="text-xs font-extrabold text-slate-800 dark:text-white">
                                        Bạn đang sử dụng: <strong class="text-amber-600 dark:text-amber-400">Gói 6 Tháng</strong>
                                    </div>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                        Hạn sử dụng: đến ngày <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ $modalUser->subscription_expires_at?->format('d/m/Y') }}</span>
                                    </div>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase bg-amber-500 text-slate-950 shadow-2xs">
                                Gói hiện tại
                            </span>
                        </div>
                    @endif

                    <!-- Danh sách lựa chọn gói -->
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 block">
                                @if ($isMonthlyVip || $isSixMonthsVip)
                                    Chọn gói để nâng cấp (Cộng dồn thêm hạn):
                                @else
                                    Chọn gói đọc sách mong muốn:
                                @endif
                            </label>
                        </div>

                        @unless ($isMonthlyVip || $isSixMonthsVip)
                        <!-- Gói 1 Tháng (Chỉ hiện khi chưa có gói) -->
                        <div @click="selectedPlan = 'monthly'" 
                             :class="selectedPlan === 'monthly' ? 'border-amber-500 bg-amber-50/50 dark:bg-amber-950/20 ring-2 ring-amber-400/40 shadow-xs' : 'border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40'" 
                             class="p-4 rounded-2xl border cursor-pointer transition-all flex items-center justify-between gap-3 group hover:border-amber-400">
                            <div class="flex items-center gap-3">
                                <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0" :class="selectedPlan === 'monthly' ? 'border-amber-500 bg-amber-500' : 'border-slate-300 dark:border-slate-600'">
                                    <div x-show="selectedPlan === 'monthly'" class="w-2 h-2 rounded-full bg-white"></div>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-extrabold text-slate-700 dark:text-white">Gói 1 Tháng</span>
                                        <span class="text-[11px] font-bold text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-950/60 px-2 py-0.5 rounded-full border border-amber-300/60 dark:border-amber-800/60">
                                            +29.000 EXP &rarr; Lên Hạng Bạc
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Trải nghiệm 30 ngày đọc online không giới hạn</p>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-mono text-base font-black text-slate-700 dark:text-white">29.000 đ</span>
                            </div>
                        </div>
                        @endunless

                        @unless ($isSixMonthsVip)
                        <!-- Gói 6 Tháng (Hiện cho người chưa có gói hoặc đang có gói 1 tháng để nâng cấp) -->
                        <div @click="selectedPlan = 'six_months'" 
                             :class="selectedPlan === 'six_months' ? 'border-amber-500 bg-amber-50/50 dark:bg-amber-950/20 ring-2 ring-amber-400/40 shadow-xs' : 'border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40'" 
                             class="p-4 rounded-2xl border cursor-pointer transition-all flex items-center justify-between gap-3 group hover:border-amber-400">
                            <div class="flex items-center gap-3">
                                <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0" :class="selectedPlan === 'six_months' ? 'border-amber-500 bg-amber-500' : 'border-slate-300 dark:border-slate-600'">
                                    <div x-show="selectedPlan === 'six_months'" class="w-2 h-2 rounded-full bg-white"></div>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-extrabold text-slate-700 dark:text-white">
                                            {{ $isMonthlyVip ? 'Nâng cấp lên Gói 6 Tháng' : 'Gói 6 Tháng' }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-500 text-white shadow-2xs">Tiết kiệm 20%</span>
                                        <span class="text-[11px] font-bold text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-950/60 px-2 py-0.5 rounded-full border border-amber-300/60 dark:border-amber-800/60">
                                            +80.000 EXP &rarr; Lên Hạng Vàng
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        {{ $isMonthlyVip ? 'Cộng dồn thêm 6 tháng vào hạn hiện tại • Tiết kiệm 20%' : 'Tiết kiệm 20% chi phí (~23.000 đ/tháng)' }}
                                    </p>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-mono text-base font-black text-amber-600 dark:text-amber-400">139.000 đ</span>
                            </div>
                        </div>
                        @endunless

                        <!-- Gói 1 Năm (Luôn hiển thị cho người chưa có gói hoặc muốn nâng cấp lên gói cao nhất) -->
                        <div @click="selectedPlan = 'yearly'" 
                             :class="selectedPlan === 'yearly' ? 'border-amber-500 bg-gradient-to-r from-amber-50/80 via-white to-cyan-50/50 dark:from-slate-800 dark:via-slate-850 dark:to-cyan-950/30 ring-2 ring-amber-400/50 shadow-md' : 'border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40'" 
                             class="p-4 rounded-2xl border-2 cursor-pointer transition-all flex items-center justify-between gap-3 group hover:border-amber-400 relative overflow-hidden">
                            <div class="flex items-center gap-3">
                                <div class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0" :class="selectedPlan === 'yearly' ? 'border-amber-500 bg-amber-500' : 'border-slate-300 dark:border-slate-600'">
                                    <div x-show="selectedPlan === 'yearly'" class="w-2 h-2 rounded-full bg-white"></div>
                                </div>
                                <div>
                                    <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                                        <span class="text-sm font-extrabold text-slate-700 dark:text-white">
                                            {{ ($isMonthlyVip || $isSixMonthsVip) ? 'Nâng cấp lên Gói 1 Năm' : 'Gói 1 Năm' }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-gradient-to-r from-amber-500 to-rose-500 text-white shadow-2xs">
                                            Tiết kiệm 31% - Khuyên dùng
                                        </span>
                                    </div>
                                    <div class="mt-1">
                                        <span class="text-[11px] font-black text-cyan-600 dark:text-cyan-300 bg-cyan-100 dark:bg-cyan-950/60 px-2 py-0.5 rounded-full border border-cyan-300/60 dark:border-cyan-800/60">
                                            {{ ($isMonthlyVip || $isSixMonthsVip) ? 'Cộng dồn thêm 12 tháng • ' : '' }}+200.000 EXP &rarr; Lên Hạng Kim Cương (MAX VIP)
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-mono text-lg font-black text-transparent bg-clip-text bg-gradient-to-r from-amber-500 to-rose-500">239.000 đ</span>
                            </div>
                        </div>
                    </div>

                    <!-- Phương thức thanh toán & Quyền lợi -->
                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80 flex items-center justify-between text-xs">
                        <span class="text-slate-500 dark:text-slate-400 font-medium">Quyền lợi:</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            {{ ($isMonthlyVip || $isSixMonthsVip) ? 'Cộng dồn thêm thời hạn & thăng hạng VIP tức thì' : 'Cộng EXP & kích hoạt cấp VIP ngay lập tức' }}
                        </span>
                    </div>

                    <!-- Nút thao tác -->
                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button type="button" @click="close()" class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                            Hủy bỏ
                        </button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-amber-500 via-orange-500 to-amber-600 hover:from-amber-400 hover:to-orange-400 text-slate-950 font-black text-xs shadow-md shadow-amber-500/25 hover:scale-105 active:scale-95 transition cursor-pointer border border-amber-300/80">
                            {{ ($isMonthlyVip || $isSixMonthsVip) ? 'Xác nhận Nâng cấp VIP' : 'Xác nhận Thanh toán & Kích hoạt VIP' }}
                        </button>
                    </div>
                </form>
            @endif
            @else
            <!-- Dành cho Khách chưa đăng nhập -->
            <div class="mt-6 space-y-5 text-center py-4">
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    Vui lòng đăng nhập hoặc tạo tài khoản để đăng ký gói đọc sách và nhận điểm thưởng EXP thăng hạng VIP.
                </p>
                <div class="flex items-center justify-center gap-3">
                    <a href="{{ route('login') }}" class="px-5 py-2.5 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-bold text-sm shadow-xs transition">
                        Đăng nhập
                    </a>
                    @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="px-5 py-2.5 rounded-xl bg-amber-500 text-slate-950 font-black text-sm shadow-xs transition">
                        Đăng ký tài khoản
                    </a>
                    @endif
                </div>
            </div>
            @endauth

        </div>
</div>
