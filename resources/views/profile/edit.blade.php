<x-app-layout>
    @section('title', 'Hồ sơ cá nhân - THƯ VIỆN')

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <nav class="flex items-center gap-2 text-xs font-medium text-slate-400 mb-1" aria-label="Breadcrumb">
                    <a href="{{ route('dashboard') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors flex items-center gap-1">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Trang chủ</span>
                    </a>
                    <span>/</span>
                    <span class="text-slate-700 dark:text-slate-300 font-semibold">Hồ sơ cá nhân</span>
                </nav>
                <h2 class="font-extrabold text-2xl text-slate-700 dark:text-white tracking-tight">
                    Hồ sơ cá nhân & Thẻ độc giả
                </h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Quản lý thông tin tài khoản E-reader, thẻ thành viên đọc sách và cấu hình bảo mật.
                </p>
            </div>
            <div class="flex items-center gap-2 self-start sm:self-auto text-xs font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/60 dark:border-emerald-800/60 px-3.5 py-1.5 rounded-full shadow-xs">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span>Tài khoản đang hoạt động</span>
            </div>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        
        <!-- THÔNG BÁO FLASH KHI ĐĂNG KÝ GÓI THÀNH CÔNG -->
        @if (session('success_subscription'))
            <div x-data="{ show: true }" x-show="show" class="p-4 sm:p-5 rounded-3xl bg-gradient-to-r from-emerald-500/15 via-teal-500/10 to-cyan-500/15 border border-emerald-500/30 text-emerald-900 dark:text-emerald-200 shadow-sm flex items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-500 text-white flex items-center justify-center flex-shrink-0 shadow-md shadow-emerald-500/20">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-black text-slate-700 dark:text-white">
                            Đăng ký thành công {{ session('success_subscription')['plan_name'] }}!
                        </h4>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">
                            Bạn đã nhận ngay <strong class="text-amber-600 dark:text-amber-400 font-mono">+{{ session('success_subscription')['bonus_exp'] }} EXP</strong> và thăng cấp lên <strong class="text-emerald-700 dark:text-emerald-300">{{ session('success_subscription')['tier_target'] }}</strong>. Hạn sử dụng gói đến ngày <strong class="font-mono">{{ session('success_subscription')['expires_at'] }}</strong>.
                        </p>
                    </div>
                </div>
                <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        @if (session('info'))
            <div x-data="{ show: true }" x-show="show" class="p-4 sm:p-5 rounded-3xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200/80 dark:border-sky-800 text-sky-800 dark:text-sky-300 shadow-sm flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-sky-500 text-white flex items-center justify-center flex-shrink-0 shadow-md shadow-sky-500/20">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div class="font-semibold text-sm">{{ session('info') }}</div>
                </div>
                <button type="button" @click="show = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        <!-- BỐ CỤC 2 CỘT (RESPONSIVE LAYOUT) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            
            <!-- ================= CỘT TRÁI: AVATAR & THẺ THÀNH VIÊN ================= -->
            <div class="lg:col-span-5 xl:col-span-4 space-y-6">
                
                <!-- 1. CARD AVATAR & THÔNG TIN TỔNG QUAN -->
                <div x-data="{
                        avatarPreview: localStorage.getItem('user_avatar_{{ $user->id }}') || null,
                        handleFileSelect(event) {
                            const file = event.target.files[0];
                            if (!file) return;
                            if (file.size > 2 * 1024 * 1024) {
                                alert('Vui lòng chọn ảnh có dung lượng dưới 2MB!');
                                return;
                            }
                            const reader = new FileReader();
                            reader.onload = (e) => {
                                this.avatarPreview = e.target.result;
                                try {
                                    localStorage.setItem('user_avatar_{{ $user->id }}', e.target.result);
                                } catch (err) {}
                            };
                            reader.readAsDataURL(file);
                        },
                        removeAvatar() {
                            this.avatarPreview = null;
                            localStorage.removeItem('user_avatar_{{ $user->id }}');
                        }
                    }" 
                    class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-xs text-center transition-colors">
                    
                    <!-- Khung Avatar với Nút Tải / Đổi ảnh -->
                    <div class="relative inline-block mx-auto mb-4 group">
                        <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-full p-1 bg-gradient-to-tr from-amber-500 via-rose-500 to-indigo-500 shadow-lg shadow-amber-500/10 dark:shadow-rose-950/30">
                            <div class="w-full h-full rounded-full overflow-hidden bg-slate-100 dark:bg-slate-800 flex items-center justify-center border-2 border-white dark:border-slate-900">
                                <!-- Hiển thị ảnh xem trước nếu có -->
                                <template x-if="avatarPreview">
                                    <img :src="avatarPreview" alt="Avatar" class="w-full h-full object-cover">
                                </template>
                                <!-- Avatar mặc định với Chữ cái đầu tên người dùng -->
                                <template x-if="!avatarPreview">
                                    <div class="w-full h-full bg-gradient-to-br from-slate-800 to-slate-900 dark:from-slate-700 dark:to-slate-800 text-white font-black text-3xl sm:text-4xl flex items-center justify-center tracking-wider select-none">
                                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Nút bấm Chọn / Tải ảnh mới (Icon Máy ảnh) -->
                        <label for="avatar-upload-input" 
                               class="absolute bottom-1 right-1 w-9 h-9 rounded-full bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:hover:bg-white dark:text-slate-900 flex items-center justify-center shadow-md cursor-pointer hover:scale-110 active:scale-95 transition-all border-2 border-white dark:border-slate-900" 
                               title="Tải lên hoặc đổi ảnh đại diện mới">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </label>
                        <!-- Input file ẩn để kích hoạt chọn ảnh -->
                        <input type="file" id="avatar-upload-input" accept="image/*" @change="handleFileSelect($event)" class="hidden">
                    </div>

                    <!-- Tên và Email -->
                    <h3 class="text-lg font-extrabold text-slate-700 dark:text-white tracking-tight">
                        {{ $user->name }}
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">
                        {{ $user->email }}
                    </p>

                    <!-- Nút thao tác ảnh nhanh -->
                    <div class="mt-3 flex items-center justify-center gap-2">
                        <label for="avatar-upload-input" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 cursor-pointer transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Chọn ảnh mới</span>
                        </label>
                        <button type="button" x-show="avatarPreview" @click="removeAvatar()" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition cursor-pointer" title="Xóa ảnh tùy chỉnh">
                            <span>Đặt lại</span>
                        </button>
                    </div>
                </div>

                <!-- 2. THẺ THÀNH VIÊN ĐỘC GIẢ (E-READER MEMBERSHIP PASS) -->
                <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-950 text-white p-6 shadow-xl border border-slate-800 transition-all">
                    <!-- Họa tiết chìm và vòng sáng trang trí -->
                    <div class="absolute -right-12 -top-12 w-44 h-44 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="absolute -left-12 -bottom-12 w-44 h-44 bg-indigo-500/15 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="absolute inset-0 bg-[radial-gradient(#ffffff_1px,transparent_1px)] [background-size:16px_16px] opacity-[0.04] pointer-events-none"></div>

                    <div class="relative z-10 space-y-5">
                        <!-- Header thẻ: Logo & Chip mô phỏng -->
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <x-library-logo class="h-6 w-auto text-amber-400" />
                                <span class="font-black text-xs tracking-wider uppercase text-slate-200">THƯ VIỆN GENZ</span>
                            </div>
                            
                            <!-- Chip thẻ thành viên thông minh -->
                            <div class="w-8 h-6 rounded-md bg-gradient-to-tr from-amber-300 via-amber-200 to-amber-400 border border-amber-200/60 shadow-xs flex items-center justify-center opacity-90">
                                <div class="w-5 h-4 border border-amber-600/40 rounded-[2px] flex items-center justify-center">
                                    <div class="w-3 h-2 border border-amber-600/40 rounded-[1px]"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Badge gói đọc sách & Hạng VIP hiện tại -->
                        <div class="space-y-2">
                            <div class="text-[10px] font-bold tracking-widest text-slate-400 uppercase">
                                GÓI THÀNH VIÊN
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($user->role === 'admin')
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-500/20 text-amber-300 border border-amber-500/40 text-xs font-black tracking-wide shadow-xs">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                                        <span>Quản trị viên (Toàn quyền hệ thống)</span>
                                    </div>
                                @elseif ($user->hasActiveSubscription())
                                    <!-- Hiển thị tên gói + Ngày hết hạn chuẩn: ⭐ Gói Premium (Hạn: 05/10/2027) -->
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-amber-500/25 via-rose-500/20 to-indigo-500/25 text-amber-200 border border-amber-400/40 text-xs font-bold tracking-wide shadow-xs">
                                        <span class="text-amber-400">⭐</span>
                                        <span>Gói Premium</span>
                                        <span class="text-amber-300/90 font-mono text-[11px]">
                                            (Hạn: {{ $user->subscription_expires_at->format('d/m/Y') }})
                                        </span>
                                    </div>
                                @else
                                    <!-- Trạng thái chưa đăng ký gói -->
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-800/80 text-slate-300 border border-slate-700/80 text-xs font-bold tracking-wide shadow-xs">
                                        <span>Chưa đăng ký gói</span>
                                    </div>
                                @endif

                                @unless ($user->isAdmin())
                                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-xs font-bold text-amber-200 shadow-xs">
                                        <span class="font-extrabold text-amber-300">{{ $tierData['current_tier']['name'] }}</span>
                                        <span class="text-white/40">•</span>
                                        <span class="font-mono text-white">{{ number_format($tierData['current_exp'], 0, ',', '.') }} EXP</span>
                                    </div>
                                @endunless
                            </div>

                            @if ($user->role !== 'admin')
                                @php
                                    $isCardYearly = $user->hasActiveYearlySubscription();
                                    $isCardMonthly = $user->hasActiveMonthlySubscription();
                                    $isCardSixMonths = $user->hasActiveSixMonthsSubscription();
                                @endphp
                                <!-- Bổ sung nút bấm CTA nổi bật: "Bạn đã là thành viên VIP" / "Nâng cấp gói" / "Đăng ký / Gia hạn VIP" -->
                                <button type="button" 
                                        @click="$dispatch('open-vip-modal')" 
                                        onclick="window.dispatchEvent(new CustomEvent('open-vip-modal'))"
                                        class="w-full mt-1.5 inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl {{ $isCardYearly ? 'bg-gradient-to-r from-cyan-500 via-sky-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white border-cyan-300/80 shadow-cyan-500/25' : 'bg-gradient-to-r from-amber-400 via-orange-500 to-amber-500 hover:from-amber-300 hover:to-orange-400 text-slate-950 border-amber-300/80 shadow-amber-500/25' }} font-black text-xs shadow-md hover:scale-[1.02] active:scale-95 transition-all cursor-pointer border">
                                    <span>
                                        @if ($isCardYearly)
                                            Bạn đã là thành viên VIP
                                        @elseif ($isCardMonthly)
                                            Nâng cấp lên gói 6 tháng hoặc 1 năm
                                        @elseif ($isCardSixMonths)
                                            Nâng cấp lên gói 1 năm
                                        @else
                                            Đăng ký / Gia hạn VIP
                                        @endif
                                    </span>
                                </button>
                            @endif
                        </div>

                        <!-- Số thẻ / Mã độc giả dạng Dập nổi -->
                        <div class="pt-1">
                            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">MÃ ĐỘC GIẢ (READER ID)</div>
                            <div class="font-mono text-xl sm:text-2xl font-black tracking-widest text-slate-100 text-shadow-sm mt-0.5">
                                GENZ-{{ str_pad($user->id, 5, '0', STR_PAD_LEFT) }}
                            </div>
                        </div>

                        <!-- Footer thẻ: Tên chủ thẻ & Ngày kích hoạt -->
                        <div class="pt-3 border-t border-slate-800 flex items-center justify-between text-xs">
                            <div>
                                <span class="text-[10px] text-slate-400 uppercase block font-semibold">Chủ sở hữu</span>
                                <span class="font-bold text-slate-200 uppercase tracking-wider">{{ $user->name }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[10px] text-slate-400 uppercase block font-semibold">Ngày kích hoạt</span>
                                <span class="font-medium text-slate-300 font-mono">{{ $user->created_at?->format('d/m/Y') ?? date('d/m/Y') }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. THỐNG KÊ HOẠT ĐỘNG ĐỌC SÁCH NHANH -->
                <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-5 shadow-xs transition-colors">
                    <h4 class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider mb-3">
                        Hoạt động tại thư viện
                    </h4>
                    <div class="grid grid-cols-2 gap-3 text-center">
                        <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                            <span class="text-2xl font-black text-slate-700 dark:text-white">
                                {{ ($totalRentals ?? 0) + ($totalBorrowings ?? 0) }}
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400 block mt-0.5 font-medium">Cuốn đã thuê/mượn</span>
                        </div>
                        <div class="p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800">
                            <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400">
                                100%
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400 block mt-0.5 font-medium">Độ tin cậy bạn đọc</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- ================= CỘT PHẢI: CÁC KHỐI THÔNG TIN / CARDS ================= -->
            <div class="lg:col-span-7 xl:col-span-8 space-y-6">
                
                <!-- ================= CARD VIP: TIẾN TRÌNH THĂNG HẠNG HỘI VIÊN (EXP RANKING) ================= -->
                <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs relative overflow-hidden transition-colors">
                    <!-- Hiệu ứng ánh sáng trang trí góc -->
                    <div class="absolute -right-16 -top-16 w-52 h-52 bg-gradient-to-br from-amber-500/10 via-yellow-500/10 to-transparent rounded-full blur-3xl pointer-events-none"></div>

                    <div class="relative z-10 space-y-6">
                        <!-- Header: Tiêu đề & Cấp bậc hiện tại -->
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-100 dark:border-slate-800">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-500 to-yellow-600 flex items-center justify-center text-white shadow-lg shadow-amber-500/20 flex-shrink-0">
                                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                    </svg>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-lg font-black text-slate-700 dark:text-white tracking-tight">
                                            Tiến trình Thăng hạng Hội viên
                                        </h3>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/80">
                                            VIP System
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        @if ($user->isAdmin())
                                            Bảng tiêu chuẩn thăng hạng Hội viên dành cho Độc giả. Quản trị viên có toàn quyền truy cập hệ thống.
                                        @else
                                            Tích lũy Điểm kinh nghiệm (EXP) qua từng lượt đọc để thăng cấp và mở khóa đặc quyền.
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <!-- Badge Cấp bậc hiện tại hoặc Chế độ Quản trị viên -->
                            @if ($user->isAdmin())
                                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-2xl bg-amber-500/10 dark:bg-amber-500/15 border border-amber-500/30 text-amber-700 dark:text-amber-300 self-start sm:self-auto">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                    <span class="text-xs font-black tracking-wide uppercase">Vai trò: Quản trị viên (Toàn quyền)</span>
                                </div>
                            @else
                                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-2xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700/80 self-start sm:self-auto">
                                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">Hạng hiện tại:</span>
                                    <span class="text-xs font-black tracking-wide text-slate-700 dark:text-white uppercase flex items-center gap-1.5">
                                        @if ($tierData['current_tier']['key'] === 'kim-cuong')
                                            <span class="w-2 h-2 rounded-full bg-cyan-400 animate-ping"></span>
                                            <span class="text-cyan-600 dark:text-cyan-400 font-black">{{ $tierData['current_tier']['name'] }}</span>
                                        @elseif ($tierData['current_tier']['key'] === 'vang')
                                            <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                            <span class="text-amber-600 dark:text-amber-400 font-black">{{ $tierData['current_tier']['name'] }}</span>
                                        @elseif ($tierData['current_tier']['key'] === 'bac')
                                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                            <span class="text-slate-700 dark:text-slate-300 font-black">{{ $tierData['current_tier']['name'] }}</span>
                                        @else
                                            <span class="w-2 h-2 rounded-full bg-amber-700"></span>
                                            <span class="text-amber-800 dark:text-amber-600 font-black">{{ $tierData['current_tier']['name'] }}</span>
                                        @endif
                                    </span>
                                </div>
                            @endif
                        </div>

                        @if ($user->isAdmin())
                            <!-- Chế độ Xem thông tin Hệ thống dành cho Quản trị viên (Admin View-Only) -->
                            <div class="p-5 rounded-2xl bg-gradient-to-r from-amber-500/10 via-slate-100 to-amber-500/5 dark:from-amber-950/30 dark:via-slate-800/60 dark:to-slate-800/40 border border-amber-500/25 dark:border-amber-500/20 space-y-3">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                    <div class="flex items-center gap-3.5">
                                        <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-amber-500/20 to-orange-500/20 text-amber-600 dark:text-amber-400 border border-amber-500/30 flex items-center justify-center text-xl flex-shrink-0 shadow-xs">
                                            🛡️
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h4 class="text-sm font-black text-slate-800 dark:text-white">
                                                    Chế độ Xem thông tin Hệ thống (Admin View-Only)
                                                </h4>
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-500/20 text-amber-700 dark:text-amber-300 border border-amber-500/30">
                                                    Không áp dụng EXP
                                                </span>
                                            </div>
                                            <p class="text-xs text-slate-600 dark:text-slate-400 mt-1 leading-relaxed">
                                                Tài khoản Quản trị viên có toàn quyền truy cập và quản lý toàn bộ hệ thống thư viện. Cơ chế tích lũy điểm EXP và thăng hạng thành viên chỉ áp dụng cho tài khoản độc giả.
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex sm:flex-col items-center sm:items-end gap-1.5 flex-shrink-0 self-start sm:self-auto">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30 text-xs font-black">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Toàn quyền truy cập
                                        </span>
                                        <span class="text-[11px] text-slate-400 dark:text-slate-500 font-medium">
                                            Không giới hạn tính năng
                                        </span>
                                    </div>
                                </div>
                            </div>
                        @else
                            <!-- Khối hiển thị Điểm EXP & Progress Bar GAMING -->
                            <div class="p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/60 dark:border-slate-800/80 space-y-4">
                                
                                <!-- Hàng thông tin điểm & tiến trình -->
                                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
                                    <div>
                                        <span class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 block mb-0.5">
                                            Điểm tích lũy hiện tại
                                        </span>
                                        <div class="flex items-baseline gap-2">
                                            <span class="text-3xl sm:text-4xl font-black font-mono tracking-tight text-amber-500 dark:text-amber-400">
                                                {{ number_format($tierData['current_exp'], 0, ',', '.') }}
                                            </span>
                                            <span class="text-sm font-extrabold text-slate-500 dark:text-slate-400 tracking-wider">
                                                EXP
                                            </span>
                                        </div>
                                    </div>

                                    <!-- Text Progress Bar dưới dạng 120.000 / 200.000 EXP -->
                                    <div class="text-left sm:text-right">
                                        <div class="flex items-center sm:justify-end gap-2 mb-1">
                                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Tiến trình:</span>
                                            <span class="font-mono text-base sm:text-lg font-black text-slate-700 dark:text-white tracking-tight">
                                                {{ $tierData['formatted_progress'] }}
                                            </span>
                                        </div>
                                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-extrabold {{ $tierData['is_max_vip'] ? 'bg-cyan-100 dark:bg-cyan-950/80 text-cyan-800 dark:text-cyan-300 border border-cyan-300/60 dark:border-cyan-800/60' : 'bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300' }}">
                                            @if ($tierData['is_max_vip'])
                                                <span class="w-1.5 h-1.5 rounded-full bg-cyan-500 animate-pulse"></span>
                                                <span>MAX VIP (100%)</span>
                                            @else
                                                <span>Hoàn thành {{ $tierData['percent'] }}%</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Thanh Progress Bar Gaming mượt mà -->
                                <div class="space-y-2">
                                    <div class="w-full h-4 sm:h-5 bg-slate-200/80 dark:bg-slate-900/90 rounded-full p-0.5 overflow-hidden shadow-inner relative">
                                        <div class="h-full rounded-full {{ $tierData['is_max_vip'] ? 'bg-gradient-to-r from-amber-400 via-sky-400 to-cyan-400' : 'bg-gradient-to-r from-amber-500 via-orange-500 to-amber-400' }} transition-all duration-700 ease-out relative overflow-hidden shadow-sm"
                                             style="width: {{ $tierData['percent'] }}%;">
                                            <div class="absolute inset-0 bg-[linear-gradient(45deg,rgba(255,255,255,0.2)_25%,transparent_25%,transparent_50%,rgba(255,255,255,0.2)_50%,rgba(255,255,255,0.2)_75%,transparent_75%,transparent)] bg-[size:16px_16px] animate-[pulse_2s_infinite]"></div>
                                        </div>
                                    </div>

                                    <!-- Dòng trạng thái khoảng cách tới mốc tiếp theo -->
                                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 pt-0.5">
                                        @if ($tierData['next_tier'])
                                            <div class="flex items-center gap-1.5 font-medium">
                                                <svg class="w-3.5 h-3.5 text-amber-500 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                                <span>
                                                    Còn thiếu <strong class="text-slate-700 dark:text-white font-mono font-bold">{{ number_format($tierData['remaining_exp'], 0, ',', '.') }} EXP</strong> nữa để thăng cấp lên <strong class="text-amber-600 dark:text-amber-400 font-bold">{{ $tierData['next_tier']['name'] }}</strong>!
                                                </span>
                                            </div>
                                        @else
                                            <div class="flex items-center gap-1.5 font-bold text-cyan-600 dark:text-cyan-400">
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                                <span>Chúc mừng bạn đã đạt cấp bậc cao nhất: <strong>Hạng Kim Cương (MAX VIP)</strong>!</span>
                                            </div>
                                        @endif
                                        <span class="font-mono text-[11px] text-slate-400 hidden sm:inline">
                                            {{ $tierData['is_max_vip'] ? 'Đã đạt cấp tối đa' : 'Mục tiêu: '.number_format($tierData['target_exp'], 0, ',', '.').' EXP' }}
                                        </span>
                                    </div>
                                </div>

                            </div>
                        @endif

                        <!-- Bảng 4 Mốc Huy hiệu Hội viên (Đồng / Bạc / Vàng / Kim Cương) -->
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                    {{ $user->isAdmin() ? 'Bảng tiêu chuẩn mốc thăng hạng Độc giả (Tham chiếu)' : 'Bảng mốc thăng hạng Hội viên' }}
                                </span>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500 font-medium">
                                    {{ $user->isAdmin() ? 'Dành cho Quản trị viên đối soát' : 'Tích lũy vĩnh viễn • Không giới hạn' }}
                                </span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                                @foreach ($tierData['tiers'] as $tier)
                                    @php
                                        $isAdmin = $user->isAdmin();
                                        $isUnlocked = ! $isAdmin && ($tierData['current_exp'] >= $tier['min_exp']);
                                        $isCurrent = ! $isAdmin && ($tierData['current_tier']['key'] === $tier['key']);
                                    @endphp
                                    <div class="p-3.5 rounded-2xl border transition-all relative overflow-hidden {{ $isAdmin ? 'bg-white dark:bg-slate-800/80 border-slate-200 dark:border-slate-700/80 shadow-xs' : ($isCurrent ? 'bg-amber-500/5 dark:bg-amber-500/10 border-amber-400/80 dark:border-amber-500/60 ring-2 ring-amber-400/20 shadow-xs' : ($isUnlocked ? 'bg-white dark:bg-slate-800/80 border-slate-200 dark:border-slate-700/80 shadow-xs' : 'bg-slate-50/60 dark:bg-slate-800/30 border-slate-200/50 dark:border-slate-800 opacity-60')) }}">
                                        
                                        <!-- Header mốc -->
                                        <div class="flex items-center justify-between gap-2 mb-2">
                                            <div class="flex items-center gap-2">
                                                <span class="w-7 h-7 rounded-xl flex items-center justify-center text-[11px] font-black {{ $tier['key'] === 'kim-cuong' ? 'bg-cyan-500/20 text-cyan-500 border border-cyan-400/30' : ($tier['key'] === 'vang' ? 'bg-amber-500/20 text-amber-500 border border-amber-400/30' : ($tier['key'] === 'bac' ? 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300' : 'bg-amber-900/20 text-amber-800 dark:text-amber-400')) }}">
                                                    @if ($tier['key'] === 'kim-cuong')
                                                        VIP
                                                    @elseif ($tier['key'] === 'vang')
                                                        1
                                                    @elseif ($tier['key'] === 'bac')
                                                        2
                                                    @else
                                                        3
                                                    @endif
                                                </span>
                                                <div>
                                                    <h4 class="text-xs font-extrabold text-slate-700 dark:text-white leading-tight">
                                                        {{ $tier['name'] }}
                                                    </h4>
                                                    <span class="font-mono text-[10px] font-bold text-amber-600 dark:text-amber-400">
                                                        {{ $tier['badge'] }}
                                                    </span>
                                                </div>
                                            </div>

                                            <!-- Trạng thái huy hiệu -->
                                            @if ($isAdmin)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-700/60 border border-slate-200 dark:border-slate-600/60 font-mono">
                                                    {{ number_format($tier['min_exp'], 0, ',', '.') }} EXP
                                                </span>
                                            @elseif ($isCurrent)
                                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-500 text-white shadow-xs">
                                                    Hiện tại
                                                </span>
                                            @elseif ($isUnlocked)
                                                <span class="w-5 h-5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center" title="Đã đạt">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                </span>
                                            @else
                                                <span class="w-5 h-5 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-400 flex items-center justify-center" title="Chưa đạt">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                                </span>
                                            @endif
                                        </div>

                                        <!-- Mô tả mốc -->
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed">
                                            {{ $tier['desc'] }}
                                        </p>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- Banner giải thích tỷ lệ quy đổi EXP -->
                        <div class="p-3.5 rounded-2xl bg-amber-500/10 dark:bg-amber-500/5 border border-amber-200/80 dark:border-amber-900/40 flex items-start gap-3 text-xs text-amber-950 dark:text-amber-200">
                            <div class="w-5 h-5 rounded-lg bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center flex-shrink-0 mt-0.5">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                            </div>
                            <div class="leading-relaxed">
                                <span class="font-bold">Tỷ lệ quy đổi:</span> 
                                <strong>1.000 VNĐ</strong> chi tiêu = <strong>1.000 EXP</strong> | Mượn <strong>1 cuốn sách</strong> miễn phí = <strong>1.000 EXP</strong>. Hệ thống tự động ghi nhận và cộng dồn điểm tích lũy sau mỗi lần thuê/mượn sách thành công.
                            </div>
                        </div>

                    </div>
                </div>

                <!-- CARD 1: FORM THÔNG TIN CÁ NHÂN (TỐI ƯU CHO E-READER) -->
                <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs transition-colors">
                    @include('profile.partials.update-profile-information-form')
                </div>

                <!-- CARD 2: CẤU HÌNH ĐỔI MẬT KHẨU (EYE TOGGLE) -->
                <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs transition-colors">
                    @include('profile.partials.update-password-form')
                </div>

                <!-- CARD 3: QUẢN LÝ THIẾT BỊ & PHIÊN ĐĂNG NHẬP (MULTI-DEVICE SESSIONS) -->
                <div class="p-6 sm:p-8 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs transition-colors">
                    @include('profile.partials.manage-devices-form')
                </div>

                <!-- CARD 4: KHU VỰC XÓA TÀI KHOẢN (DANGER ZONE CẢNH BÁO ĐỎ) -->
                <div class="p-6 sm:p-8 bg-rose-50/40 dark:bg-rose-950/20 rounded-3xl border border-rose-200 dark:border-rose-900/60 shadow-xs transition-colors">
                    @include('profile.partials.delete-user-form')
                </div>

            </div>

        </div>

        <!-- ================= SECTION: BẢNG GIÁ GÓI ĐỌC SÁCH ONLINE (PRICING CARDS SECTION) ================= -->
        @unless (auth()->user()->isAdmin())
        @php
            $profileUser = auth()->user();
            $isProfileYearly = $profileUser->hasActiveYearlySubscription();
            $isProfileMonthly = $profileUser->hasActiveMonthlySubscription();
            $isProfileSixMonths = $profileUser->hasActiveSixMonthsSubscription();
        @endphp
        <div id="pricing-plans" class="p-6 sm:p-10 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs relative overflow-hidden transition-colors space-y-8">
            <div class="absolute -right-24 -top-24 w-80 h-80 bg-gradient-to-br from-amber-500/10 via-purple-500/5 to-transparent rounded-full blur-3xl pointer-events-none"></div>

            <!-- Header Section -->
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 pb-6 border-b border-slate-100 dark:border-slate-800 relative z-10">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/80 mb-2">
                        <span>Bảng giá Gói đọc sách Online</span>
                    </div>
                    <h3 class="text-2xl sm:text-3xl font-black text-slate-700 dark:text-white tracking-tight">
                        @if ($isProfileYearly)
                            Bạn đã là thành viên VIP
                        @elseif ($isProfileMonthly || $isProfileSixMonths)
                            Nâng cấp Gói đọc sách & Tích lũy VIP
                        @else
                            Đăng ký Gói đọc sách & Tích lũy VIP
                        @endif
                    </h3>
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-2xl">
                        @if ($isProfileYearly)
                            Tài khoản của bạn đã mua Gói 1 Năm (MAX VIP) với toàn bộ đặc quyền cao nhất. Bạn không cần mua thêm gói nào nữa!
                        @elseif ($isProfileMonthly)
                            Bạn đang dùng Gói 1 Tháng. Bạn có thể nâng cấp lên Gói 6 Tháng hoặc Gói 1 Năm để nhận thêm EXP và cộng dồn thời hạn.
                        @elseif ($isProfileSixMonths)
                            Bạn đang dùng Gói 6 Tháng. Bạn có thể nâng cấp lên Gói 1 Năm (MAX VIP) để nhận thêm EXP và cộng dồn thời hạn.
                        @else
                            Mở khóa toàn bộ kho sách online & nhận ngay điểm EXP cộng trực tiếp vào tài khoản để kích hoạt cấp bậc VIP tương ứng.
                        @endif
                    </p>
                </div>

                <div class="text-xs text-slate-400 font-medium flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full {{ $isProfileYearly ? 'bg-cyan-500' : 'bg-emerald-500' }} animate-pulse"></span>
                    <span>{{ $isProfileYearly ? 'Đang kích hoạt Gói 1 Năm (MAX VIP)' : 'Kích hoạt tức thì • Tự động thăng hạng VIP' }}</span>
                </div>
            </div>

            @if ($isProfileYearly)
            <!-- Thông báo dành cho người đã mua gói VIP 1 năm -->
            <div class="p-4 sm:p-5 rounded-2xl bg-gradient-to-r from-cyan-500/10 via-sky-500/10 to-blue-500/10 border border-cyan-400/40 dark:border-cyan-500/30 flex flex-col sm:flex-row items-center justify-between gap-4 relative z-10">
                <div class="flex items-center gap-3.5">
                    <div>
                        <div class="text-sm font-black text-slate-800 dark:text-white flex items-center gap-2">
                            <span>Bạn đã là thành viên VIP (Gói 1 Năm)</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-cyan-500 text-white">MAX VIP</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Hạn sử dụng đến ngày <strong class="text-emerald-600 dark:text-emerald-400 font-mono">{{ $profileUser->subscription_expires_at?->format('d/m/Y') }}</strong>. Bạn đang có toàn quyền đọc và mượn sách, không cần phải mua thêm gói nào nữa!
                        </p>
                    </div>
                </div>
                <button type="button" 
                        @click="$dispatch('open-vip-modal')" 
                        onclick="window.dispatchEvent(new CustomEvent('open-vip-modal'))"
                        class="px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-white font-black text-xs shadow-xs transition shrink-0 cursor-pointer">
                    Xem đặc quyền VIP
                </button>
            </div>
            @elseif ($isProfileMonthly)
            <!-- Banner gợi ý nâng cấp cho Gói 1 Tháng -->
            <div class="p-4 rounded-2xl bg-gradient-to-r from-amber-500/10 via-orange-500/10 to-amber-500/10 border border-amber-400/40 dark:border-amber-500/30 flex flex-col sm:flex-row items-center justify-between gap-3 relative z-10">
                <div class="flex items-center gap-3">
                    <div>
                        <div class="text-xs font-black text-slate-800 dark:text-white">
                            Bạn đang sử dụng: <strong class="text-amber-600 dark:text-amber-400">Gói 1 Tháng</strong> (Hạn đến: {{ $profileUser->subscription_expires_at?->format('d/m/Y') }})
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Bạn có thể nâng cấp lên <strong>Gói 6 Tháng</strong> hoặc <strong>Gói 1 Năm</strong> bên dưới để cộng dồn thêm hạn và thăng hạng VIP!
                        </p>
                    </div>
                </div>
            </div>
            @endif

            <!-- 3 Thẻ Lựa Chọn Đăng Ký Gói Đọc Sách Online -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 relative z-10 items-stretch">
                
                <!-- GÓI 1 THÁNG (29.000 VNĐ - TẶNG 29.000 EXP - HẠNG BẠC) -->
                <div class="rounded-3xl border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 p-6 sm:p-7 flex flex-col justify-between hover:border-slate-300 dark:hover:border-slate-700 transition-all hover:shadow-lg relative group">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wide bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                30 Ngày
                            </span>
                        </div>

                        <h4 class="text-xl font-black text-slate-700 dark:text-white">
                            Gói 1 Tháng
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Trải nghiệm đọc online linh hoạt theo từng tháng.
                        </p>

                        <!-- Giá tiền -->
                        <div class="mt-4 mb-3 flex items-baseline gap-1">
                            <span class="text-3xl sm:text-4xl font-black text-slate-700 dark:text-white font-mono tracking-tight">29.000</span>
                            <span class="text-sm font-bold text-slate-400">VNĐ / tháng</span>
                        </div>

                        <!-- Điểm EXP tặng kèm & Kích hoạt Hạng Bạc -->
                        <div class="p-3.5 rounded-2xl bg-slate-200/60 dark:bg-slate-700/60 border border-slate-300/60 dark:border-slate-600/60 mb-6">
                            <div>
                                <div class="text-xs font-black text-slate-700 dark:text-white">
                                    Tặng 29.000 EXP
                                </div>
                                <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                    Tự động kích hoạt <strong class="text-slate-700 dark:text-white font-bold">Hạng Bạc</strong>
                                </div>
                            </div>
                        </div>

                        <!-- Danh sách quyền lợi -->
                        <ul class="space-y-3 text-xs text-slate-600 dark:text-slate-300 mb-6">
                            <li class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Đọc không giới hạn toàn bộ kho sách online</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Không quảng cáo & không giới hạn lượt tải đọc</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Mượn tối đa 3 cuốn sách vật lý cùng lúc</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Nút Đăng ký / Trạng thái -->
                    @if ($isProfileYearly)
                    <button type="button" 
                            @click="$dispatch('open-vip-modal')" 
                            onclick="window.dispatchEvent(new CustomEvent('open-vip-modal'))"
                            class="w-full py-3 px-4 rounded-2xl bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300 font-extrabold text-sm hover:opacity-90 active:scale-98 transition shadow-xs cursor-pointer">
                        Bạn đã là thành viên VIP
                    </button>
                    @elseif ($isProfileMonthly)
                    <button type="button" 
                            disabled
                            class="w-full py-3 px-4 rounded-2xl bg-amber-500/20 text-amber-800 dark:text-amber-300 font-extrabold text-sm border border-amber-300/40 cursor-default">
                        ✓ Gói hiện tại của bạn
                    </button>
                    @elseif ($isProfileSixMonths)
                    <button type="button" 
                            disabled
                            class="w-full py-3 px-4 rounded-2xl bg-slate-200 dark:bg-slate-700 text-slate-400 font-extrabold text-sm cursor-default">
                        Đã qua cấp độ này
                    </button>
                    @else
                    <button type="button" 
                            @click="$dispatch('open-vip-modal', { plan: 'monthly' })" 
                            onclick="window.dispatchEvent(new CustomEvent('open-vip-modal', { detail: { plan: 'monthly' } }))"
                            class="w-full py-3 px-4 rounded-2xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-extrabold text-sm hover:opacity-90 active:scale-98 transition shadow-xs cursor-pointer">
                        Đăng ký Gói 1 Tháng
                    </button>
                    @endif
                </div>

                <!-- GÓI 6 THÁNG (139.000 VNĐ - TIẾT KIỆM 20% - TẶNG 80.000 EXP - HẠNG VÀNG) -->
                <div class="rounded-3xl border border-amber-300 dark:border-amber-700/80 bg-amber-50/30 dark:bg-amber-950/15 p-6 sm:p-7 flex flex-col justify-between hover:border-amber-400 transition-all hover:shadow-lg relative group">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-4">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black uppercase tracking-wide bg-amber-500 text-white shadow-xs">
                                Tiết kiệm 20%
                            </span>
                        </div>

                        <h4 class="text-xl font-black text-slate-700 dark:text-white">
                            Gói 6 Tháng
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Lựa chọn tiết kiệm cho mọt sách chuyên cần.
                        </p>

                        <!-- Giá tiền -->
                        <div class="mt-4 mb-3 flex items-baseline gap-1">
                            <span class="text-3xl sm:text-4xl font-black text-amber-600 dark:text-amber-400 font-mono tracking-tight">139.000</span>
                            <span class="text-sm font-bold text-slate-400">VNĐ / 6 tháng</span>
                        </div>

                        <!-- Điểm EXP tặng kèm & Kích hoạt Hạng Vàng -->
                        <div class="p-3.5 rounded-2xl bg-amber-500/15 dark:bg-amber-500/20 border border-amber-300/80 dark:border-amber-600/50 mb-6">
                            <div>
                                <div class="text-xs font-black text-amber-950 dark:text-amber-200">
                                    Tặng 80.000 EXP
                                </div>
                                <div class="text-[11px] font-semibold text-amber-800 dark:text-amber-300">
                                    Tự động kích hoạt <strong class="text-amber-600 dark:text-amber-400 font-bold">Hạng Vàng</strong>
                                </div>
                            </div>
                        </div>

                        <!-- Danh sách quyền lợi -->
                        <ul class="space-y-3 text-xs text-slate-600 dark:text-slate-300 mb-6">
                            <li class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Toàn bộ quyền lợi của Gói 1 Tháng</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Tiết kiệm 20% chi phí (~23.000 VNĐ / tháng)</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Ưu tiên duyệt mượn & thuê sách nhanh chóng</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Nút Đăng ký / Trạng thái -->
                    @if ($isProfileYearly)
                    <button type="button" 
                            @click="$dispatch('open-vip-modal')" 
                            onclick="window.dispatchEvent(new CustomEvent('open-vip-modal'))"
                            class="w-full py-3 px-4 rounded-2xl bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300 font-extrabold text-sm hover:opacity-90 active:scale-98 transition shadow-xs cursor-pointer">
                        Bạn đã là thành viên VIP
                    </button>
                    @elseif ($isProfileSixMonths)
                    <button type="button" 
                            disabled
                            class="w-full py-3 px-4 rounded-2xl bg-amber-500/20 text-amber-800 dark:text-amber-300 font-extrabold text-sm border border-amber-300/40 cursor-default">
                        ✓ Gói hiện tại của bạn
                    </button>
                    @elseif ($isProfileMonthly)
                    <button type="button" 
                            @click="$dispatch('open-vip-modal', { plan: 'six_months' })" 
                            onclick="window.dispatchEvent(new CustomEvent('open-vip-modal', { detail: { plan: 'six_months' } }))"
                            class="w-full py-3 px-4 rounded-2xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-sm shadow-md shadow-amber-500/20 hover:scale-[1.02] active:scale-98 transition cursor-pointer">
                        Nâng cấp lên Gói 6 Tháng
                    </button>
                    @else
                    <button type="button" 
                            @click="$dispatch('open-vip-modal', { plan: 'six_months' })" 
                            onclick="window.dispatchEvent(new CustomEvent('open-vip-modal', { detail: { plan: 'six_months' } }))"
                            class="w-full py-3 px-4 rounded-2xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-black text-sm shadow-md shadow-amber-500/20 hover:scale-[1.02] active:scale-98 transition cursor-pointer">
                        Đăng ký Gói 6 Tháng
                    </button>
                    @endif
                </div>

                <!-- GÓI 1 NĂM (239.000 VNĐ - TIẾT KIỆM 31% - BEST VALUE - TẶNG 200.000 EXP - HẠNG KIM CƯƠNG MAX VIP) -->
                <div class="rounded-3xl border-2 border-amber-400 dark:border-amber-400 bg-gradient-to-b from-amber-50/60 via-white to-amber-50/30 dark:from-slate-800 dark:via-slate-900 dark:to-amber-950/20 p-6 sm:p-7 flex flex-col justify-between shadow-xl shadow-amber-500/10 dark:shadow-amber-950/30 relative group scale-[1.02]">
                    <!-- Badge Best Value nổi bật góc trên -->
                    <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-4 py-1 rounded-full bg-gradient-to-r from-amber-500 via-rose-500 to-indigo-600 text-white text-[11px] font-black uppercase tracking-wider shadow-md whitespace-nowrap">
                        Tiết kiệm 31% - Best Value
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-4 pt-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black uppercase tracking-wide bg-gradient-to-r from-cyan-500 to-blue-600 text-white shadow-xs">
                                MAX VIP
                            </span>
                        </div>

                        <h4 class="text-xl font-black text-slate-700 dark:text-white">
                            Gói 1 Năm
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Gói đọc sách toàn diện nhất - Kích hoạt ngay Hạng Kim Cương MAX VIP.
                        </p>

                        <!-- Giá tiền -->
                        <div class="mt-4 mb-3 flex items-baseline gap-1">
                            <span class="text-3xl sm:text-4xl font-black text-transparent bg-clip-text bg-gradient-to-r from-amber-500 via-rose-500 to-indigo-500 font-mono tracking-tight">239.000</span>
                            <span class="text-sm font-bold text-slate-400">VNĐ / năm</span>
                        </div>

                        <!-- Điểm EXP tặng kèm & Kích hoạt Hạng Kim Cương -->
                        <div class="p-3.5 rounded-2xl bg-gradient-to-r from-cyan-500/15 via-blue-500/15 to-indigo-500/15 border border-cyan-400/50 dark:border-cyan-500/30 mb-6">
                            <div>
                                <div class="text-xs font-black text-slate-700 dark:text-white">
                                    Tặng 200.000 EXP
                                </div>
                                <div class="text-[11px] font-bold text-cyan-600 dark:text-cyan-300">
                                    Tự động kích hoạt <strong class="text-cyan-500 dark:text-cyan-400 font-bold">Hạng Kim Cương (MAX VIP)</strong>
                                </div>
                            </div>
                        </div>

                        <!-- Danh sách quyền lợi -->
                        <ul class="space-y-3 text-xs text-slate-600 dark:text-slate-300 mb-6">
                            <li class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Tiết kiệm 31% chi phí (~19.900 VNĐ / tháng)</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Toàn quyền truy cập mọi đầu sách mới nhất & độc quyền</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <svg class="w-4 h-4 text-emerald-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                <span>Không giới hạn số lượt mượn sách & thẻ VIP độc quyền</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Nút Đăng ký / Trạng thái -->
                    @if ($isProfileYearly)
                    <button type="button" 
                            @click="$dispatch('open-vip-modal')" 
                            onclick="window.dispatchEvent(new CustomEvent('open-vip-modal'))"
                            class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-cyan-500 via-sky-500 to-blue-600 hover:opacity-95 text-white font-black text-sm shadow-lg shadow-cyan-500/25 hover:scale-[1.02] active:scale-98 transition cursor-pointer">
                        Bạn đã là thành viên VIP
                    </button>
                    @elseif ($isProfileMonthly || $isProfileSixMonths)
                    <button type="button" 
                            @click="$dispatch('open-vip-modal', { plan: 'yearly' })" 
                            onclick="window.dispatchEvent(new CustomEvent('open-vip-modal', { detail: { plan: 'yearly' } }))"
                            class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-amber-500 via-rose-500 to-indigo-600 hover:opacity-95 text-white font-black text-sm shadow-lg shadow-amber-500/25 hover:scale-[1.02] active:scale-98 transition cursor-pointer">
                        Nâng cấp lên Gói 1 Năm (Khuyên dùng)
                    </button>
                    @else
                    <button type="button" 
                            @click="$dispatch('open-vip-modal', { plan: 'yearly' })" 
                            onclick="window.dispatchEvent(new CustomEvent('open-vip-modal', { detail: { plan: 'yearly' } }))"
                            class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-amber-500 via-rose-500 to-indigo-600 hover:opacity-95 text-white font-black text-sm shadow-lg shadow-amber-500/25 hover:scale-[1.02] active:scale-98 transition cursor-pointer">
                        Đăng ký Gói 1 Năm (Khuyên dùng)
                    </button>
                    @endif
                </div>

            </div>
        </div>
        @endunless

    </div>
</x-app-layout>
