@extends('layouts.app')

@section('title', 'Lịch sử thuê sách - THƯ VIỆN')

@section('content')
    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6" x-data="rentalManager()">
        <!-- Breadcrumb Navigation -->
        <nav class="flex items-center gap-2 text-xs sm:text-sm font-medium text-slate-400" aria-label="Breadcrumb">
            <a href="{{ route('dashboard') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Trang chủ</span>
            </a>
            <span>/</span>
            <a href="{{ route('products.index') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors">Sách</a>
            <span>/</span>
            <span class="text-slate-700 dark:text-slate-300 font-semibold">Lịch sử thuê sách</span>
        </nav>

        <!-- Tiêu đề & Giới thiệu -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-700 dark:text-white flex items-center gap-2.5">
                    <svg class="w-7 h-7 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Lịch sử thuê sách</span>
                </h1>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Tra cứu và xem lại các đơn thuê sách của bạn tại thư viện bằng số điện thoại hoặc mã đơn (#BR-...).
                </p>
            </div>

            @if (!auth()->check() || auth()->user()->role !== 'admin')
            <div class="flex items-center gap-2">
                <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white rounded-xl text-sm font-semibold shadow-sm hover:shadow transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    <span>Thuê thêm sách</span>
                </a>
            </div>
            @endif
        </div>

        <!-- Khung tra cứu & Bộ lọc tìm kiếm -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-4 sm:p-5 shadow-sm">
            @php
                $rawStatus = request('status', 'all');
                $normalizedStatus = match ($rawStatus) {
                    'Đang mượn (bổ sung mới)' => 'Đang mượn',
                    'Sắp hết hạn (≤ 1 ngày)' => 'Sắp hết hạn',
                    'RETURNED' => 'Đã trả',
                    'RETURNED_EARLY' => 'Trả sớm',
                    'OVERDUE' => 'Quá hạn',
                    default => $rawStatus,
                };

                $statusOptions = [
                    [
                        'value' => 'all',
                        'label' => 'Tất cả trạng thái',
                        'badge' => null,
                        'dot' => 'bg-slate-400 dark:bg-slate-500',
                        'ring' => 'ring-slate-300 dark:ring-slate-600',
                    ],
                    [
                        'value' => 'Chờ duyệt',
                        'label' => 'Chờ duyệt (Chờ thanh toán)',
                        'badge' => 'Cần duyệt',
                        'dot' => 'bg-amber-400 shadow-[0_0_6px_rgba(251,191,36,0.8)]',
                        'ring' => 'ring-amber-400/30',
                    ],
                    [
                        'value' => 'Đang mượn',
                        'label' => 'Đang mượn (bổ sung mới)',
                        'badge' => 'Mới',
                        'dot' => 'bg-emerald-400 shadow-[0_0_6px_rgba(52,211,153,0.8)]',
                        'ring' => 'ring-emerald-400/30',
                    ],
                    [
                        'value' => 'Đang thuê',
                        'label' => 'Đang thuê',
                        'badge' => null,
                        'dot' => 'bg-blue-400 shadow-[0_0_6px_rgba(96,165,250,0.8)]',
                        'ring' => 'ring-blue-400/30',
                    ],
                    [
                        'value' => 'Sắp hết hạn',
                        'label' => 'Sắp hết hạn (≤ 1 ngày)',
                        'badge' => null,
                        'dot' => 'bg-amber-500',
                        'ring' => 'ring-amber-400/40',
                    ],
                    [
                        'value' => 'Quá hạn',
                        'label' => 'Quá hạn',
                        'badge' => null,
                        'dot' => 'bg-rose-500',
                        'ring' => 'ring-rose-400/40',
                    ],
                    [
                        'value' => 'Trả sớm',
                        'label' => 'Trả sớm',
                        'badge' => null,
                        'dot' => 'bg-emerald-500',
                        'ring' => 'ring-emerald-400/40',
                    ],
                    [
                        'value' => 'Đã trả',
                        'label' => 'Đã trả',
                        'badge' => null,
                        'dot' => 'bg-teal-500',
                        'ring' => 'ring-teal-400/40',
                    ],
                    [
                        'value' => 'Từ chối',
                        'label' => 'Từ chối',
                        'badge' => null,
                        'dot' => 'bg-rose-400',
                        'ring' => 'ring-rose-400/30',
                    ],
                ];

                $currentOption = collect($statusOptions)->firstWhere('value', $normalizedStatus) ?? $statusOptions[0];
            @endphp

            <form method="GET" action="{{ route('rentals.index') }}" id="rentalFilterForm" class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" 
                           name="keyword" 
                           value="{{ request('keyword') }}" 
                           placeholder="Nhập số điện thoại, tên người thuê hoặc mã đơn (#BR-...)..." 
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/50 text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 transition">
                </div>

                <!-- Dropdown lọc Trạng thái Custom UI -->
                <div class="relative w-full sm:w-64 md:w-72" 
                     x-data="{
                         open: false,
                         selectedVal: '{{ $currentOption['value'] }}',
                         selectedLabel: '{{ addslashes($currentOption['label']) }}',
                         selectedDot: '{{ $currentOption['dot'] }}',
                         chooseStatus(val, label, dot) {
                             this.selectedVal = val;
                             this.selectedLabel = label;
                             this.selectedDot = dot;
                             this.open = false;
                             $nextTick(() => {
                                 const input = document.getElementById('statusFilterInput');
                                 if (input) {
                                     input.value = val;
                                 }
                                 const form = document.getElementById('rentalFilterForm');
                                 if (form) {
                                     form.submit();
                                 }
                             });
                         }
                     }"
                     @click.outside="open = false"
                     @keydown.escape.window="open = false">

                    <!-- Input ẩn đồng bộ dữ liệu vào form -->
                    <input type="hidden" name="status" id="statusFilterInput" :value="selectedVal" value="{{ $currentOption['value'] }}">

                    <!-- Trigger Button tuỳ chỉnh -->
                    <button type="button" 
                            @click="open = !open" 
                            :aria-expanded="open"
                            class="group w-full flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl border transition-all duration-200 cursor-pointer shadow-xs focus:outline-none"
                            :class="open 
                                ? 'bg-slate-100 dark:bg-slate-800 border-indigo-500/80 dark:border-indigo-500 ring-2 ring-indigo-500/20 dark:ring-indigo-500/30 shadow-md' 
                                : 'bg-slate-50/90 hover:bg-slate-100/90 dark:bg-slate-800/90 dark:hover:bg-slate-700/80 border-slate-200/90 dark:border-slate-700/80 hover:border-slate-300 dark:hover:border-slate-600 hover:shadow'">
                        
                        <div class="flex items-center gap-2.5 min-w-0 pr-1">
                            <!-- Indicator dot trạng thái -->
                            <span class="w-2.5 h-2.5 rounded-full flex-shrink-0 transition-colors duration-200 {{ $currentOption['dot'] }}"
                                  :class="selectedDot"></span>
                            
                            <!-- Nhãn trạng thái đang chọn -->
                            <span class="text-sm font-semibold text-slate-800 dark:text-slate-100 truncate"
                                  x-text="selectedLabel">
                                {{ $currentOption['label'] }}
                            </span>
                        </div>

                        <!-- Icon mũi tên dropdown xoay mượt -->
                        <div class="flex items-center text-slate-400 group-hover:text-slate-600 dark:text-slate-400 dark:group-hover:text-slate-200 transition-colors duration-200 flex-shrink-0">
                            <svg class="w-4 h-4 transition-transform duration-200 ease-out" 
                                 :class="open ? 'rotate-180 text-indigo-600 dark:text-indigo-400' : ''" 
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    </button>

                    <!-- Danh sách Dropdown Options Menu -->
                    <div x-show="open" 
                         x-cloak
                         x-transition:enter="transition ease-out duration-200 transform"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150 transform"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
                         class="absolute left-0 right-0 sm:right-auto sm:w-72 mt-2 z-50 p-1.5 rounded-2xl bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border border-slate-200/90 dark:border-slate-700/80 shadow-2xl shadow-slate-900/10 dark:shadow-black/60 overflow-hidden"
                         style="display: none;">
                        
                        <div class="px-2.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-400 border-b border-slate-100 dark:border-slate-800 mb-1 flex items-center justify-between">
                            <span>Lọc theo trạng thái</span>
                            <span class="text-[10px] font-normal lowercase text-slate-400 dark:text-slate-400">7 trạng thái</span>
                        </div>

                        <div class="space-y-0.5 max-h-72 overflow-y-auto">
                            @foreach ($statusOptions as $opt)
                                <button type="button"
                                        @click="chooseStatus('{{ $opt['value'] }}', '{{ addslashes($opt['label']) }}', '{{ $opt['dot'] }}')"
                                        class="group/item w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-sm transition-all duration-150 text-left cursor-pointer"
                                        :class="selectedVal === '{{ $opt['value'] }}' 
                                            ? 'bg-indigo-50/90 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 font-semibold shadow-xs' 
                                            : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100/80 dark:hover:bg-slate-800/80 hover:text-slate-700 dark:hover:text-white'">
                                    
                                    <div class="flex items-center gap-2.5 min-w-0 pr-2">
                                        <span class="w-2.5 h-2.5 rounded-full flex-shrink-0 {{ $opt['dot'] }} ring-2 {{ $opt['ring'] }} transition-transform duration-150 group-hover/item:scale-125"></span>
                                        <span class="truncate">
                                            {{ $opt['label'] }}
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-1.5 flex-shrink-0">
                                        @if (!empty($opt['badge']))
                                            <span class="text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded-md bg-gray-100 dark:bg-slate-800 text-[#2D3748] dark:text-slate-200 border border-gray-200 dark:border-slate-700">
                                                {{ $opt['badge'] }}
                                            </span>
                                        @endif

                                        <!-- Dấu tích checkmark khi đang chọn -->
                                        <span x-show="selectedVal === '{{ $opt['value'] }}'" class="text-emerald-600 dark:text-emerald-400">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </span>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="w-full sm:w-auto px-5 py-2.5 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white rounded-xl text-sm font-semibold shadow-xs hover:shadow transition flex items-center justify-center gap-2 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <span>Tra cứu</span>
                    </button>

                    @if(request()->filled('keyword') || (request()->filled('status') && request('status') !== 'all'))
                        <a href="{{ route('rentals.index') }}" class="px-3.5 py-2.5 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-400 rounded-xl text-sm font-semibold transition" title="Xóa bộ lọc">
                            ✕ Xóa
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Danh sách đơn thuê -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-sm overflow-hidden">
            @if ($rentals->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50/80 dark:bg-slate-800/60 text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider border-b border-slate-200 dark:border-slate-700">
                            <tr>
                                <th class="pl-6 sm:pl-8 pr-4 py-4 whitespace-nowrap">Mã đơn</th>
                                <th class="px-3 sm:px-4 py-4">Ấn phẩm sách</th>
                                <th class="px-3 sm:px-4 py-4 whitespace-nowrap">Người thuê</th>
                                <th class="px-3 sm:px-4 py-4 whitespace-nowrap">Thời hạn thuê</th>
                                <th class="px-3 sm:px-4 py-4 text-right whitespace-nowrap">Tổng tiền</th>
                                <th class="px-3 sm:px-4 py-4 text-center whitespace-nowrap">Trạng thái</th>
                                <th class="px-6 sm:px-8 py-4 text-center whitespace-nowrap">Hành động</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            @foreach ($rentals as $rental)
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
                                <tr id="rental-row-{{ $rental->id }}" class="hover:bg-slate-50/60 dark:hover:bg-slate-800/40 transition">
                                    <!-- Mã đơn -->
                                    <td class="pl-6 sm:pl-8 pr-4 py-4 whitespace-nowrap">
                                        <a href="{{ route('rentals.show', $rental->id) }}" class="font-mono font-bold text-slate-700 dark:text-white hover:underline">
                                            #BR-{{ str_pad($rental->id, 5, '0', STR_PAD_LEFT) }}
                                        </a>
                                        <div class="text-[11px] text-slate-400 mt-0.5">
                                            {{ $rental->created_at->format('d/m/Y H:i') }}
                                        </div>
                                    </td>

                                    <!-- Sách thuê -->
                                    <td class="px-3 sm:px-4 py-4">
                                        <div class="flex items-center gap-3">
                                            @if ($rental->product && $rental->product->image_url)
                                                <img src="{{ $rental->product->image_url }}" alt="{{ $rental->book_title }}" class="w-10 h-14 object-cover rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                                            @else
                                                <div class="w-10 h-14 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-500 flex items-center justify-center font-bold text-xs shrink-0">
                                                    📖
                                                </div>
                                            @endif
                                            <div class="min-w-0">
                                                @if ($rental->product_id)
                                                    <a href="{{ route('products.show', $rental->product_id) }}" class="font-bold text-slate-700 dark:text-white hover:text-slate-600 dark:hover:text-slate-300 transition line-clamp-1">
                                                        {{ $rental->book_title }}
                                                    </a>
                                                @else
                                                    <span class="font-bold text-slate-700 dark:text-white line-clamp-1">{{ $rental->book_title }}</span>
                                                @endif
                                                <div class="text-xs text-slate-400 mt-0.5">
                                                    Đơn giá: {{ number_format($rental->daily_rate, 0, ',', '.') }} ₫/ngày
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    <!-- Người thuê -->
                                    <td class="px-3 sm:px-4 py-4 whitespace-nowrap">
                                        <div class="font-bold text-slate-700 dark:text-white">{{ $rental->renter_name }}</div>
                                        @if ($rental->renter_phone)
                                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                                <span>{{ $rental->renter_phone }}</span>
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Thời hạn thuê -->
                                    <td class="px-3 sm:px-4 py-4 whitespace-nowrap">
                                        <div class="font-semibold text-slate-800 dark:text-slate-200">
                                            {{ $rental->start_date->format('d/m/Y') }} → {{ $rental->end_date->format('d/m/Y') }}
                                        </div>
                                        <div class="text-xs text-amber-600 dark:text-amber-400 font-bold mt-0.5">
                                            Thời gian: {{ $rental->rental_days }} ngày
                                        </div>
                                    </td>

                                    <!-- Tổng tiền -->
                                    <td class="px-3 sm:px-4 py-4 whitespace-nowrap text-right font-black">
                                        @if ($rental->total_price == 0)
                                            <span class="text-emerald-600 dark:text-emerald-400 font-bold text-xs px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800">0 ₫ (Miễn phí)</span>
                                        @else
                                            <span class="text-slate-700 dark:text-white">{{ number_format($rental->total_price, 0, ',', '.') }} ₫</span>
                                        @endif
                                    </td>

                                    <!-- Trạng thái (Badge thời gian) -->
                                    <td class="rental-status-cell px-3 sm:px-4 py-4 whitespace-nowrap text-center">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border {{ $rental->status_badge_classes }}">
                                            @if ($rental->effective_status === 'Chờ duyệt')
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400 shadow-[0_0_6px_rgba(251,191,36,0.8)] animate-pulse"></span>
                                            @elseif ($rental->effective_status === 'Từ chối')
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            @elseif ($rental->effective_status === 'Quá hạn')
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-400 shadow-[0_0_6px_rgba(251,113,133,0.8)] animate-pulse"></span>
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

                                        @if ($rental->time_description)
                                            <div class="text-[11px] {{ $rental->effective_status === 'Quá hạn' ? 'text-rose-500 font-semibold' : ($rental->effective_status === 'Sắp hết hạn' ? 'text-amber-600 dark:text-amber-400 font-medium' : ($rental->effective_status === 'Chờ duyệt' ? 'text-amber-600 dark:text-amber-400 font-medium' : 'text-slate-400')) }} mt-1">
                                                {{ $rental->time_description }}
                                            </div>
                                        @endif
                                    </td>

                                    <!-- Hành động -->
                                    <td class="px-6 sm:px-8 py-4 whitespace-nowrap text-center">
                                         <div class="flex items-center justify-center gap-1.5 flex-nowrap">
                                             @if ($rental->status === 'Chờ duyệt' && auth()->check() && auth()->user()->role === 'admin')
                                                 <form action="{{ route('rentals.approve', $rental->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Xác nhận đã nhận chuyển khoản và DUYỆT đơn thuê #{{ $rental->id }}?')">
                                                     @csrf
                                                     @method('PATCH')
                                                     <button type="submit" 
                                                             class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs hover:shadow transition cursor-pointer" 
                                                             title="Xác nhận đã nhận tiền và duyệt đơn">
                                                         <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                         <span>Duyệt</span>
                                                     </button>
                                                 </form>

                                                 <form action="{{ route('rentals.reject', $rental->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Từ chối đơn thuê #{{ $rental->id }} và hoàn lại số lượng sách vào kho?')">
                                                     @csrf
                                                     @method('PATCH')
                                                     <button type="submit" 
                                                             class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs hover:shadow transition cursor-pointer" 
                                                             title="Từ chối đơn thuê sách này">
                                                         <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                         <span>Từ chối</span>
                                                     </button>
                                                 </form>
                                             @endif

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
                                                         class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs hover:shadow transition cursor-pointer" 
                                                         title="Gia hạn thêm thời gian thuê">
                                                     <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                         <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                     </svg>
                                                     <span>Gia hạn</span>
                                                 </button>

                                                 <button type="button" 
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
                                                         class="btn-return-book shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs hover:shadow transition cursor-pointer" 
                                                         title="Bấm để xác nhận trả sách và hoàn lại tồn kho">
                                                     <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                         <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                     </svg>
                                                     <span>Trả sách</span>
                                                 </button>
                                             @endif

                                             @if ($rental->product_id && $rental->status !== 'Chờ duyệt' && $rental->status !== 'Từ chối')
                                                 <a href="{{ route('products.read', $rental->product_id) }}" class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-teal-50 dark:bg-teal-950/60 text-teal-600 dark:text-teal-400 border border-teal-200 dark:border-teal-800 hover:bg-teal-100 dark:hover:bg-teal-900/60 text-xs font-bold transition" title="Đọc sách trực tuyến">
                                                     <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                                     <span>Đọc</span>
                                                 </a>
                                             @endif

                                             <a href="{{ route('rentals.show', $rental->id) }}" @click="if (window.cleanupAllModalsAndBackdrops) window.cleanupAllModalsAndBackdrops()" class="shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs font-bold hover:bg-slate-200 dark:hover:bg-slate-700 transition" title="{{ (auth()->check() && auth()->user()->role === 'admin') ? 'Kiểm tra phiếu' : 'Xem phiếu thuê' }}">
                                                 <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                 <span>{{ (auth()->check() && auth()->user()->role === 'admin') ? 'Kiểm tra phiếu' : 'Xem phiếu' }}</span>
                                             </a>
                                         </div>
                                     </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($rentals->hasPages())
                    <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                        {{ $rentals->links() }}
                    </div>
                @endif
            @else
                <!-- Trạng thái trống / Không tìm thấy -->
                <div class="p-12 text-center space-y-4">
                    <div class="w-16 h-16 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-500 mx-auto flex items-center justify-center">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-800 dark:text-slate-200">
                            @if(request()->filled('keyword'))
                                Không tìm thấy đơn thuê nào khớp với "{{ request('keyword') }}"
                            @else
                                Chưa có đơn thuê sách nào trong hệ thống
                            @endif
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-md mx-auto">
                            @if(request()->filled('keyword'))
                                Hãy kiểm tra lại số điện thoại hoặc mã đơn, hoặc thử tìm kiếm với từ khóa khác.
                            @else
                                Bạn có thể duyệt qua kho sách và bấm nút "Thuê sách" để bắt đầu trải nghiệm dịch vụ.
                            @endif
                        </p>
                    </div>
                    <div class="pt-2 flex items-center justify-center gap-3">
                        @if(request()->filled('keyword') || request()->filled('status'))
                            <a href="{{ route('rentals.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                                Xóa bộ lọc tìm kiếm
                            </a>
                        @endif
                        <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white text-xs sm:text-sm font-semibold shadow-xs transition">
                            Khám phá kho sách
                        </a>
                    </div>
                </div>
            @endif
        </div>

        <!-- Hidden Form để Submit Fallback khi cần -->
        <form id="return-rental-form" method="POST" style="display: none;">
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
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-200 transform"
                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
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

    <!-- Alpine.js script quản lý Popup Modal Trả sách & Gia hạn -->
    <script>
        function rentalManager() {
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

                    const form = document.getElementById('return-rental-form');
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

                        // Cập nhật lại giao diện ngay lập tức
                        const row = document.getElementById(`rental-row-${this.selectedRental.id}`);
                        if (row) {
                            const statusCell = row.querySelector('.rental-status-cell');
                            if (statusCell) {
                                const newStatus = data.status || 'Đã trả';
                                const isEarly = newStatus === 'Trả sớm';
                                statusCell.innerHTML = `
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border bg-gray-100 dark:bg-slate-800 border-gray-200 dark:border-slate-700 text-[#2D3748] dark:text-slate-200">
                                        <svg class="w-3.5 h-3.5 ${isEarly ? 'text-emerald-500 dark:text-emerald-400' : 'text-teal-400'}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span>${newStatus}</span>
                                    </span>
                                    <div class="text-[11px] text-slate-400 mt-1">Đã trả: Hôm nay</div>
                                `;
                            }
                            const returnBtn = row.querySelector('.btn-return-book');
                            if (returnBtn) {
                                returnBtn.remove();
                            }
                        }

                        // Hiển thị thông báo thành công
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
