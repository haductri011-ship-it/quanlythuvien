@extends('layouts.app')

@section('title', 'Đơn thuê sách #' . $rental->id . ' - THƯ VIỆN')

@section('content')
    @php
        $today = now()->startOfDay();
        $startDate = $rental->start_date ? $rental->start_date->copy()->startOfDay() : ($rental->created_at ? $rental->created_at->copy()->startOfDay() : $today);
        $actualDays = max(1, (int) $startDate->diffInDays($today));
        $endDate = $rental->end_date ? $rental->end_date->copy()->startOfDay() : null;
        $isOverdue = $endDate && $today->gt($endDate);
        $overdueDays = $isOverdue ? (int) $endDate->diffInDays($today) : 0;
        $dailyRate = (float) $rental->daily_rate;
        $penaltyFee = $isOverdue ? ($dailyRate > 0 ? (int)($overdueDays * max(5000, $dailyRate * 1.5)) : $overdueDays * 5000) : 0;
        $isEarly = $endDate && $today->lt($endDate);
        $statusText = $isOverdue ? "Quá hạn ($overdueDays ngày)" : ($isEarly ? "Trả sớm" : "Đúng hạn");
        $feeText = $isOverdue ? number_format($penaltyFee, 0, ',', '.') . ' ₫' : '0 ₫ (Không tốn phí)';
    @endphp
    <div class="w-full max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6" x-data="rentalDetail()">
        <!-- Breadcrumb Navigation -->
        <nav class="flex items-center gap-2 text-xs sm:text-sm font-medium text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('dashboard') }}" @click="if (window.cleanupAllModalsAndBackdrops) window.cleanupAllModalsAndBackdrops()" class="hover:text-slate-700 dark:hover:text-white transition-colors flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Trang chủ</span>
            </a>
            <span>/</span>
            <a href="{{ route('products.index') }}" @click="if (window.cleanupAllModalsAndBackdrops) window.cleanupAllModalsAndBackdrops()" class="hover:text-slate-700 dark:hover:text-white transition-colors">Sách</a>
            <span>/</span>
            @if ($rental->product)
                <a href="{{ route('products.show', $rental->product_id) }}" @click="if (window.cleanupAllModalsAndBackdrops) window.cleanupAllModalsAndBackdrops()" class="hover:text-slate-700 dark:hover:text-white transition-colors truncate max-w-xs">
                    {{ $rental->book_title }}
                </a>
                <span>/</span>
            @endif
            <span class="text-slate-700 dark:text-slate-300 font-semibold">Đơn thuê #{{ $rental->id }}</span>
        </nav>

        <!-- Thẻ Hóa đơn / Phiếu thuê sách -->
        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden print:shadow-none print:border-none">
            <!-- Header Phiếu thuê -->
            <div class="p-6 sm:p-8 bg-gradient-to-r from-amber-500/10 via-amber-500/5 to-transparent border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-2xl bg-amber-500 text-white flex items-center justify-center shadow-lg shadow-amber-500/25 shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider">{{ $rental->isBorrow() ? 'Phiếu mượn sách' : 'Phiếu thuê sách' }}</span>
                            <span id="rental-detail-status-badge">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border {{ $rental->status_badge_classes }}">
                                    @if ($rental->effective_status === 'Chờ duyệt')
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 shadow-[0_0_6px_rgba(251,191,36,0.8)] animate-pulse"></span>
                                    @elseif ($rental->effective_status === 'Từ chối')
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                    @elseif ($rental->effective_status === 'Quá hạn')
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-400 shadow-[0_0_6px_rgba(251,191,36,0.8)] animate-pulse"></span>
                                    @elseif ($rental->effective_status === 'Sắp hết hạn')
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400 shadow-[0_0_6px_rgba(251,191,36,0.8)]"></span>
                                    @elseif ($rental->effective_status === 'Trả sớm')
                                        <svg class="w-3.5 h-3.5 text-emerald-500 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    @elseif (in_array($rental->effective_status, ['Đã trả', 'Trả đúng hạn', 'Trả quá hạn']))
                                        <svg class="w-3.5 h-3.5 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    @elseif ($rental->effective_status === 'Đang mượn')
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 dark:bg-emerald-400 shadow-[0_0_6px_rgba(52,211,153,0.8)]"></span>
                                    @else
                                        <span class="w-1.5 h-1.5 rounded-full bg-blue-500 dark:bg-blue-400 shadow-[0_0_6px_rgba(96,165,250,0.8)]"></span>
                                    @endif
                                    <span>{{ $rental->effective_status }}</span>
                                </span>
                            </span>
                        </div>
                        <div id="rental-detail-time-desc" class="text-xs {{ $rental->effective_status === 'Quá hạn' ? 'text-rose-500 font-bold' : ($rental->effective_status === 'Sắp hết hạn' ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-slate-400') }} mt-1" {!! ! $rental->time_description ? 'style="display: none;"' : '' !!}>
                            {{ $rental->time_description }}
                        </div>
                        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-700 dark:text-white mt-0.5">
                            Mã đơn: #BR-{{ str_pad($rental->id, 5, '0', STR_PAD_LEFT) }}
                        </h1>
                    </div>
                </div>

                <div class="text-left sm:text-right text-xs text-slate-500 dark:text-slate-400">
                    <div>Ngày lập: <span class="font-bold text-slate-700 dark:text-slate-300">{{ $rental->created_at->format('d/m/Y H:i') }}</span></div>
                    <div class="mt-1">Mã tham chiếu: <span class="font-mono text-slate-600 dark:text-slate-400">#{{ $rental->id }}</span></div>
                </div>
            </div>

            <!-- Nội dung chi tiết đơn thuê -->
            <div class="p-6 sm:p-8 space-y-6">
                @if (auth()->check() && auth()->user()->role === 'admin' && $rental->status === 'Chờ duyệt')
                    <!-- Thanh tác vụ dành riêng cho Admin kiểm tra và duyệt chuyển khoản -->
                    <div class="p-5 sm:p-6 bg-amber-500/10 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700/60 rounded-2xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            </div>
                            <div>
                                <h4 class="text-sm font-extrabold text-amber-900 dark:text-amber-100">Đơn thuê đang chờ Quản trị viên đối soát thanh toán chuyển khoản</h4>
                                <p class="text-xs text-amber-800/80 dark:text-amber-300/80 mt-0.5">
                                    Người thuê đã xác nhận chuyển khoản số tiền <strong class="text-amber-600 dark:text-amber-400">{{ number_format($rental->total_price, 0, ',', '.') }} ₫</strong>. Vui lòng kiểm tra tài khoản ngân hàng trước khi bấm Duyệt.
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2.5 shrink-0 w-full sm:w-auto">
                            <form action="{{ route('rentals.approve', $rental->id) }}" method="POST" class="flex-1 sm:flex-initial" onsubmit="return confirm('Xác nhận đã nhận đủ tiền chuyển khoản và DUYỆT đơn thuê này?')">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-600/20 transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Xác nhận & Duyệt đơn</span>
                                </button>
                            </form>
                            <form action="{{ route('rentals.reject', $rental->id) }}" method="POST" class="flex-1 sm:flex-initial" onsubmit="return confirm('Từ chối đơn thuê này do chưa nhận được chuyển khoản?')">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md shadow-rose-600/20 transition cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    <span>Từ chối</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @elseif ($rental->status === 'Chờ duyệt')
                    <!-- Thông báo cho độc giả đang chờ duyệt -->
                    <div class="p-4 sm:p-5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/60 rounded-2xl flex items-start gap-3">
                        <div class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        </div>
                        <div>
                            <h4 class="text-xs sm:text-sm font-bold text-amber-900 dark:text-amber-200">Đơn thuê sách đang chờ Quản trị viên đối soát thanh toán</h4>
                            <p class="text-xs text-amber-700/80 dark:text-amber-400/80 mt-0.5">
                                Yêu cầu thuê sách của bạn đã được lưu lại hệ thống. Quản trị viên đang kiểm tra giao dịch chuyển khoản ngân hàng. Sau khi duyệt, quyền đọc online sẽ tự động được kích hoạt ngay.
                            </p>
                        </div>
                    </div>
                @elseif ($rental->status === 'Từ chối')
                    <!-- Thông báo khi đơn bị từ chối -->
                    <div class="p-4 sm:p-5 bg-rose-50 dark:bg-rose-950/30 border border-rose-200/80 dark:border-rose-800/60 rounded-2xl flex items-start gap-3">
                        <div class="w-8 h-8 rounded-xl bg-rose-500/20 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </div>
                        <div>
                            <h4 class="text-xs sm:text-sm font-bold text-rose-900 dark:text-rose-200">Đơn thuê sách này đã bị từ chối</h4>
                            <p class="text-xs text-rose-700/80 dark:text-rose-400/80 mt-0.5">
                                Đơn thuê chưa nhận được giao dịch chuyển khoản hợp lệ hoặc đã bị hủy bởi quản trị viên.
                            </p>
                        </div>
                    </div>
                @endif

                <!-- Thông tin 2 bên: Người thuê & Sách -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Bên thuê (Độc giả) -->
                    <div class="p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 space-y-3">
                        <div class="text-xs font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span>Thông tin người thuê</span>
                        </div>
                        <div>
                            <div class="text-base font-extrabold text-slate-700 dark:text-white">{{ $rental->renter_name }}</div>
                            @if ($rental->renter_phone)
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                    <span>{{ $rental->renter_phone }}</span>
                                </div>
                            @endif
                            @if ($rental->user)
                                <div class="text-xs text-slate-600 dark:text-slate-400 mt-1">
                                    Tài khoản: {{ $rental->user->name }} ({{ $rental->user->email }})
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Sách thuê -->
                    <div class="p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 space-y-3">
                        <div class="text-xs font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Ấn phẩm sách được thuê</span>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                @if ($rental->product && $rental->product->image_url)
                                    <img src="{{ $rental->product->image_url }}" alt="{{ $rental->book_title }}" class="w-12 h-16 object-cover rounded-xl border border-slate-200 dark:border-slate-700 shadow-xs shrink-0">
                                @else
                                    <div class="w-12 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center font-bold text-xs shrink-0">
                                        📖
                                    </div>
                                @endif
                                <div class="min-w-0 flex-1 truncate">
                                    <div class="text-base font-extrabold text-slate-700 dark:text-white truncate">{{ $rental->book_title }}</div>
                                    @if ($rental->product)
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                            Mã sách #{{ $rental->product->id }} • Tồn kho hiện tại: <span class="font-bold text-emerald-600">{{ $rental->product->stock }} cuốn</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            @if ($rental->product && $rental->status !== 'Chờ duyệt' && $rental->status !== 'Từ chối')
                                <a href="{{ route('products.read', $rental->product->id) }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white shadow-xs shrink-0 transition-colors w-full sm:w-auto">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    <span class="truncate">Đọc sách trực tuyến</span>
                                </a>
                            @elseif ($rental->status === 'Chờ duyệt')
                                <span class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs font-bold rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 shadow-xs shrink-0 w-full sm:w-auto">
                                    <svg class="w-4 h-4 shrink-0 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    <span class="truncate">Chờ admin duyệt để đọc</span>
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Bảng chi tiết tính tiền & thời gian thuê -->
                <div class="border border-slate-200 dark:border-slate-700 rounded-2xl overflow-hidden">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800/80 text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider border-b border-slate-200 dark:border-slate-700">
                            <tr>
                                <th class="px-5 py-3.5">Hạng mục</th>
                                <th class="px-5 py-3.5 text-center">Thời gian</th>
                                <th class="px-5 py-3.5 text-right">Đơn giá / ngày</th>
                                <th class="px-5 py-3.5 text-right">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr>
                                <td class="px-5 py-4">
                                    <div class="font-extrabold text-slate-700 dark:text-white">{{ $rental->book_title }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        Từ {{ $rental->start_date->format('d/m/Y') }} đến {{ $rental->end_date->format('d/m/Y') }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center font-bold text-amber-600 dark:text-amber-400">
                                    {{ $rental->rental_days }} ngày
                                </td>
                                <td class="px-5 py-4 text-right font-medium text-slate-700 dark:text-slate-300">
                                    {{ $rental->daily_rate == 0 ? '0 ₫ (Miễn phí)' : number_format($rental->daily_rate, 0, ',', '.') . ' ₫' }}
                                </td>
                                <td class="px-5 py-4 text-right font-black text-base {{ $rental->total_price == 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-700 dark:text-white' }}">
                                    {{ $rental->total_price == 0 ? '0 ₫ (Miễn phí)' : number_format($rental->total_price, 0, ',', '.') . ' ₫' }}
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="{{ $rental->total_price == 0 ? 'bg-emerald-50/50 dark:bg-emerald-950/20' : 'bg-amber-50/50 dark:bg-amber-950/20' }} border-t border-slate-200 dark:border-slate-700">
                            <tr>
                                <td colspan="3" class="px-5 py-4 text-right font-extrabold text-slate-700 dark:text-white uppercase tracking-wider text-xs sm:text-sm">
                                    {{ $rental->total_price == 0 ? 'Tổng tiền thanh toán:' : 'Tổng cộng tiền thuê:' }}
                                </td>
                                <td class="px-5 py-4 text-right font-black text-xl sm:text-2xl {{ $rental->total_price == 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ $rental->total_price == 0 ? '0 ₫ (Miễn phí)' : number_format($rental->total_price, 0, ',', '.') . ' ₫' }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                @if ($rental->note)
                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-100 dark:border-slate-800 text-xs sm:text-sm">
                        <span class="font-bold text-slate-700 dark:text-slate-300">Ghi chú kèm theo:</span>
                        <span class="text-slate-600 dark:text-slate-400 ml-1">{{ $rental->note }}</span>
                    </div>
                @endif

                <!-- Nút điều hướng & In phiếu -->
                <div class="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-slate-100 dark:border-slate-800 print:hidden">
                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        @if ($rental->product_id)
                            <a href="{{ route('products.show', $rental->product_id) }}" @click="if (window.cleanupAllModalsAndBackdrops) window.cleanupAllModalsAndBackdrops()" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-sm font-bold hover:bg-slate-50 dark:hover:bg-slate-800 transition flex-1 sm:flex-initial">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                                <span>Quay lại trang sách</span>
                            </a>
                        @endif
                        <a href="{{ route('products.index') }}" @click="if (window.cleanupAllModalsAndBackdrops) window.cleanupAllModalsAndBackdrops()" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-sm font-bold hover:bg-slate-50 dark:hover:bg-slate-800 transition flex-1 sm:flex-initial">
                            <span>Kho sách thư viện</span>
                        </a>
                    </div>

                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        @if ($rental->canReturn())
                            <button type="button" 
                                    @click="openExtendModal({
                                        id: {{ $rental->id }},
                                        bookTitle: @js($rental->book_title),
                                        orderCode: '#BR-{{ str_pad($rental->id, 5, '0', STR_PAD_LEFT) }}',
                                        imageUrl: @js($rental->product?->image_url),
                                        endDate: '{{ $rental->end_date ? $rental->end_date->format('d/m/Y') : '' }}',
                                        endDateRaw: '{{ $rental->end_date ? $rental->end_date->format('Y-m-d') : '' }}',
                                        dailyRate: {{ (float) $rental->daily_rate }},
                                        actionUrl: '{{ route('rentals.extend', $rental->id) }}'
                                    })"
                                    class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-md shadow-indigo-600/20 transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Gia hạn thêm</span>
                            </button>

                            <button type="button" 
                                    id="btn-detail-return-book"
                                    @click="openReturnModal({
                                        id: {{ $rental->id }},
                                        bookTitle: @js($rental->book_title),
                                        orderCode: '#BR-{{ str_pad($rental->id, 5, '0', STR_PAD_LEFT) }}',
                                        imageUrl: @js($rental->product?->image_url),
                                        renterName: @js($rental->renter_name),
                                        startDate: '{{ $rental->start_date ? $rental->start_date->format('d/m/Y') : $rental->created_at->format('d/m/Y') }}',
                                        endDate: '{{ $rental->end_date ? $rental->end_date->format('d/m/Y') : 'Không thời hạn' }}',
                                        actualDays: '{{ $actualDays }} ngày',
                                        isOverdue: {{ $isOverdue ? 'true' : 'false' }},
                                        overdueDays: {{ $overdueDays }},
                                        statusText: '{{ $statusText }}',
                                        feeText: '{{ $feeText }}',
                                        actionUrl: '{{ route('rentals.return', $rental->id) }}'
                                    })" 
                                    class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-md shadow-emerald-600/20 transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Xác nhận trả sách</span>
                            </button>
                        @endif

                        <button type="button" onclick="window.print()" class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-6 py-2.5 rounded-xl bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white text-sm font-bold shadow-md shadow-slate-900/10 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            <span>In phiếu thuê sách</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hidden Form để Submit Fallback khi cần -->
        <form id="return-rental-detail-form" method="POST" style="display: none;">
            @csrf
            @method('PATCH')
        </form>

        <!-- ============================================== -->
        <!-- POP-UP MODAL TÙY CHỈNH: XÁC NHẬN TRẢ SÁCH (DARK MODE) -->
        <!-- ============================================== -->
        <template x-teleport="body">
            <div x-show="returnModalOpen" 
                 x-cloak
                 style="display: none;" 
                 class="fixed inset-0 z-50 flex items-center justify-center p-4"
                 role="dialog"
                 aria-modal="true"
                 @keydown.escape.window="closeReturnModal()">
                <!-- Backdrop -->
                <div x-show="returnModalOpen"
                     x-transition:enter="transition-opacity ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="closeReturnModal()"
                     class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm"></div>

                <!-- Modal Dialog Panel -->
                <div x-show="returnModalOpen"
                     x-transition:enter="transition ease-out duration-300 transform"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-6"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-200 transform"
                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                     x-transition:leave-end="opacity-0 scale-95 translate-y-4"
                     class="relative bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-6 sm:p-7 space-y-5 z-10 text-left">
                    
                    <!-- Header Modal: Icon & Tiêu đề -->
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 border border-emerald-500/20 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-lg sm:text-xl font-extrabold text-slate-700 dark:text-white">
                                    Xác nhận trả sách
                                </h3>
                                <button type="button" @click="closeReturnModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition p-1">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                                Bạn có chắc chắn muốn trả cuốn sách <span class="font-bold text-slate-800 dark:text-slate-200" x-text="selectedRental.bookTitle"></span> không?
                            </p>
                        </div>
                    </div>

                    <!-- Thẻ Thông Tin Sách & Mã Đơn -->
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80 flex items-center gap-3.5">
                        <template x-if="selectedRental.imageUrl">
                            <img :src="selectedRental.imageUrl" :alt="selectedRental.bookTitle" class="w-12 h-16 object-cover rounded-xl border border-slate-200 dark:border-slate-700 shrink-0">
                        </template>
                        <template x-if="!selectedRental.imageUrl">
                            <div class="w-12 h-16 rounded-xl bg-slate-200 dark:bg-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center font-bold text-base shrink-0">
                                📖
                            </div>
                        </template>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-bold text-amber-600 dark:text-amber-400 bg-amber-500/10 px-2 py-0.5 rounded-md" x-text="selectedRental.orderCode"></span>
                                <span class="text-xs text-slate-400" x-show="selectedRental.renterName" x-text="'• ' + selectedRental.renterName"></span>
                            </div>
                            <h4 class="font-bold text-sm sm:text-base text-slate-700 dark:text-white truncate mt-1" x-text="selectedRental.bookTitle"></h4>
                        </div>
                    </div>

                    <!-- Bảng 3 ô: Ngày mượn, Ngày hẹn trả, Số ngày mượn thực tế -->
                    <div class="grid grid-cols-3 gap-2 sm:gap-3 text-center">
                        <div class="p-2.5 sm:p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/60">
                            <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Ngày mượn</div>
                            <div class="text-xs sm:text-sm font-extrabold text-slate-800 dark:text-slate-200 mt-1" x-text="selectedRental.startDate"></div>
                        </div>
                        <div class="p-2.5 sm:p-3 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200/70 dark:border-slate-700/60">
                            <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Hạn hẹn trả</div>
                            <div class="text-xs sm:text-sm font-extrabold text-slate-800 dark:text-slate-200 mt-1" x-text="selectedRental.endDate"></div>
                        </div>
                        <div class="p-2.5 sm:p-3 rounded-xl bg-indigo-50/50 dark:bg-indigo-950/30 border border-indigo-200/50 dark:border-indigo-800/40">
                            <div class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">Thực tế</div>
                            <div class="text-xs sm:text-sm font-extrabold text-indigo-700 dark:text-indigo-300 mt-1" x-text="selectedRental.actualDays"></div>
                        </div>
                    </div>

                    <!-- Tính toán trạng thái & Phí phát sinh -->
                    <div class="p-4 rounded-2xl border transition-colors"
                         :class="selectedRental.isOverdue 
                             ? 'bg-rose-50/70 dark:bg-rose-950/30 border-rose-200 dark:border-rose-900/60' 
                             : 'bg-emerald-50/70 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-900/60'">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <template x-if="selectedRental.isOverdue">
                                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
                                </template>
                                <template x-if="!selectedRental.isOverdue">
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                </template>
                                <span class="text-xs sm:text-sm font-bold"
                                      :class="selectedRental.isOverdue ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300'"
                                      x-text="selectedRental.statusText"></span>
                            </div>
                            <div class="text-right">
                                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400 block">Phí phạt / phát sinh:</span>
                                <span class="text-xs sm:text-sm font-extrabold"
                                      :class="selectedRental.isOverdue ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'"
                                      x-text="selectedRental.feeText"></span>
                            </div>
                        </div>
                    </div>

                    <!-- 2 Nút: Hủy / Quay lại & Xác nhận trả sách -->
                    <div class="pt-2 flex flex-col-reverse sm:flex-row items-center gap-3">
                        <button type="button" 
                                @click="closeReturnModal()" 
                                class="w-full sm:w-1/2 py-2.5 px-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-sm transition cursor-pointer">
                            Hủy / Quay lại
                        </button>
                        <button type="button" 
                                @click="confirmReturn()" 
                                :disabled="isSubmitting" 
                                class="w-full sm:w-1/2 inline-flex items-center justify-center gap-2 py-2.5 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-bold text-sm shadow-md shadow-emerald-600/25 transition cursor-pointer disabled:opacity-60">
                            <svg x-show="isSubmitting" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span x-text="isSubmitting ? 'Đang xử lý...' : 'Xác nhận trả sách'">Xác nhận trả sách</span>
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- ============================================== -->
        <!-- POP-UP MODAL: THÔNG BÁO TRẢ SÁCH THÀNH CÔNG -->
        <!-- ============================================== -->
        <template x-teleport="body">
            <div x-show="successModalOpen" 
                 x-cloak
                 style="display: none;" 
                 class="fixed inset-0 z-50 flex items-center justify-center p-4"
                 role="dialog"
                 aria-modal="true"
                 @keydown.escape.window="closeSuccessModal()">
                <!-- Backdrop -->
                <div x-show="successModalOpen"
                     x-transition:enter="transition-opacity ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="closeSuccessModal()"
                     class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

                <!-- Modal Dialog Panel -->
                <div x-show="successModalOpen"
                     x-transition:enter="transition ease-out duration-300 transform"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-6"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-200 transform"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95 translate-y-4"
                     class="relative bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-2xl max-w-md w-full max-h-[90vh] overflow-y-auto p-6 sm:p-7 text-center space-y-4 z-10">
                    <div class="w-16 h-16 rounded-2xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 mx-auto flex items-center justify-center shadow-lg shadow-emerald-500/20">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    
                    <div>
                        <h3 class="text-xl font-extrabold text-slate-700 dark:text-white">Xác nhận trả sách thành công!</h3>
                        <p class="text-sm sm:text-base text-slate-600 dark:text-slate-300 mt-2">
                            Bạn đã trả thành công cuốn sách <strong class="font-bold text-slate-700 dark:text-white" x-text="successData.bookTitle"></strong>
                        </p>
                    </div>

                    <div class="pt-2 flex flex-col-reverse sm:flex-row items-center gap-3">
                        <button type="button" 
                                @click="closeSuccessModal()" 
                                class="w-full sm:w-1/2 py-2.5 px-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-bold text-sm transition cursor-pointer">
                            Đóng
                        </button>
                        <a href="{{ route('products.index') }}" 
                           @click="closeSuccessModal()"
                           class="w-full sm:w-1/2 inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-bold text-sm shadow-md shadow-emerald-600/25 transition cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            <span>Mượn thêm sách</span>
                        </a>
                    </div>
                </div>
            </div>
        </template>

        <!-- ============================================== -->
        <!-- POP-UP MODAL GIA HẠN THUÊ SÁCH (DARK MODE) -->
        <!-- ============================================== -->
        <template x-teleport="body">
            <div x-show="extendModalOpen" 
                 x-cloak
                 style="display: none;" 
                 class="fixed inset-0 z-50 flex items-center justify-center p-4"
                 role="dialog"
                 aria-modal="true"
                 @keydown.escape.window="closeExtendModal()">
                <!-- Backdrop -->
                <div x-show="extendModalOpen"
                     x-transition:enter="transition-opacity ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="closeExtendModal()"
                     class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm"></div>

                <!-- Modal Dialog Panel -->
                <div x-show="extendModalOpen"
                     x-transition:enter="transition ease-out duration-300 transform"
                     x-transition:enter-start="opacity-0 scale-95 translate-y-6"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-200 transform"
                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                     x-transition:leave-end="opacity-0 scale-95 translate-y-4"
                     class="relative bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-2xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-6 sm:p-7 space-y-5 z-10 text-left">
                    
                    <!-- Header Modal -->
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-indigo-500/10 dark:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-500/20 shadow-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-lg sm:text-xl font-extrabold text-slate-700 dark:text-white">
                                    Gia hạn thời gian thuê sách
                                </h3>
                                <button type="button" @click="closeExtendModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition p-1">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                                Kéo dài thời hạn mượn cho đơn <span class="font-mono font-bold text-amber-500" x-text="selectedExtend.orderCode"></span>
                            </p>
                        </div>
                    </div>

                    <!-- Thông tin sách -->
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80 flex items-center gap-3.5">
                        <template x-if="selectedExtend.imageUrl">
                            <img :src="selectedExtend.imageUrl" :alt="selectedExtend.bookTitle" class="w-12 h-16 object-cover rounded-xl border border-slate-200 dark:border-slate-700 shrink-0">
                        </template>
                        <template x-if="!selectedExtend.imageUrl">
                            <div class="w-12 h-16 rounded-xl bg-slate-200 dark:bg-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center font-bold text-base shrink-0">
                                📖
                            </div>
                        </template>
                        <div class="min-w-0 flex-1">
                            <div class="font-bold text-sm sm:text-base text-slate-700 dark:text-white truncate" x-text="selectedExtend.bookTitle"></div>
                            <div class="text-xs text-slate-400 mt-0.5">
                                Hạn trả hiện tại: <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="selectedExtend.endDate"></span>
                            </div>
                            <div class="text-xs text-slate-400 mt-0.5" x-show="selectedExtend.dailyRate > 0">
                                Đơn giá thuê: <span class="font-semibold text-amber-600 dark:text-amber-400" x-text="formatCurrency(selectedExtend.dailyRate) + '/ngày'"></span>
                            </div>
                        </div>
                    </div>

                    <!-- Form Gia Hạn -->
                    <form :action="selectedExtend.actionUrl" method="POST" class="space-y-4">
                        @csrf
                        @method('PATCH')

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                                Chọn số ngày muốn gia hạn thêm:
                            </label>
                            
                            <!-- Quick Buttons -->
                            <div class="grid grid-cols-4 gap-2 mb-3">
                                <button type="button" 
                                        @click="extraDays = 3" 
                                        class="py-2 rounded-xl text-xs font-bold border transition cursor-pointer"
                                        :class="extraDays === 3 ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-200'">
                                    +3 ngày
                                </button>
                                <button type="button" 
                                        @click="extraDays = 7" 
                                        class="py-2 rounded-xl text-xs font-bold border transition cursor-pointer"
                                        :class="extraDays === 7 ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-200'">
                                    +7 ngày
                                </button>
                                <button type="button" 
                                        @click="extraDays = 14" 
                                        class="py-2 rounded-xl text-xs font-bold border transition cursor-pointer"
                                        :class="extraDays === 14 ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-200'">
                                    +14 ngày
                                </button>
                                <button type="button" 
                                        @click="extraDays = 30" 
                                        class="py-2 rounded-xl text-xs font-bold border transition cursor-pointer"
                                        :class="extraDays === 30 ? 'bg-indigo-600 border-indigo-600 text-white shadow-xs' : 'bg-slate-100 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-200'">
                                    +30 ngày
                                </button>
                            </div>

                            <div class="flex items-center gap-3">
                                <input type="number" 
                                       name="extra_days" 
                                       x-model.number="extraDays" 
                                       min="1" 
                                       max="60" 
                                       required
                                       class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white font-bold text-sm focus:ring-2 focus:ring-indigo-500">
                                <span class="text-xs text-slate-400 whitespace-nowrap">ngày (tối đa 60 ngày)</span>
                            </div>
                        </div>

                        <!-- Summary box -->
                        <div class="p-4 rounded-2xl bg-indigo-50/60 dark:bg-indigo-950/40 border border-indigo-200/60 dark:border-indigo-800/60 space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="text-slate-600 dark:text-slate-400">Phí gia hạn phát sinh:</span>
                                <span class="font-extrabold text-sm" 
                                      :class="selectedExtend.dailyRate > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'"
                                      x-text="selectedExtend.dailyRate > 0 ? formatCurrency(extraDays * selectedExtend.dailyRate) : '0 ₫ (Miễn phí)'">
                                </span>
                            </div>
                            <div class="flex items-center justify-between pt-1 border-t border-indigo-100 dark:border-indigo-800/40 text-[11px] text-slate-500 dark:text-slate-400">
                                <span>Hạn trả mới dự kiến:</span>
                                <span class="font-bold text-slate-800 dark:text-slate-200" x-text="calculateNewEndDate(selectedExtend.endDateRaw, extraDays)"></span>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex items-center justify-end gap-3 pt-2">
                            <button type="button" 
                                    @click="closeExtendModal()" 
                                    class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-bold text-xs hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                                Hủy bỏ
                            </button>
                            <button type="submit" 
                                    class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-md shadow-indigo-600/20 transition cursor-pointer">
                                Xác nhận gia hạn
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    </div>

    <!-- Alpine.js script quản lý Popup Modal Trả sách chi tiết & Gia hạn -->
    <script>
        function rentalDetail() {
            return {
                returnModalOpen: false,
                extendModalOpen: false,
                successModalOpen: false,
                isSubmitting: false,
                extraDays: 7,
                selectedExtend: {
                    id: null,
                    bookTitle: '',
                    orderCode: '',
                    imageUrl: '',
                    endDate: '',
                    endDateRaw: '',
                    dailyRate: 0,
                    actionUrl: ''
                },
                selectedRental: {
                    id: null,
                    bookTitle: '',
                    orderCode: '',
                    imageUrl: '',
                    renterName: '',
                    startDate: '—',
                    endDate: '—',
                    actualDays: '1 ngày',
                    isOverdue: false,
                    overdueDays: 0,
                    statusText: 'Đúng hạn',
                    feeText: '0 ₫ (Không tốn phí)',
                    actionUrl: ''
                },
                successData: {
                    message: '',
                    status: '',
                    bookTitle: ''
                },

                formatCurrency(num) {
                    return new Intl.NumberFormat('vi-VN').format(num || 0) + ' ₫';
                },

                calculateNewEndDate(rawDateStr, days) {
                    if (!rawDateStr) return '—';
                    try {
                        const parts = rawDateStr.split('-');
                        const d = new Date(parts[0], parts[1] - 1, parts[2]);
                        d.setDate(d.getDate() + parseInt(days || 0));
                        const dd = String(d.getDate()).padStart(2, '0');
                        const mm = String(d.getMonth() + 1).padStart(2, '0');
                        const yyyy = d.getFullYear();
                        return `${dd}/${mm}/${yyyy}`;
                    } catch (e) {
                        return '—';
                    }
                },

                openExtendModal(data) {
                    this.selectedExtend = { ...data };
                    this.extraDays = 7;
                    this.extendModalOpen = true;
                    document.body.classList.add('overflow-hidden');
                },

                closeExtendModal() {
                    this.extendModalOpen = false;
                    document.body.classList.remove('overflow-hidden');
                    if (window.cleanupAllModalsAndBackdrops) {
                        window.cleanupAllModalsAndBackdrops();
                    }
                },

                openReturnModal(dataOrId, title = '', code = '', url = '') {
                    if (typeof dataOrId === 'object' && dataOrId !== null) {
                        this.selectedRental = {
                            id: dataOrId.id,
                            bookTitle: dataOrId.bookTitle || '',
                            orderCode: dataOrId.orderCode || `#BR-${String(dataOrId.id).padStart(5, '0')}`,
                            imageUrl: dataOrId.imageUrl || '',
                            renterName: dataOrId.renterName || '',
                            startDate: dataOrId.startDate || '—',
                            endDate: dataOrId.endDate || '—',
                            actualDays: dataOrId.actualDays || '1 ngày',
                            isOverdue: Boolean(dataOrId.isOverdue),
                            overdueDays: dataOrId.overdueDays || 0,
                            statusText: dataOrId.statusText || 'Đúng hạn',
                            feeText: dataOrId.feeText || '0 ₫ (Không tốn phí)',
                            actionUrl: dataOrId.actionUrl || ''
                        };
                    } else {
                        this.selectedRental = {
                            id: dataOrId,
                            bookTitle: title,
                            orderCode: (typeof code === 'string' && code.startsWith('#')) ? code : `#BR-${code}`,
                            imageUrl: '',
                            renterName: '',
                            startDate: '—',
                            endDate: '—',
                            actualDays: '1 ngày',
                            isOverdue: false,
                            overdueDays: 0,
                            statusText: 'Đúng hạn',
                            feeText: '0 ₫ (Không tốn phí)',
                            actionUrl: url
                        };
                    }
                    this.returnModalOpen = true;
                    document.body.classList.add('overflow-hidden');
                },

                closeReturnModal() {
                    if (this.isSubmitting) return;
                    this.returnModalOpen = false;
                    if (!this.successModalOpen) {
                        document.body.classList.remove('overflow-hidden');
                    }
                    if (window.cleanupAllModalsAndBackdrops) {
                        window.cleanupAllModalsAndBackdrops();
                    }
                },

                confirmReturn() {
                    if (!this.selectedRental.actionUrl || this.isSubmitting) return;
                    this.isSubmitting = true;

                    const form = document.getElementById('return-rental-detail-form');
                    if (form) {
                        form.action = this.selectedRental.actionUrl;
                    }

                    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') 
                               || document.querySelector('input[name="_token"]')?.value;

                    fetch(this.selectedRental.actionUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            _method: 'PATCH'
                        })
                    })
                    .then(res => {
                        if (!res.ok) {
                            return res.json().then(err => { throw err; });
                        }
                        return res.json();
                    })
                    .then(data => {
                        this.isSubmitting = false;
                        this.returnModalOpen = false;

                        // Cập nhật badge & nút trên trang chi tiết ngay lập tức
                        const headerBadge = document.getElementById('rental-detail-status-badge');
                        if (headerBadge) {
                            const newStatus = data.status || 'Đã trả';
                            const isEarly = newStatus === 'Trả sớm';
                            headerBadge.innerHTML = `
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border bg-gray-100 dark:bg-slate-800 border-gray-200 dark:border-slate-700 text-[#2D3748] dark:text-slate-200">
                                    <svg class="w-3.5 h-3.5 ${isEarly ? 'text-emerald-500 dark:text-emerald-400' : 'text-teal-400'}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>${newStatus}</span>
                                </span>
                            `;
                        }

                        const headerTimeDesc = document.getElementById('rental-detail-time-desc');
                        if (headerTimeDesc) {
                            headerTimeDesc.style.display = 'block';
                            headerTimeDesc.textContent = 'Đã trả: Hôm nay';
                            headerTimeDesc.className = 'text-xs text-slate-400 mt-1';
                        }

                        const detailReturnBtn = document.getElementById('btn-detail-return-book');
                        if (detailReturnBtn) {
                            detailReturnBtn.remove();
                        }

                        this.successData = {
                            message: data.message || 'Xác nhận trả sách thành công!',
                            status: data.status || 'Đã trả',
                            bookTitle: this.selectedRental.bookTitle
                        };
                        this.successModalOpen = true;
                        document.body.classList.add('overflow-hidden');
                    })
                    .catch(err => {
                        this.isSubmitting = false;
                        if (form) {
                            form.submit();
                        }
                    });
                },

                closeSuccessModal() {
                    this.successModalOpen = false;
                    document.body.classList.remove('overflow-hidden');
                    if (window.cleanupAllModalsAndBackdrops) {
                        window.cleanupAllModalsAndBackdrops();
                    }
                }
            };
        }
    </script>
@endsection
