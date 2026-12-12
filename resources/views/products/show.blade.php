@extends('layouts.app') 
 
@section('title', 'Chi tiết: ' . $product->name . ' - THƯ VIỆN') 
 
@section('content') 
    <style>
        @keyframes qrScanLaser {
            0% { top: 0%; opacity: 0; }
            15% { opacity: 1; }
            85% { opacity: 1; }
            100% { top: 96%; opacity: 0; }
        }
        .animate-scan-beam {
            animation: qrScanLaser 2.6s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        }
    </style>
    <script>
        function productDetail() {
            return {
                borrowModalOpen: false,
                rentModalOpen: false,
                rentSuccessModalOpen: @json((bool) session('rent_success')),
                borrowSuccessModalOpen: @json((bool) session('borrow_request_sent')),
                borrowRequestData: @json(session('borrow_request')),
                hasReadAccess: @json((bool) ($hasReadAccess ?? false)),
                hasPendingBorrow: @json((bool) ($hasPendingBorrow ?? false)),
                hasPendingRental: @json((bool) ($hasPendingRental ?? false)),
                borrowCooldown: @json($borrowCooldown),
                cooldownModalOpen: false,
                cooldownData: @json($borrowCooldown),
                loginRequiredModalOpen: false,
                init() {
                    this.$watch('borrowModalOpen', () => this.syncScrollLock());
                    this.$watch('rentModalOpen', () => this.syncScrollLock());
                    this.$watch('rentSuccessModalOpen', () => this.syncScrollLock());
                    this.$watch('borrowSuccessModalOpen', () => this.syncScrollLock());
                    this.$watch('loginRequiredModalOpen', () => this.syncScrollLock());
                    this.$watch('cooldownModalOpen', () => this.syncScrollLock());
                    this.syncScrollLock();
                },
                syncScrollLock() {
                    const isOpen = this.borrowModalOpen || this.rentModalOpen || this.rentSuccessModalOpen || this.borrowSuccessModalOpen || this.loginRequiredModalOpen || this.cooldownModalOpen;
                    document.body.classList.toggle('overflow-hidden', Boolean(isOpen));
                    if (!isOpen && window.cleanupAllModalsAndBackdrops) {
                        window.cleanupAllModalsAndBackdrops();
                    }
                },
                isAuthenticated: @json(auth()->check()),
                loginUrl: @json(route('login', ['redirect' => route('products.show', $product->id)])),
                registerUrl: @json(route('register')),
                isSubmittingRent: false,
                isSubmittingBorrow: false,
                currentStock: @json($product->stock),
                handleBorrowClick() {
                    if (!this.isAuthenticated) {
                        window.location.href = this.loginUrl;
                        return;
                    }
                    if (this.borrowCooldown && this.borrowCooldown.in_cooldown) {
                        this.cooldownData = this.borrowCooldown;
                        this.cooldownModalOpen = true;
                        return;
                    }
                    this.borrowNow();
                },
                handleRentClick() {
                    if (!this.isAuthenticated) {
                        window.location.href = this.loginUrl;
                        return;
                    }
                    this.rentModalOpen = true;
                },
                rentalDays: 7,
                dailyRate: @json($product->daily_rental_rate),
                bookPrice: @json((float) $product->price),
                startDate: @json(date('Y-m-d')),
                borrowDate: @json(old('borrow_date', date('Y-m-d'))),
                renterName: @json(old('renter_name', Auth::user()?->name ?? '')),
                renterPhone: @json(old('renter_phone', Auth::user()?->phone ?? '')),
                copiedField: '',
                copyText(text, fieldName) {
                    if (!text && text !== 0) return;
                    try {
                        navigator.clipboard.writeText(String(text).trim());
                        this.copiedField = fieldName;
                        setTimeout(() => { this.copiedField = ''; }, 2000);
                    } catch (e) {}
                },
                get transferContent() {
                    const phone = this.renterPhone ? String(this.renterPhone).trim() : (this.renterName ? String(this.renterName).replace(/\s+/g, '') : 'TV');
                    return `THUE SP{{ $product->id }} ${phone}`;
                },
                calculateDueDate(dateStr) {
                    if (!dateStr) return '';
                    const parts = dateStr.split('-');
                    if (parts.length !== 3) return '';
                    const d = new Date(parts[0], parts[1] - 1, parts[2]);
                    d.setDate(d.getDate() + 2);
                    const year = d.getFullYear();
                    const month = String(d.getMonth() + 1).padStart(2, '0');
                    const day = String(d.getDate()).padStart(2, '0');
                    return `${year}-${month}-${day}`;
                },
                get dueDate() {
                    return this.calculateDueDate(this.borrowDate);
                },
                rentalSuccessData: @json(session('rental')),
                rentalSuccessUrl: @json(session('rental_url') ?? (session('rental') ? route('rentals.show', session('rental')->id) : '')),
                calculateEndDate(start, days) {
                    if (!start) return '';
                    const d = new Date(start);
                    d.setDate(d.getDate() + parseInt(days || 0));
                    return d.toISOString().split('T')[0];
                },
                get bookEffectivePrice() {
                    if (this.bookPrice > 0) return this.bookPrice;
                    if (this.dailyRate > 0) return this.dailyRate / 0.03;
                    return 0;
                },
                get first7Days() {
                    const days = Math.max(0, parseInt(this.rentalDays) || 0);
                    return Math.min(days, 7);
                },
                get extraDays() {
                    const days = Math.max(0, parseInt(this.rentalDays) || 0);
                    return Math.max(0, days - 7);
                },
                get first7Fee() {
                    return Math.round(this.bookEffectivePrice * 0.03 * this.first7Days);
                },
                get extraFee() {
                    return Math.round(this.bookEffectivePrice * 0.02 * this.extraDays);
                },
                get totalPrice() {
                    return this.first7Fee + this.extraFee;
                },
                formatCurrency(amount) {
                    return new Intl.NumberFormat('vi-VN').format(amount || 0) + ' ₫';
                },
                borrowNow() {
                    if (this.currentStock <= 0) {
                        alert('Sách này hiện đã hết hàng trong kho, không thể mượn!');
                        return;
                    }

                    this.isSubmittingBorrow = true;
                    const today = new Date().toISOString().split('T')[0];
                    const dueDate = this.calculateDueDate(today);

                    const formData = new FormData();
                    formData.append('_token', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
                    formData.append('reader_name', @json(Auth::user()?->name ?? 'Bạn đọc thư viện'));
                    formData.append('borrow_date', today);
                    formData.append('due_date', dueDate);
                    formData.append('rental_days', '2');
                    formData.append('note', 'Mượn sách ngay');

                    fetch('{{ route('products.borrow', $product->id) }}', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: formData
                    })
                    .then(res => {
                        if (!res.ok) {
                            return res.json().then(data => { throw data; });
                        }
                        return res.json();
                    })
                    .then(data => {
                        this.isSubmittingBorrow = false;
                        this.borrowModalOpen = false;

                        if (data.is_borrow_request) {
                            this.borrowRequestData = data.borrow_request;
                            this.hasPendingBorrow = true;
                            this.borrowSuccessModalOpen = true;
                        } else {
                            if (typeof data.stock !== 'undefined') {
                                this.currentStock = data.stock;
                            }
                            this.rentalSuccessData = data.rental;
                            this.rentalSuccessUrl = data.rental_url;
                            this.rentSuccessModalOpen = true;
                        }
                    })
                    .catch(err => {
                        this.isSubmittingBorrow = false;
                        if (err && err.in_cooldown) {
                            this.borrowCooldown = err;
                            this.cooldownData = err;
                            this.cooldownModalOpen = true;
                        } else if (err && err.errors) {
                            const msgs = Object.values(err.errors).flat().join('\n');
                            alert(msgs);
                        } else if (err && err.message) {
                            alert(err.message);
                        } else {
                            alert('Có lỗi xảy ra khi xử lý gửi yêu cầu mượn sách. Vui lòng thử lại!');
                        }
                    });
                },
                submitBorrowForm(e) {
                    e.preventDefault();
                    this.isSubmittingBorrow = true;
                    const form = e.target;
                    const formData = new FormData(form);

                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: formData
                    })
                    .then(res => {
                        if (!res.ok) {
                            return res.json().then(data => { throw data; });
                        }
                        return res.json();
                    })
                    .then(data => {
                        this.isSubmittingBorrow = false;
                        this.borrowModalOpen = false;

                        if (data.is_borrow_request) {
                            this.borrowRequestData = data.borrow_request;
                            this.hasPendingBorrow = true;
                            this.borrowSuccessModalOpen = true;
                        } else {
                            if (typeof data.stock !== 'undefined') {
                                this.currentStock = data.stock;
                            }
                            this.rentalSuccessData = data.rental;
                            this.rentalSuccessUrl = data.rental_url;
                            this.rentSuccessModalOpen = true;
                        }
                    })
                    .catch(err => {
                        this.isSubmittingBorrow = false;
                        if (err && err.in_cooldown) {
                            this.borrowCooldown = err;
                            this.cooldownData = err;
                            this.borrowModalOpen = false;
                            this.cooldownModalOpen = true;
                        } else if (err && err.errors) {
                            const msgs = Object.values(err.errors).flat().join('\n');
                            alert(msgs);
                        } else if (err && err.message) {
                            alert(err.message);
                        } else {
                            form.submit();
                        }
                    });
                },
                submitRentForm(e) {
                    e.preventDefault();
                    this.isSubmittingRent = true;
                    const form = e.target;
                    const formData = new FormData(form);

                    fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                        },
                        body: formData
                    })
                    .then(res => {
                        if (!res.ok) {
                            return res.json().then(data => { throw data; });
                        }
                        return res.json();
                    })
                    .then(data => {
                        this.isSubmittingRent = false;
                        // 1. Đóng popup thuê sách
                        this.rentModalOpen = false;

                        // 2. Trừ tồn kho và cập nhật ngay lập tức trên UI
                        if (typeof data.stock !== 'undefined') {
                            this.currentStock = data.stock;
                        }

                        // 3. Ghi nhận dữ liệu đơn thuê vừa tạo (Chờ duyệt)
                        this.rentalSuccessData = data.rental;
                        this.rentalSuccessUrl = data.rental_url;
                        this.hasReadAccess = false;
                        this.hasPendingRental = true;
                        this.hasPendingBorrow = false;

                        // 4. Hiển thị popup/modal thông báo 'Đã gửi yêu cầu thuê sách!'
                        this.rentSuccessModalOpen = true;
                    })
                    .catch(err => {
                        this.isSubmittingRent = false;
                        if (err && err.errors) {
                            const msgs = Object.values(err.errors).flat().join('\n');
                            alert(msgs);
                        } else if (err && err.message) {
                            alert(err.message);
                        } else {
                            form.submit();
                        }
                    });
                }
            };
        }
    </script>

    @php
        $prevUrl = $previousProduct ? route('products.show', array_filter(['product' => $previousProduct->id, 'category' => request('category')])) : null;
        $nextUrl = $nextProduct ? route('products.show', array_filter(['product' => $nextProduct->id, 'category' => request('category')])) : null;
    @endphp

    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8" 
         x-data="productDetail()"
         @keydown.arrow-left.window="if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) && {{ $prevUrl ? 'true' : 'false' }}) { window.location.href = '{{ $prevUrl }}'; }"
         @keydown.arrow-right.window="if (!['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) && {{ $nextUrl ? 'true' : 'false' }}) { window.location.href = '{{ $nextUrl }}'; }"> 

        <!-- Breadcrumb Navigation --> 
        <nav class="flex items-center gap-2 text-xs sm:text-sm font-medium text-slate-400" aria-label="Breadcrumb"> 
            <a href="{{ route('dashboard') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Trang chủ</span>
            </a> 
            <span>/</span> 
            <a href="{{ route('products.index') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors">Sách</a>
            <span>/</span>
            <span class="text-slate-700 dark:text-slate-300 font-semibold">Chi tiết #{{ $product->id }}</span> 
        </nav> 

        <!-- Alert Notifications -->
        @if (session('success'))
            <div class="flex items-center gap-3 p-4 sm:p-5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-800 rounded-2xl text-emerald-800 dark:text-emerald-300 text-sm sm:text-base shadow-xs animate-fade-in">
                <div class="w-9 h-9 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div class="font-bold flex-1">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="flex items-center gap-3 p-4 sm:p-5 bg-rose-50 dark:bg-rose-950/40 border border-rose-200/80 dark:border-rose-800 rounded-2xl text-rose-800 dark:text-rose-300 text-sm sm:text-base shadow-xs animate-fade-in">
                <div class="w-9 h-9 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>
                <div class="font-bold flex-1">{{ session('error') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 sm:p-5 bg-rose-50 dark:bg-rose-950/40 border border-rose-200/80 dark:border-rose-800 rounded-2xl text-rose-800 dark:text-rose-300 text-sm sm:text-base shadow-xs animate-fade-in">
                <div class="font-extrabold mb-1.5 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Đã xảy ra lỗi vui lòng kiểm tra lại:</span>
                </div>
                <ul class="list-disc list-inside space-y-1 text-xs sm:text-sm pl-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="book-detail-animated bg-white dark:bg-slate-900 p-6 sm:p-10 lg:p-12 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm transition-colors relative"> 
            <!-- 2 Nút điều hướng Sách Trước / Sách Tiếp Theo dạng Viên Thuốc (Pill Shape) đẩy hoàn toàn ra ngoài mép Khung Chi Tiết Sách -->
            @if ($previousProduct)
                <a href="{{ $prevUrl }}" 
                   class="group absolute -left-10 sm:-left-12 lg:-left-12 top-1/2 -translate-y-1/2 z-30 w-8 sm:w-9 h-14 sm:h-16 rounded-full flex items-center justify-center bg-slate-900/85 dark:bg-slate-800/90 backdrop-blur-md border border-slate-700/70 hover:border-amber-400 text-amber-400 shadow-xl shadow-black/20 hover:scale-105 hover:bg-amber-500 hover:text-black transition-all duration-200 cursor-pointer"
                   title="Sách trước: {{ $previousProduct->name }}"
                   aria-label="Sách trước: {{ $previousProduct->name }}">
                    <svg class="w-4.5 h-4.5 sm:w-5 sm:h-5 transition-transform group-hover:-translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                    </svg>

                    <!-- Tooltip Preview Sách Trước -->
                    <div class="pointer-events-none absolute left-full ml-3 top-1/2 -translate-y-1/2 opacity-0 -translate-x-2 group-hover:opacity-100 group-hover:translate-x-0 transition-all duration-200 z-40 hidden sm:flex items-center gap-3 p-2.5 bg-slate-900/95 dark:bg-slate-850/95 border border-slate-700/90 rounded-2xl shadow-2xl backdrop-blur-md min-w-[220px] max-w-[280px]">
                        @if ($previousProduct->image_url)
                            <img src="{{ $previousProduct->image_url }}" alt="{{ $previousProduct->name }}" class="w-10 h-14 object-cover rounded-lg shadow shrink-0 border border-slate-700">
                        @else
                            <div class="w-10 h-14 rounded-lg bg-slate-800 text-slate-400 flex items-center justify-center shrink-0 border border-slate-700 text-xs">📖</div>
                        @endif
                        <div class="min-w-0 text-left">
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-400 uppercase tracking-wider">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                Sách trước
                            </span>
                            <p class="text-xs font-semibold text-white truncate mt-0.5" title="{{ $previousProduct->name }}">{{ $previousProduct->name }}</p>
                            <p class="text-[11px] text-slate-400 truncate mt-0.5">{{ number_format($previousProduct->price, 0, ',', '.') }} đ</p>
                        </div>
                    </div>
                </a>
            @else
                <button disabled 
                        class="absolute -left-10 sm:-left-12 lg:-left-12 top-1/2 -translate-y-1/2 z-30 w-8 sm:w-9 h-14 sm:h-16 rounded-full flex items-center justify-center bg-slate-900/40 dark:bg-slate-800/40 backdrop-blur-sm border border-slate-800 text-slate-500 opacity-40 cursor-not-allowed select-none transition-all"
                        title="Đã ở cuốn sách đầu tiên"
                        aria-label="Đã ở cuốn sách đầu tiên">
                    <svg class="w-4.5 h-4.5 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>
            @endif

            <!-- NÚT ĐIỀU HƯỚNG SÁCH TIẾP THEO (NEXT BOOK) dạng Viên Thuốc (Pill Shape) -->
            @if ($nextProduct)
                <a href="{{ $nextUrl }}" 
                   class="group absolute -right-10 sm:-right-12 lg:-right-12 top-1/2 -translate-y-1/2 z-30 w-8 sm:w-9 h-14 sm:h-16 rounded-full flex items-center justify-center bg-slate-900/85 dark:bg-slate-800/90 backdrop-blur-md border border-slate-700/70 hover:border-amber-400 text-amber-400 shadow-xl shadow-black/20 hover:scale-105 hover:bg-amber-500 hover:text-black transition-all duration-200 cursor-pointer"
                   title="Sách tiếp: {{ $nextProduct->name }}"
                   aria-label="Sách tiếp: {{ $nextProduct->name }}">
                    <svg class="w-4.5 h-4.5 sm:w-5 sm:h-5 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                    </svg>

                    <!-- Tooltip Preview Sách Tiếp Theo -->
                    <div class="pointer-events-none absolute right-full mr-3 top-1/2 -translate-y-1/2 opacity-0 translate-x-2 group-hover:opacity-100 group-hover:translate-x-0 transition-all duration-200 z-40 hidden sm:flex items-center gap-3 p-2.5 bg-slate-900/95 dark:bg-slate-850/95 border border-slate-700/90 rounded-2xl shadow-2xl backdrop-blur-md min-w-[220px] max-w-[280px]">
                        <div class="min-w-0 text-right">
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-400 uppercase tracking-wider">
                                Sách tiếp
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </span>
                            <p class="text-xs font-semibold text-white truncate mt-0.5" title="{{ $nextProduct->name }}">{{ $nextProduct->name }}</p>
                            <p class="text-[11px] text-slate-400 truncate mt-0.5">{{ number_format($nextProduct->price, 0, ',', '.') }} đ</p>
                        </div>
                        @if ($nextProduct->image_url)
                            <img src="{{ $nextProduct->image_url }}" alt="{{ $nextProduct->name }}" class="w-10 h-14 object-cover rounded-lg shadow shrink-0 border border-slate-700">
                        @else
                            <div class="w-10 h-14 rounded-lg bg-slate-800 text-slate-400 flex items-center justify-center shrink-0 border border-slate-700 text-xs">📖</div>
                        @endif
                    </div>
                </a>
            @else
                <button disabled 
                        class="absolute -right-10 sm:-right-12 lg:-right-12 top-1/2 -translate-y-1/2 z-30 w-8 sm:w-9 h-14 sm:h-16 rounded-full flex items-center justify-center bg-slate-900/40 dark:bg-slate-800/40 backdrop-blur-sm border border-slate-800 text-slate-500 opacity-40 cursor-not-allowed select-none transition-all"
                        title="Đã ở cuốn sách cuối cùng"
                        aria-label="Đã ở cuốn sách cuối cùng">
                    <svg class="w-4.5 h-4.5 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            @endif 
            <!-- Phần thông tin trên cùng kết hợp Ảnh sản phẩm dạng Grid rộng rãi -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 pb-8 lg:pb-10 border-b border-slate-100 dark:border-slate-800">
                <!-- Cột 1: Ảnh bìa sách/sản phẩm (Chiếm 4 cột trên màn hình lớn) -->
                <div class="lg:col-span-5 xl:col-span-4 flex flex-col items-center justify-start">
                    <div class="w-full max-w-sm lg:max-w-none aspect-[3/4] rounded-3xl overflow-hidden border border-slate-200/90 dark:border-slate-700/80 shadow-md bg-slate-50 dark:bg-slate-800 flex items-center justify-center relative group"
                         data-book-card="true"
                         data-book-id="{{ $product->id }}"
                         id="product-detail-cover">
                        @if ($product->image_url)
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=600&auto=format&fit=crop&q=80';" class="w-full h-full object-cover transition-transform duration-250 ease group-hover:scale-[1.03]">
                        @else
                            <div class="flex flex-col items-center justify-center text-slate-400 dark:text-slate-500 p-6 text-center">
                                <div class="w-20 h-20 rounded-3xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 flex items-center justify-center mb-3 shadow-inner">
                                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                </div>
                                <span class="text-sm font-semibold text-slate-500 dark:text-slate-400">Chưa có ảnh bìa</span>
                            </div>
                        @endif

                        <!-- Nhãn Sách Hot (Badge) góc trên bên trái -->
                        @if ($product->hot_badge)
                            <div class="absolute top-3.5 left-3.5 z-10 pointer-events-none">
                                @if ($product->hot_badge === 'Hot Tuần')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-amber-400 text-slate-950 border border-amber-300/90 shadow-sm uppercase tracking-wide">
                                        <svg class="w-3.5 h-3.5 shrink-0 text-red-600" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.176 7.547 7.547 0 01-1.705-1.715.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.578 3.75 3.75 0 013.255 3.75z" clip-rule="evenodd" />
                                        </svg>
                                        <span>Hot Tuần</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-rose-600 text-white border border-rose-400/60 shadow-sm uppercase tracking-wide">
                                        <svg class="w-3.5 h-3.5 shrink-0 text-amber-300" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.176 7.547 7.547 0 01-1.705-1.715.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.578 3.75 3.75 0 013.255 3.75z" clip-rule="evenodd" />
                                        </svg>
                                        <span>Hot Tháng</span>
                                    </span>
                                @endif
                            </div>
                        @endif

                        <!-- Nút Tim (Yêu thích) góc trên bên phải bìa sách -->
                        @if (!auth()->check() || auth()->user()->role !== 'admin')
                        @guest
                        <a href="{{ route('login', ['redirect' => route('products.show', $product->id)]) }}"
                           data-favorite-action="$store.favorites.toggle({{ $product->id }}, '{{ addslashes($product->name) }}')"
                           class="absolute top-3.5 right-3.5 z-10 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/90 dark:bg-slate-900/90 hover:bg-white dark:hover:bg-slate-800 backdrop-blur-md shadow-md border border-slate-200/80 dark:border-slate-700/80 flex items-center justify-center transition-all duration-200 hover:scale-110 active:scale-90 cursor-pointer group/heart"
                           title="Lưu sách yêu thích (Yêu cầu đăng nhập)"
                           aria-label="Lưu sách yêu thích">
                            <svg class="w-4.5 h-4.5 sm:w-5 sm:h-5 transition-all duration-200 fill-none text-slate-400 dark:text-slate-400 group-hover/heart:text-rose-500" 
                                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                            </svg>
                        </a>
                        @else
                        <button type="button" 
                                @click.prevent.stop="$store.favorites.toggle({{ $product->id }}, '{{ addslashes($product->name) }}')"
                                class="absolute top-3.5 right-3.5 z-10 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/90 dark:bg-slate-900/90 hover:bg-white dark:hover:bg-slate-800 backdrop-blur-md shadow-md border border-slate-200/80 dark:border-slate-700/80 flex items-center justify-center transition-all duration-200 hover:scale-110 active:scale-90 cursor-pointer group/heart"
                                :title="$store.favorites.has({{ $product->id }}) ? 'Bỏ lưu yêu thích' : 'Lưu sách yêu thích'"
                                aria-label="Lưu sách yêu thích">
                            <svg class="w-4.5 h-4.5 sm:w-5 sm:h-5 transition-all duration-200" 
                                 :class="$store.favorites.has({{ $product->id }}) ? 'fill-rose-500 text-rose-500 scale-110' : 'fill-none text-slate-400 dark:text-slate-400 group-hover/heart:text-rose-500'" 
                                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                            </svg>
                        </button>
                        @endguest
                        @endif
                    </div>
                </div>

                <!-- Cột 2: Tiêu đề, Đơn giá, Tồn kho & 2 Nút hành động nổi bật -->
                <div class="lg:col-span-7 xl:col-span-8 flex flex-col justify-between space-y-6">
                    <div class="space-y-6">
                        <!-- Badges phân loại, mã sách & tình trạng kho -->
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-1.5 rounded-full">
                                Mã sách #{{ $product->id }}
                            </span>
                            @if ($product->category)
                                <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-1.5 rounded-full hover:text-slate-700 dark:hover:text-white hover:border-slate-400 dark:hover:border-slate-600 transition">
                                    @if ($product->category->isLiterature())
                                        <x-icon-book-literature class="w-3.5 h-3.5 object-contain" variant="adaptive" alt="" />
                                    @elseif ($product->category->isScience())
                                        <x-icon-science-flask class="w-3.5 h-3.5 object-contain" variant="adaptive" alt="" />
                                    @elseif ($product->category->isEncyclopedia())
                                        <x-icon-encyclopedia-books class="w-3.5 h-3.5 object-contain" variant="adaptive" alt="" />
                                    @elseif ($product->category->isDetective())
                                        <x-icon-detective-hat class="w-3.5 h-3.5 object-contain" variant="adaptive" alt="" />
                                    @else
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                    @endif
                                    <span>{{ $product->category->name }}</span>
                                </a>
                            @endif
                            <span x-show="currentStock > 0" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/60"> 
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> 
                                <span>Còn <span x-text="currentStock">{{ $product->stock }}</span> cuốn trong kho</span> 
                            </span> 
                            <span x-show="currentStock <= 0" style="display: none;" class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs sm:text-sm font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200/60 dark:border-rose-800/60"> 
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span> 
                                <span>Tạm hết hàng</span> 
                            </span> 
                        </div>

                        <!-- Tên sách: Phóng to kích thước chữ font-size nổi bật -->
                        <div>
                            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-slate-700 dark:text-white tracking-tight leading-tight">
                                {{ $product->name }}
                            </h1>
                            @if ($product->author)
                                <div class="text-sm sm:text-base text-slate-600 dark:text-slate-300 mt-2 flex items-center gap-1.5 font-medium">
                                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    <span>Tác giả: <strong class="text-slate-700 dark:text-white font-bold">{{ $product->author }}</strong></span>
                                </div>
                            @endif
                        </div>

                        <!-- Bảng giá bán & giá thuê: Phóng to kích thước chữ, padding rộng rãi và nổi bật -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-5 sm:p-6 lg:p-7 rounded-2xl bg-slate-50/90 dark:bg-slate-800/70 border border-slate-200/80 dark:border-slate-700/80 shadow-xs">
                            <div class="space-y-1">
                                <div class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider">
                                    Đơn giá bán lẻ
                                </div>
                                <div class="text-3xl sm:text-4xl lg:text-5xl font-black text-slate-700 dark:text-white tracking-tight">
                                    {{ number_format($product->price, 0, ',', '.') }}<span class="text-base sm:text-xl text-slate-500 dark:text-slate-400 font-semibold ml-1.5">₫</span>
                                </div>
                            </div>
                            <div class="sm:border-l border-slate-200 dark:border-slate-700 sm:pl-6 pt-3 sm:pt-0 border-t sm:border-t-0 space-y-1">
                                <div class="text-xs sm:text-sm text-amber-600 dark:text-amber-400 uppercase font-bold tracking-wider">
                                    Phí thuê theo ngày
                                </div>
                                <div class="text-3xl sm:text-4xl lg:text-5xl font-black text-amber-600 dark:text-amber-400 tracking-tight">
                                    {{ number_format($product->daily_rental_rate, 0, ',', '.') }}<span class="text-base sm:text-xl text-slate-500 dark:text-slate-400 font-semibold ml-1.5">₫/ngày</span>
                                </div>
                                <p class="text-xs text-amber-700 dark:text-amber-400 font-medium">Chuẩn 3%/ngày • Từ ngày 8: chỉ 2%/ngày</p>
                            </div>
                        </div>

                        <!-- Vùng Đọc sách trực tuyến E-Book Reader -->
                        <div class="pt-2 w-full max-w-full">
                            <!-- TH1: Đã thuê hoặc mượn sách thành công (hoặc Admin/VIP) -> Nút màu xanh đọc ngay -->
                            <div x-show="hasReadAccess" x-cloak class="{{ ($hasReadAccess ?? false) ? '' : 'hidden' }}">
                                <a href="{{ route('products.read', $product->id) }}"
                                   class="w-full max-w-full flex items-center justify-center gap-2 sm:gap-3 px-4 sm:px-6 md:px-8 py-3.5 sm:py-4.5 rounded-2xl bg-gradient-to-r from-indigo-600 via-indigo-600 to-blue-600 hover:from-indigo-500 hover:to-blue-500 text-white font-extrabold text-sm sm:text-base lg:text-lg shadow-lg shadow-indigo-600/25 hover:shadow-xl hover:shadow-indigo-600/35 hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200 cursor-pointer group box-border overflow-hidden">
                                    <svg class="w-5 h-5 sm:w-6 sm:h-6 shrink-0 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                    </svg>
                                    <span class="truncate">Đọc sách trực tuyến <span class="hidden sm:inline">(E-Book Reader)</span></span>
                                    <span class="text-[11px] sm:text-xs font-bold px-2 sm:px-2.5 py-0.5 rounded-full bg-white/20 text-white border border-white/30 tracking-wider uppercase ml-1 shrink-0">Đọc ngay</span>
                                </a>
                            </div>

                            <!-- TH2A: Yêu cầu thuê sách đang CHỜ DUYỆT THANH TOÁN -->
                            <div x-show="!hasReadAccess && hasPendingRental" x-cloak class="{{ (!($hasReadAccess ?? false) && ($hasPendingRental ?? false)) ? '' : 'hidden' }}">
                                <div class="w-full max-w-full flex items-center justify-between gap-2.5 sm:gap-3 px-4 sm:px-5 py-3 sm:py-3.5 rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/60 text-amber-800 dark:text-amber-300 shadow-2xs">
                                    <div class="flex items-center gap-2.5 min-w-0 truncate">
                                        <div class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                        </div>
                                        <span class="text-xs sm:text-sm font-bold truncate">Đơn thuê đang chờ Quản trị viên đối soát chuyển khoản & duyệt để mở quyền đọc</span>
                                    </div>
                                    <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 ring-1 ring-amber-500/30 shrink-0">
                                        ⏳ Chờ duyệt thanh toán
                                    </span>
                                </div>
                            </div>

                            <!-- TH2B: Yêu cầu mượn sách đang CHỜ DUYỆT -->
                            <div x-show="!hasReadAccess && !hasPendingRental && hasPendingBorrow" x-cloak class="{{ (!($hasReadAccess ?? false) && !($hasPendingRental ?? false) && ($hasPendingBorrow ?? false)) ? '' : 'hidden' }}">
                                <div class="w-full max-w-full flex items-center justify-between gap-2.5 sm:gap-3 px-4 sm:px-5 py-3 sm:py-3.5 rounded-2xl bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-800/60 text-amber-800 dark:text-amber-300 shadow-2xs">
                                    <div class="flex items-center gap-2.5 min-w-0 truncate">
                                        <div class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                        </div>
                                        <span class="text-xs sm:text-sm font-bold truncate">Yêu cầu mượn đang chờ Quản trị viên duyệt để mở quyền đọc</span>
                                    </div>
                                    <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 ring-1 ring-amber-500/30 shrink-0">
                                        ⏳ Chờ duyệt
                                    </span>
                                </div>
                            </div>

                            <!-- TH3: CHƯA thuê hoặc mượn sách -> Bỏ nút xanh, hiện dòng 'Phải thuê hoặc mượn thì mới được đọc sách' -->
                            <div x-show="!hasReadAccess && !hasPendingRental && !hasPendingBorrow" class="{{ (!($hasReadAccess ?? false) && !($hasPendingRental ?? false) && !($hasPendingBorrow ?? false)) ? '' : 'hidden' }}">
                                <div class="w-full max-w-full flex items-center justify-between gap-2.5 sm:gap-3 px-4 sm:px-5 py-3 sm:py-3.5 rounded-2xl bg-slate-100/90 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 text-slate-600 dark:text-slate-300 shadow-2xs">
                                    <div class="flex items-center gap-2.5 min-w-0 truncate">
                                        <div class="w-8 h-8 rounded-xl bg-slate-200/80 dark:bg-slate-700 text-slate-500 dark:text-slate-400 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                        </div>
                                        <span class="text-xs sm:text-sm font-extrabold text-slate-700 dark:text-slate-200 truncate">
                                            Phải thuê hoặc mượn thì mới được đọc sách
                                        </span>
                                    </div>
                                    <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-slate-200 dark:bg-slate-700/90 text-slate-600 dark:text-slate-300 shrink-0">
                                        Chưa mở khóa
                                    </span>
                                </div>
                            </div>

                            <!-- TH4: Đang trong thời gian cooldown hạn mượn sách -->
                            <div x-show="borrowCooldown && borrowCooldown.in_cooldown && !hasReadAccess && !hasPendingRental && !hasPendingBorrow" 
                                 class="{{ (!empty($borrowCooldown['in_cooldown']) && !($hasReadAccess ?? false) && !($hasPendingRental ?? false) && !($hasPendingBorrow ?? false)) ? '' : 'hidden' }} mt-2">
                                <div class="w-full max-w-full flex items-start gap-3 px-4 sm:px-5 py-3 sm:py-3.5 rounded-2xl bg-amber-500/10 dark:bg-amber-900/30 border border-amber-300/80 dark:border-amber-700/60 text-amber-800 dark:text-amber-200 shadow-2xs">
                                    <div class="w-8 h-8 rounded-xl bg-amber-500/20 dark:bg-amber-800/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </div>
                                    <div class="min-w-0 text-xs sm:text-sm font-semibold leading-relaxed">
                                        <p class="font-bold text-amber-900 dark:text-amber-100" x-text="borrowCooldown?.message || 'Bạn đã mượn rồi, vui lòng chờ thời gian làm nguội để mượn lại.'"></p>
                                        <p class="text-[11px] sm:text-xs text-amber-700/80 dark:text-amber-300/80 mt-0.5">Sách mượn miễn phí tối đa 2 ngày. Sau khi hết hạn, bạn cần chờ 5 ngày để mượn lại cuốn này. Hoặc bạn có thể thuê theo ngày để đọc ngay.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2 Nút hoạt động thực tế: 'Mượn sách' & 'Thuê sách' (Tự động cập nhật theo tồn kho) -->
                        <div class="pt-1 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Nút Mượn sách -->
                            <button x-show="currentStock > 0" 
                                    type="button" 
                                    @click="handleBorrowClick()" 
                                    :disabled="isSubmittingBorrow"
                                    :class="borrowCooldown?.in_cooldown ? 'bg-amber-600 hover:bg-amber-700 text-white dark:bg-amber-600 dark:text-white dark:hover:bg-amber-500 shadow-amber-600/20' : 'bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white shadow-slate-900/20'"
                                    class="inline-flex items-center justify-center gap-3 px-8 py-4 sm:py-5 rounded-2xl font-extrabold text-base sm:text-lg lg:text-xl shadow-lg hover:shadow-xl hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200 cursor-pointer group disabled:opacity-60 disabled:cursor-not-allowed">
                                <svg x-show="!isSubmittingBorrow && !borrowCooldown?.in_cooldown" class="w-6 h-6 sm:w-7 sm:h-7 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                <svg x-show="!isSubmittingBorrow && borrowCooldown?.in_cooldown" style="display: none;" class="w-6 h-6 sm:w-7 sm:h-7 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <svg x-show="isSubmittingBorrow" style="display: none;" class="w-6 h-6 sm:w-7 sm:h-7 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                <span x-text="isSubmittingBorrow ? 'Đang xử lý...' : (borrowCooldown?.in_cooldown ? ('Đã mượn (' + borrowCooldown.remaining_text + ')') : 'Mượn sách ngay')">Mượn sách ngay</span>
                            </button>
                            <button x-show="currentStock <= 0" 
                                    style="display: none;" 
                                    type="button" 
                                    disabled 
                                    class="inline-flex items-center justify-center gap-3 px-8 py-4 sm:py-5 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 border border-slate-200 dark:border-slate-700 font-extrabold text-base sm:text-lg cursor-not-allowed opacity-60" 
                                    title="Sách này hiện đã hết hàng trong kho, không thể mượn">
                                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                <span>Mượn sách (Hết hàng)</span>
                            </button>

                            <!-- Nút Thuê sách -->
                            <button x-show="currentStock > 0" 
                                    type="button" 
                                    @click="handleRentClick()" 
                                    class="inline-flex items-center justify-center gap-3 px-8 py-4 sm:py-5 rounded-2xl bg-gradient-to-r from-amber-500 via-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-white font-extrabold text-base sm:text-lg lg:text-xl shadow-lg shadow-amber-500/25 hover:shadow-xl hover:shadow-amber-500/35 hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200 cursor-pointer group">
                                <svg class="w-6 h-6 sm:w-7 sm:h-7 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Thuê sách theo ngày</span>
                            </button>
                            <button x-show="currentStock <= 0" 
                                    style="display: none;" 
                                    type="button" 
                                    disabled 
                                    class="inline-flex items-center justify-center gap-3 px-8 py-4 sm:py-5 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 border border-slate-200 dark:border-slate-700 font-extrabold text-base sm:text-lg cursor-not-allowed opacity-60" 
                                    title="Sách này hiện đã hết hàng trong kho, không thể thuê">
                                <svg class="w-6 h-6 sm:w-7 sm:h-7 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                <span>Thuê sách (Hết hàng)</span>
                            </button>
                        </div>

                        <!-- Nút Thêm vào giỏ sách & Yêu thích (Chỉ hiển thị cho người dùng và khách) -->
                        @if (!auth()->check() || auth()->user()->role !== 'admin')
                        <div class="pt-1 flex items-center gap-3">
                            @guest
                            <a x-show="currentStock > 0" 
                               href="{{ route('login', ['redirect' => route('products.show', $product->id)]) }}"
                               class="flex-1 inline-flex items-center justify-center gap-3 px-6 py-3.5 sm:py-4 rounded-2xl bg-amber-500/10 hover:bg-amber-500 text-amber-800 hover:text-white dark:bg-amber-400/15 dark:text-amber-300 dark:hover:bg-amber-400 dark:hover:text-slate-950 border border-amber-300/80 dark:border-amber-700/60 font-black text-sm sm:text-base transition-all duration-200 cursor-pointer shadow-xs hover:shadow-md group">
                                <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                </svg>
                                <span>+ Thêm cuốn sách này vào Giỏ sách</span>
                            </a>
                            @else
                            <button x-show="currentStock > 0" 
                                    type="button" 
                                    @click="$store.cart.addItem({
                                        id: {{ $product->id }},
                                        name: '{{ addslashes($product->name) }}',
                                        author: '{{ addslashes($product->author ?? '') }}',
                                        price: {{ (float) $product->price }},
                                        daily_rental_rate: {{ (float) $product->daily_rental_rate }},
                                        image_url: '{{ $product->image_url }}',
                                        stock: currentStock
                                    }, null, $event)" 
                                    class="flex-1 inline-flex items-center justify-center gap-3 px-6 py-3.5 sm:py-4 rounded-2xl bg-amber-500/10 hover:bg-amber-500 text-amber-800 hover:text-white dark:bg-amber-400/15 dark:text-amber-300 dark:hover:bg-amber-400 dark:hover:text-slate-950 border border-amber-300/80 dark:border-amber-700/60 font-black text-sm sm:text-base transition-all duration-200 cursor-pointer shadow-xs hover:shadow-md group">
                                <svg class="w-5 h-5 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                </svg>
                                <span x-text="$store.cart.hasItem({{ $product->id }}) ? '✓ Đã có trong giỏ sách (Xem giỏ)' : '+ Thêm cuốn sách này vào Giỏ sách'"></span>
                            </button>
                            @endguest

                            <!-- Nút Yêu thích phụ cạnh giỏ sách -->
                            @guest
                            <a href="{{ route('login', ['redirect' => route('products.show', $product->id)]) }}"
                               data-favorite-action="$store.favorites.toggle({{ $product->id }}, '{{ addslashes($product->name) }}')"
                               class="shrink-0 h-[48px] sm:h-[56px] px-4 sm:px-5 rounded-2xl border transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer shadow-xs hover:shadow-md bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:text-rose-500"
                               title="Lưu sách yêu thích (Yêu cầu đăng nhập)">
                                <svg class="w-5 h-5 transition-all duration-200 fill-none" 
                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                </svg>
                                <span class="hidden sm:inline font-bold text-sm">Yêu thích</span>
                            </a>
                            @else
                            <button type="button" 
                                    @click.prevent.stop="$store.favorites.toggle({{ $product->id }}, '{{ addslashes($product->name) }}')"
                                    class="shrink-0 h-[48px] sm:h-[56px] px-4 sm:px-5 rounded-2xl border transition-all duration-200 flex items-center justify-center gap-2 cursor-pointer shadow-xs hover:shadow-md"
                                    :class="$store.favorites.has({{ $product->id }}) ? 'bg-rose-500/10 border-rose-300 dark:border-rose-700/60 text-rose-600 dark:text-rose-400' : 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 hover:text-rose-500'"
                                    :title="$store.favorites.has({{ $product->id }}) ? 'Bỏ lưu yêu thích' : 'Lưu sách yêu thích'">
                                <svg class="w-5 h-5 transition-all duration-200" 
                                     :class="$store.favorites.has({{ $product->id }}) ? 'fill-rose-500 text-rose-500 scale-110' : 'fill-none'" 
                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                </svg>
                                <span class="hidden sm:inline font-bold text-sm" x-text="$store.favorites.has({{ $product->id }}) ? 'Đã yêu thích' : 'Yêu thích'"></span>
                            </button>
                            @endguest
                        </div>
                        @endif
                    </div>

                    <!-- Cam kết dịch vụ số & Đọc sách trực tuyến 24/7 -->
                    <div class="pt-5 flex flex-wrap items-center gap-y-2.5 gap-x-6 text-xs sm:text-sm text-slate-500 dark:text-slate-400 border-t border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">Tức thì 24/7:</span>
                            <span class="font-medium text-slate-700 dark:text-slate-300">Mở khóa & đọc sách online ngay lập tức</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Nền tảng đọc sách số online 100%</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                            <span>Đọc sách trực tuyến mọi lúc, mọi nơi</span>
                        </div>
                    </div>
                </div>
            </div> 
     
            <!-- Mô tả chi tiết -->
            <div class="py-8 lg:py-10 border-b border-slate-100 dark:border-slate-800"> 
                <h3 class="text-xs sm:text-sm font-bold text-slate-400 dark:text-slate-400 mb-3 uppercase tracking-wider flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                    <span>Mô tả tóm tắt nội dung</span>
                </h3> 
                <p class="text-slate-700 dark:text-slate-300 leading-relaxed whitespace-pre-line text-base sm:text-lg">
                    {{ $product->description ?: 'Chưa có thông tin mô tả chi tiết cho sản phẩm này.' }}
                </p> 
            </div> 
     
            <!-- Thao tác quản trị & Quay lại & Điều hướng sách -->
            <div class="mt-6 sm:mt-8 flex flex-col sm:flex-row items-center justify-between gap-4 pt-2"> 
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 text-sm sm:text-base font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white transition"> 
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg> 
                        <span>Quay lại danh sách sách</span> 
                    </a> 

                    <div class="h-4 w-px bg-slate-300 dark:bg-slate-700 hidden sm:block"></div>

                    <!-- Nút mini điều hướng sách trước / sau -->
                    <div class="flex items-center gap-1.5">
                        @if ($previousProduct)
                            <a href="{{ $prevUrl }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 hover:bg-amber-500 hover:text-slate-950 text-slate-700 dark:text-slate-300 transition-colors" title="{{ $previousProduct->name }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                <span>Sách trước</span>
                            </a>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100/50 dark:bg-slate-800/40 text-slate-400 dark:text-slate-600 opacity-40 cursor-not-allowed select-none">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                <span>Sách trước</span>
                            </span>
                        @endif

                        @if ($nextProduct)
                            <a href="{{ $nextUrl }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100 dark:bg-slate-800 hover:bg-amber-500 hover:text-slate-950 text-slate-700 dark:text-slate-300 transition-colors" title="{{ $nextProduct->name }}">
                                <span>Sách tiếp</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs sm:text-sm font-semibold bg-slate-100/50 dark:bg-slate-800/40 text-slate-400 dark:text-slate-600 opacity-40 cursor-not-allowed select-none">
                                <span>Sách tiếp</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </span>
                        @endif
                    </div>
                </div> 
                 
                {{-- ONLY ADMIN SEES EDIT AND DELETE BUTTONS --}} 
                @if (auth()->check() && auth()->user()->role === 'admin') 
                    <div class="flex items-center gap-3 w-full sm:w-auto"> 
                        <a href="{{ route('products.edit', $product->id) }}" class="inline-flex items-center justify-center gap-2 flex-1 sm:flex-initial px-6 py-3 bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800/60 text-sm sm:text-base font-bold rounded-xl hover:bg-amber-100 dark:hover:bg-amber-900/50 transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Chỉnh sửa thông tin</span>
                        </a> 
                        <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="flex-1 sm:flex-initial" onsubmit="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này không?');"> 
                            @csrf 
                            @method('DELETE') 
                            <button type="submit" class="inline-flex items-center justify-center gap-2 w-full px-6 py-3 bg-rose-50 dark:bg-rose-950/50 text-rose-800 dark:text-rose-300 border border-rose-200/80 dark:border-rose-800/60 text-sm sm:text-base font-bold rounded-xl hover:bg-rose-100 dark:hover:bg-rose-900/50 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                <span>Xóa sách</span>
                            </button> 
                        </form> 
                    </div> 
                @endif 
            </div> 
        </div> 

        <!-- ========================================== -->
        <!-- SECTION: ĐÁNH GIÁ & BÌNH LUẬN (REVIEWS & RATINGS) -->
        <!-- ========================================== -->
        <div class="bg-white dark:bg-slate-900 p-6 sm:p-10 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-sm transition-colors space-y-8" id="reviews-section">
            <!-- Header Reviews -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-6">
                <div>
                    <h2 class="text-xl sm:text-2xl font-black text-slate-700 dark:text-white flex items-center gap-2.5">
                        <span class="text-amber-400">★</span>
                        <span>Đánh giá & Bình luận từ Bạn đọc</span>
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                        Cảm nhận thực tế và xếp hạng sao từ những độc giả đã trải nghiệm cuốn sách này.
                    </p>
                </div>

                <!-- Rating Score Pill -->
                <div class="flex items-center gap-3 bg-slate-50 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700/80 px-4 py-2.5 rounded-2xl shrink-0 self-start sm:self-auto">
                    <div class="text-2xl font-black text-slate-700 dark:text-white leading-none">
                        {{ number_format($product->average_rating, 1) }}
                    </div>
                    <div>
                        <div class="flex items-center text-amber-400 text-sm">
                            @for($s = 1; $s <= 5; $s++)
                                <span>{{ $s <= round($product->average_rating) ? '★' : '☆' }}</span>
                            @endfor
                        </div>
                        <div class="text-[11px] font-bold text-slate-400 dark:text-slate-500 mt-0.5">
                            {{ $product->reviews_count }} lượt đánh giá
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Viết Nhận xét Mới -->
            <div class="bg-slate-50/80 dark:bg-slate-800/50 p-5 sm:p-7 rounded-2xl border border-slate-200/70 dark:border-slate-700/60"
                 x-data="{ 
                    selectedRating: 5, 
                    hoverRating: 0,
                    commentText: ''
                 }">
                @auth
                    <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                        <span>Viết cảm nhận của bạn</span>
                    </h3>

                    <form action="{{ route('reviews.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="rating" :value="selectedRating">

                        <!-- Rating Stars selector -->
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-semibold text-slate-600 dark:text-slate-400">Chọn số sao:</span>
                            <div class="flex items-center gap-1 text-2xl select-none" @mouseleave="hoverRating = 0">
                                @for($i = 1; $i <= 5; $i++)
                                    <button type="button" 
                                            @click="selectedRating = {{ $i }}" 
                                            @mouseenter="hoverRating = {{ $i }}" 
                                            class="cursor-pointer transition-transform hover:scale-125 focus:outline-none"
                                            :class="(hoverRating || selectedRating) >= {{ $i }} ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600'">
                                        ★
                                    </button>
                                @endfor
                            </div>
                            <span class="text-xs font-bold text-amber-600 dark:text-amber-400" x-text="selectedRating + '/5 sao'"></span>
                        </div>

                        <!-- Comment textarea -->
                        <div>
                            <textarea name="comment" 
                                      x-model="commentText" 
                                      rows="3" 
                                      required 
                                      minlength="3" 
                                      maxlength="1000" 
                                      placeholder="Hãy chia sẻ cảm nhận chân thực về nội dung, văn phong hoặc bài học bạn tâm đắc từ cuốn sách này (tối thiểu 3 ký tự)..." 
                                      class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-white placeholder-slate-400 text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition resize-none"></textarea>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-[11px] text-slate-400">Nhận xét của bạn sẽ được hiển thị công khai cho mọi bạn đọc.</span>
                            <button type="submit" 
                                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-black dark:bg-white dark:hover:bg-slate-100 text-white dark:text-slate-900 font-bold text-xs shadow-xs transition cursor-pointer">
                                <span>Gửi đánh giá</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </button>
                        </div>
                    </form>
                @else
                    <div class="text-center py-4">
                        <p class="text-sm text-slate-600 dark:text-slate-300 font-medium mb-3">
                            Bạn đã đọc cuốn sách này? Hãy đăng nhập để viết đánh giá và để lại cảm nhận cho cộng đồng độc giả!
                        </p>
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition">
                            <span>Đăng nhập để đánh giá</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                        </a>
                    </div>
                @endauth
            </div>

            <!-- Danh sách Reviews -->
            <div class="space-y-4">
                <h3 class="text-sm font-bold text-slate-700 dark:text-white uppercase tracking-wider flex items-center justify-between">
                    <span>Tất cả nhận xét ({{ $product->reviews_count }})</span>
                </h3>

                @forelse($product->reviews as $rev)
                    <div class="p-5 rounded-2xl bg-white dark:bg-slate-850 border border-slate-100 dark:border-slate-800 shadow-2xs space-y-2">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-slate-800 text-white font-bold flex items-center justify-center text-xs shrink-0 shadow-2xs">
                                    {{ strtoupper(mb_substr($rev->user?->name ?? 'U', 0, 1)) }}
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-700 dark:text-white">{{ $rev->user?->name ?? 'Độc giả ẩn danh' }}</h4>
                                    <div class="flex items-center gap-2">
                                        <div class="flex items-center text-amber-400 text-xs">
                                            @for($i = 1; $i <= 5; $i++)
                                                <span>{{ $i <= $rev->rating ? '★' : '☆' }}</span>
                                            @endfor
                                        </div>
                                        <span class="text-[11px] text-slate-400">&bull; {{ $rev->created_at ? $rev->created_at->diffForHumans() : 'Vừa xong' }}</span>
                                    </div>
                                </div>
                            </div>

                            @if(auth()->check() && (auth()->id() === $rev->user_id || auth()->user()->role === 'admin'))
                                <form action="{{ route('reviews.destroy', $rev) }}" method="POST" onsubmit="return confirm('Bạn có chắc muốn xóa đánh giá này?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 transition" title="Xóa đánh giá">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            @endif
                        </div>

                        <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed pl-12">
                            {{ $rev->comment }}
                        </p>
                    </div>
                @empty
                    <div class="py-10 text-center text-slate-400 border border-dashed border-slate-200 dark:border-slate-800 rounded-2xl">
                        <p class="text-sm font-semibold text-slate-600 dark:text-slate-400">Chưa có đánh giá nào cho cuốn sách này.</p>
                        <p class="text-xs text-slate-400 mt-0.5">Hãy là người đầu tiên chia sẻ cảm nhận của bạn!</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- ========================================== -->
        <!-- MODAL 1: MƯỢN SÁCH (TẠO PHIẾU MƯỢN VÀO DB) -->
        <!-- ========================================== -->
        <template x-teleport="body">
            <div x-show="borrowModalOpen" 
                 x-cloak
                 style="display: none;" 
                 class="fixed inset-0 z-50 flex items-center justify-center p-4"
                 role="dialog"
                 aria-modal="true"
                 @keydown.escape.window="borrowModalOpen = false">
            <!-- Backdrop -->
            <div x-show="borrowModalOpen"
                 x-transition:enter="transition-opacity ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="borrowModalOpen = false"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

            <!-- Modal Dialog Panel -->
            <div x-show="borrowModalOpen"
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-6 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 scale-95"
                 class="relative z-10 w-full max-w-xl max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-2xl">
                
                <!-- Header Modal -->
                <div class="px-6 py-5 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 flex items-center justify-between">
                    <div class="flex items-center gap-3.5">
                        <div class="w-10 h-10 rounded-2xl bg-slate-900 dark:bg-slate-700 text-white flex items-center justify-center shadow-md">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        </div>
                        <div>
                            <h3 class="font-extrabold text-base sm:text-lg text-slate-700 dark:text-white">Gửi yêu cầu mượn sách</h3>
                            <p class="text-xs sm:text-sm text-slate-400 dark:text-slate-500">Yêu cầu mượn sách sẽ được chuyển đến Quản trị viên để xét duyệt</p>
                        </div>
                    </div>
                    <button type="button" @click="borrowModalOpen = false" class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Form Mượn sách -->
                <form action="{{ route('products.borrow', $product->id) }}" method="POST" @submit="submitBorrowForm" class="p-6 sm:p-7 space-y-5">
                    @csrf

                    <!-- Tóm tắt sách mượn -->
                    <div class="p-4 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-2xl flex items-center justify-between">
                        <div class="flex items-center gap-3 truncate">
                            <div class="w-9 h-11 rounded-xl bg-slate-900 dark:bg-slate-700 text-white flex items-center justify-center shrink-0 font-bold text-sm shadow-xs">
                                📖
                            </div>
                            <div class="truncate">
                                <div class="font-extrabold text-sm sm:text-base text-slate-700 dark:text-white truncate">{{ $product->name }}</div>
                                <div class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 font-medium">Mã sách #{{ $product->id }}</div>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-xs sm:text-sm font-bold px-3 py-1 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300">
                                Còn {{ $product->stock }} cuốn
                            </span>
                        </div>
                    </div>

                    <!-- Người mượn -->
                    <div>
                        <label for="reader_name" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            Họ và tên độc giả / Người mượn <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               name="reader_name" 
                               id="reader_name" 
                               value="{{ old('reader_name', Auth::user()?->name ?? '') }}" 
                               required 
                               placeholder="Ví dụ: Nguyễn Văn A..." 
                               class="w-full px-4 py-3 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm sm:text-base focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 transition">
                    </div>

                    <!-- Chọn ngày mượn và hạn trả (cố định 2 ngày) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="borrow_date" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                                Ngày mượn <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" 
                                   name="borrow_date" 
                                   id="borrow_date" 
                                   x-model="borrowDate"
                                   value="{{ old('borrow_date', date('Y-m-d')) }}" 
                                   required 
                                   class="w-full px-4 py-3 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm sm:text-base focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 transition">
                        </div>

                        <div>
                            <label for="due_date" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2 flex items-center justify-between">
                                <span>Hạn trả sách <span class="text-rose-500">*</span></span>
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">Cố định 2 ngày</span>
                            </label>
                            <input type="date" 
                                   name="due_date" 
                                   id="due_date" 
                                   :value="dueDate"
                                   value="{{ old('due_date', date('Y-m-d', strtotime('+2 days'))) }}" 
                                   readonly 
                                   required 
                                   class="w-full px-4 py-3 border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 rounded-xl text-sm sm:text-base cursor-not-allowed select-none transition" 
                                   title="Hạn trả được cố định tự động là 2 ngày kể từ ngày mượn">
                        </div>
                    </div>

                    <!-- Ghi chú mượn -->
                    <div>
                        <label for="note" class="block text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            Ghi chú (Tùy chọn)
                        </label>
                        <textarea name="note" 
                                  id="note" 
                                  rows="2" 
                                  placeholder="Mục đích mượn, tình trạng sách lúc nhận..." 
                                  class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm sm:text-base focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 transition"></textarea>
                    </div>

                    <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100 dark:border-slate-800">
                        <button type="button" 
                                @click="borrowModalOpen = false" 
                                class="px-5 py-3 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-sm font-bold hover:bg-slate-50 dark:hover:bg-slate-800 transition cursor-pointer">
                            Hủy bỏ
                        </button>
                        <button type="submit" 
                                :disabled="isSubmittingBorrow"
                                class="inline-flex items-center gap-2 px-7 py-3 rounded-xl bg-slate-900 hover:bg-black disabled:opacity-50 disabled:cursor-not-allowed text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white text-sm sm:text-base font-bold shadow-md shadow-slate-900/10 transition hover:scale-[1.02] active:scale-[0.98] cursor-pointer">
                            <svg x-show="!isSubmittingBorrow" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <svg x-show="isSubmittingBorrow" style="display: none;" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            <span x-text="isSubmittingBorrow ? 'Đang gửi yêu cầu...' : 'Gửi yêu cầu mượn'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

        <!-- ========================================== -->
        <!-- MODAL 2: THUÊ SÁCH CÓ TRẢ PHÍ & QUÉT MÃ QR VIETCOMBANK -->
        <!-- ========================================== -->
        <template x-teleport="body">
            <div x-show="rentModalOpen" 
                 x-cloak
                 style="display: none;" 
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6"
                 role="dialog"
                 aria-modal="true"
                 @keydown.escape.window="rentModalOpen = false">
                
                <!-- Backdrop (click ra ngoài để đóng ngay lập tức) -->
                <div x-show="rentModalOpen"
                     x-transition:enter="transition-opacity ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="rentModalOpen = false"
                     class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm"
                     aria-hidden="true"></div>

                <!-- Modal Dialog Panel (Cố định ở chính giữa, bo tròn 4 góc rounded-3xl như Video 2) -->
                <div x-show="rentModalOpen"
                     x-transition:enter="transition ease-out duration-300 transform"
                     x-transition:enter-start="opacity-0 translate-y-4 scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-200 transform"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-4 scale-95"
                     @click.stop
                     class="relative z-10 w-full max-w-4xl bg-slate-900 rounded-3xl border border-slate-800 shadow-2xl text-slate-100 p-4 sm:p-5 flex flex-col overflow-hidden">
                    
                    <!-- Header Modal (Gọn gàng) -->
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800 shrink-0">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-amber-500/10 text-amber-400 flex items-center justify-center border border-amber-500/20 shadow-sm shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-extrabold text-base sm:text-lg text-white tracking-tight leading-tight">Thuê sách & Thanh toán chuyển khoản</h3>
                                <p class="text-[11px] text-slate-400">Quét mã QR Vietcombank để kích hoạt quyền đọc ngay lập tức</p>
                            </div>
                        </div>
                        <button type="button" 
                                @click="rentModalOpen = false" 
                                title="Đóng (hoặc bấm ra ngoài)"
                                class="w-7 h-7 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 flex items-center justify-center transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <!-- Form Thuê sách & Thanh toán QR -->
                    <form action="{{ route('products.rent', $product->id) }}" method="POST" @submit="submitRentForm" class="flex flex-col flex-1">
                        @csrf

                        <!-- Body Content Grid 2 Cột chuẩn tỉ lệ, vừa vặn không tràn -->
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 pt-3.5 items-start">

                            <!-- CỘT TRÁI (7 CỘT): THÔNG TIN SÁCH, ĐỘC GIẢ & TÍNH PHÍ -->
                            <div class="lg:col-span-7 space-y-2.5">
                                
                                <!-- Card Sách đang thuê thu gọn -->
                                <div class="p-2.5 rounded-xl bg-slate-800/50 border border-slate-700/60 flex items-center gap-3">
                                    @if($product->image)
                                        <img src="{{ Str::startsWith($product->image, ['http://', 'https://']) ? $product->image : asset('storage/' . $product->image) }}"
                                             alt="{{ $product->name }}"
                                             class="w-11 h-15 object-cover rounded-lg shadow-md shrink-0 border border-slate-700">
                                    @else
                                        <div class="w-11 h-15 rounded-lg bg-amber-500/10 text-amber-500 flex items-center justify-center shrink-0 border border-amber-500/20">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 mb-0.5">
                                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                                {{ $product->category->name ?? 'Sách thư viện' }}
                                            </span>
                                            <span class="text-[10px] text-slate-400">
                                                Kho: <strong class="text-emerald-400" x-text="currentStock">{{ $product->stock }}</strong> cuốn
                                            </span>
                                        </div>
                                        <h4 class="font-bold text-xs sm:text-sm text-white truncate leading-tight" title="{{ $product->name }}">{{ $product->name }}</h4>
                                        <div class="flex items-center gap-2 text-[11px] text-slate-400 mt-0.5">
                                            <span class="truncate max-w-[150px]">{{ $product->author ?? 'Tác giả thư viện' }}</span>
                                            <span class="text-slate-600">•</span>
                                            <span class="text-amber-400 font-bold">Phí: {{ number_format($product->daily_rental_rate, 0, ',', '.') }} ₫/ngày</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bước 1: Thông tin người thuê (Họ tên & SĐT) -->
                                <div>
                                    <div class="flex items-center gap-1.5 mb-1.5">
                                        <span class="w-4 h-4 rounded-full bg-amber-500 text-slate-950 text-[10px] font-black flex items-center justify-center">1</span>
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-200">Thông tin người thuê</h4>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <div>
                                            <label for="renter_name" class="block text-[11px] font-semibold text-slate-400 mb-1">
                                                Họ và tên <span class="text-rose-500">*</span>
                                            </label>
                                            <input type="text" 
                                                   name="renter_name" 
                                                   id="renter_name" 
                                                   x-model="renterName"
                                                   required 
                                                   placeholder="Ví dụ: Nguyễn Văn A..." 
                                                   class="w-full px-3 py-1.5 border border-slate-700 bg-slate-800/80 text-white rounded-lg text-xs focus:outline-none focus:border-amber-500 focus:ring-1 focus:ring-amber-500/50 transition">
                                        </div>

                                        <div>
                                            <label for="renter_phone" class="block text-[11px] font-semibold text-slate-400 mb-1">
                                                Số điện thoại <span class="text-slate-500 text-[10px] font-normal">(đối soát)</span>
                                            </label>
                                            <input type="text" 
                                                   name="renter_phone" 
                                                   id="renter_phone" 
                                                   x-model="renterPhone"
                                                   placeholder="0912 345 678" 
                                                   class="w-full px-3 py-1.5 border border-slate-700 bg-slate-800/80 text-white rounded-lg text-xs focus:outline-none focus:border-amber-500 transition">
                                        </div>
                                    </div>
                                </div>

                                <!-- Bước 2: Thời hạn thuê (Ngày bắt đầu & Số ngày + phím tắt) -->
                                <div>
                                    <div class="flex items-center gap-1.5 mb-1.5">
                                        <span class="w-4 h-4 rounded-full bg-amber-500 text-slate-950 text-[10px] font-black flex items-center justify-center">2</span>
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-200">Thời hạn thuê & Phí lũy tiến</h4>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mb-2">
                                        <div>
                                            <label for="start_date" class="block text-[11px] font-semibold text-slate-400 mb-1">
                                                Ngày bắt đầu <span class="text-rose-500">*</span>
                                            </label>
                                            <input type="date" 
                                                   name="start_date" 
                                                   id="start_date" 
                                                   x-model="startDate" 
                                                   required 
                                                   class="w-full px-3 py-1.5 border border-slate-700 bg-slate-800/80 text-white rounded-lg text-xs focus:outline-none focus:border-amber-500 transition">
                                        </div>

                                        <div>
                                            <label for="rental_days" class="block text-[11px] font-semibold text-slate-400 mb-1">
                                                Số ngày thuê <span class="text-rose-500">*</span>
                                            </label>
                                            <div class="flex items-center gap-1.5">
                                                <input type="number" 
                                                       name="rental_days" 
                                                       id="rental_days" 
                                                       min="1" 
                                                       max="365" 
                                                       x-model.number="rentalDays" 
                                                       required 
                                                       class="w-14 px-1.5 py-1.5 border border-slate-700 bg-slate-800/80 text-amber-400 font-bold rounded-lg text-xs text-center focus:outline-none focus:border-amber-500 transition">
                                                <div class="grid grid-cols-4 gap-1 flex-1">
                                                    <button type="button" @click="rentalDays = 3" :class="rentalDays === 3 ? 'bg-amber-500 text-slate-950 font-bold border-amber-500 shadow-sm' : 'bg-slate-800 text-slate-300 border-slate-700 hover:text-white'" class="py-1 px-1 rounded-md text-[10px] font-semibold border text-center transition cursor-pointer">
                                                        3 ngày
                                                    </button>
                                                    <button type="button" @click="rentalDays = 7" :class="rentalDays === 7 ? 'bg-amber-500 text-slate-950 font-bold border-amber-500 shadow-sm' : 'bg-slate-800 text-slate-300 border-slate-700 hover:text-white'" class="py-1 px-1 rounded-md text-[10px] font-semibold border text-center transition cursor-pointer">
                                                        7 ngày
                                                    </button>
                                                    <button type="button" @click="rentalDays = 14" :class="rentalDays === 14 ? 'bg-amber-500 text-slate-950 font-bold border-amber-500 shadow-sm' : 'bg-slate-800 text-slate-300 border-slate-700 hover:text-white'" class="py-1 px-1 rounded-md text-[10px] font-semibold border text-center transition cursor-pointer">
                                                        14 ngày
                                                    </button>
                                                    <button type="button" @click="rentalDays = 30" :class="rentalDays === 30 ? 'bg-amber-500 text-slate-950 font-bold border-amber-500 shadow-sm' : 'bg-slate-800 text-slate-300 border-slate-700 hover:text-white'" class="py-1 px-1 rounded-md text-[10px] font-semibold border text-center transition cursor-pointer">
                                                        30 ngày
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Bảng tính phí thuê Lũy tiến thu gọn -->
                                    <div class="p-2.5 rounded-xl bg-gradient-to-br from-amber-500/10 via-slate-800/40 to-slate-800/70 border border-slate-700/80 space-y-1.5 text-xs">
                                        <div class="flex items-center justify-between text-[11px] text-slate-300">
                                            <div class="flex items-center gap-1.5">
                                                <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                                <span>7 ngày đầu (3%/ngày):</span>
                                                <span class="font-semibold text-slate-200" x-text="'(' + first7Days + ' ngày)'"></span>
                                            </div>
                                            <span class="font-bold text-slate-200" x-text="formatCurrency(first7Fee)"></span>
                                        </div>

                                        <div x-show="extraDays > 0" class="flex items-center justify-between text-[11px] text-slate-300">
                                            <div class="flex items-center gap-1.5">
                                                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                                <span>Từ ngày 8+ (Ưu đãi 2%/ngày):</span>
                                                <span class="font-semibold text-emerald-400" x-text="'(+' + extraDays + ' ngày)'"></span>
                                            </div>
                                            <span class="font-bold text-emerald-400" x-text="formatCurrency(extraFee)"></span>
                                        </div>

                                        <div class="flex items-center justify-between text-[11px] text-slate-400 pt-0.5">
                                            <span>Hạn trả dự kiến:</span>
                                            <span class="font-bold text-amber-400" x-text="calculateEndDate(startDate, rentalDays)"></span>
                                        </div>

                                        <div class="pt-1.5 border-t border-slate-700 flex items-center justify-between">
                                            <span class="text-xs font-bold uppercase tracking-wider text-white">Tổng phí thuê:</span>
                                            <span class="text-base sm:text-lg font-black text-amber-400" x-text="formatCurrency(totalPrice)"></span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Ghi chú nhanh (1 dòng) -->
                                <div>
                                    <input type="text" 
                                           name="note" 
                                           id="rent_note" 
                                           placeholder="Ghi chú thêm về yêu cầu thuê sách (tùy chọn)..." 
                                           class="w-full px-3 py-1.5 border border-slate-700 bg-slate-800/80 text-white rounded-lg text-xs focus:outline-none focus:border-amber-500 transition">
                                </div>
                            </div>

                            <!-- CỘT PHẢI (5 CỘT): MÃ QR VIETCOMBANK & THÔNG TIN CHUYỂN KHOẢN -->
                            <div class="lg:col-span-5 flex flex-col items-center">
                                <div class="w-full flex items-center justify-between mb-1.5">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-4 h-4 rounded-full bg-amber-500 text-slate-950 text-[10px] font-black flex items-center justify-center">3</span>
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-200">Quét mã QR chuyển khoản</h4>
                                    </div>
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-emerald-500/10 text-emerald-400 border border-emerald-500/30">
                                        <span class="w-1 h-1 rounded-full bg-emerald-400 animate-pulse"></span>
                                        Tự động nhận diện
                                    </span>
                                </div>

                                <!-- Thẻ Vietcombank Nền tối viền sang trọng, KHUNG QR TRẮNG Ở GIỮA -->
                                <div class="w-full rounded-2xl bg-slate-950 border border-slate-800 p-3 shadow-xl flex flex-col items-center">
                                    <!-- Logo & Tên ngân hàng -->
                                    <div class="w-full flex items-center justify-center gap-1.5 pb-1.5 text-white border-b border-slate-800/80">
                                        <div class="w-4 h-4 rounded-md bg-emerald-500/10 flex items-center justify-center p-0.5 border border-emerald-500/30">
                                            <svg class="w-full h-full text-emerald-400 drop-shadow-sm" viewBox="0 0 24 24" fill="currentColor">
                                                <path d="M12 2L3 7v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V7l-9-5zm0 4.5l5 3v4.5c0 3.32-2.13 6.34-5 7.24-2.87-.9-5-3.92-5-7.24V9.5l5-3z"/>
                                            </svg>
                                        </div>
                                        <span class="font-extrabold text-xs tracking-wider text-slate-100">Vietcombank</span>
                                    </div>

                                    <!-- KHUNG VUÔNG MÃ QR MÀU TRẮNG Ở GIỮA (w-32 h-32 sm:w-36 sm:h-36) -->
                                    <div class="relative w-32 h-32 sm:w-36 sm:h-36 aspect-square rounded-xl bg-white p-1.5 shadow-md flex items-center justify-center my-2 border border-slate-300">
                                        <img src="{{ asset('images/vietcombank-qr-code.png') }}" 
                                             alt="Mã QR Chuyển khoản Vietcombank"
                                             class="w-full h-full object-contain">
                                        
                                        <!-- Tia quét Laser công nghệ cao -->
                                        <div class="absolute left-1 right-1 h-0.5 bg-gradient-to-r from-transparent via-cyan-400 to-transparent shadow-[0_0_8px_#22d3ee] animate-scan-beam pointer-events-none"></div>
                                    </div>

                                    <!-- Thông tin Chủ TK & STK trên nền tối -->
                                    <div class="text-center w-full">
                                        <div class="text-[11px] font-black uppercase tracking-wider text-slate-200">NGUYEN DINH THANG</div>
                                        <div class="text-xs sm:text-sm font-black text-emerald-400 tracking-wider font-mono mt-0.5">9394339408</div>
                                    </div>

                                    <!-- Badge Số tiền trong thẻ -->
                                    <div class="w-full mt-2 bg-slate-900 rounded-xl py-1.5 px-2.5 border border-slate-800 text-center">
                                        <div class="text-[9px] uppercase font-bold text-slate-400 tracking-wider">Số tiền chuyển khoản</div>
                                        <div class="text-sm sm:text-base font-black text-amber-400" x-text="formatCurrency(totalPrice)"></div>
                                    </div>
                                </div>

                                <!-- BẢNG THÔNG TIN SAO CHÉP NHANH (1-CLICK COPY) TRÊN NỀN TỐI -->
                                <div class="w-full mt-2 p-2.5 rounded-xl bg-slate-950/80 border border-slate-800 space-y-1.5 text-[11px]">
                                    <!-- STK -->
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-400 shrink-0">STK:</span>
                                        <div class="flex items-center gap-1 min-w-0">
                                            <span class="font-bold font-mono text-slate-100 truncate">9394339408</span>
                                            <button type="button" 
                                                    @click="copyText('9394339408', 'account')"
                                                    class="px-1.5 py-0.5 rounded text-[10px] font-bold transition cursor-pointer shrink-0"
                                                    :class="copiedField === 'account' ? 'bg-emerald-500 text-white' : 'bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700'">
                                                <span x-text="copiedField === 'account' ? '✓ Đã chép' : 'Chép'"></span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Chủ TK -->
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-400 shrink-0">Chủ TK:</span>
                                        <span class="font-bold text-slate-100 uppercase truncate">NGUYEN DINH THANG</span>
                                    </div>

                                    <!-- Số tiền -->
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-400 shrink-0">Số tiền:</span>
                                        <div class="flex items-center gap-1 min-w-0">
                                            <span class="font-black text-amber-400 truncate" x-text="formatCurrency(totalPrice)"></span>
                                            <button type="button" 
                                                    @click="copyText(totalPrice, 'amount')"
                                                    class="px-1.5 py-0.5 rounded text-[10px] font-bold transition cursor-pointer shrink-0"
                                                    :class="copiedField === 'amount' ? 'bg-emerald-500 text-white' : 'bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700'">
                                                <span x-text="copiedField === 'amount' ? '✓ Đã chép' : 'Chép'"></span>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Nội dung CK -->
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-slate-400 shrink-0">Nội dung:</span>
                                        <div class="flex items-center gap-1 min-w-0">
                                            <span class="font-bold font-mono text-slate-100 truncate max-w-[110px]" x-text="transferContent"></span>
                                            <button type="button" 
                                                    @click="copyText(transferContent, 'content')"
                                                    class="px-1.5 py-0.5 rounded text-[10px] font-bold transition cursor-pointer shrink-0"
                                                    :class="copiedField === 'content' ? 'bg-emerald-500 text-white shadow-xs' : 'bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700'">
                                                <span x-text="copiedField === 'content' ? '✓ Đã chép' : 'Chép'"></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <p class="text-[10px] text-slate-400 text-center mt-1.5">
                                    Quét mã QR bằng App bất kỳ để tự động điền
                                </p>
                            </div>
                        </div>

                        <!-- Footer Modal Các nút hành động -->
                        <div class="mt-3.5 pt-3 border-t border-slate-800 flex items-center justify-between gap-3 shrink-0">
                            <div class="text-[11px] text-slate-400 hidden sm:flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                <span>Chuyển khoản xong nhấn nút xác nhận bên dưới</span>
                            </div>
                            <div class="flex items-center gap-2.5 w-full sm:w-auto justify-end">
                                <button type="button" 
                                        @click="rentModalOpen = false" 
                                        class="px-4 py-2 rounded-xl border border-slate-700 text-slate-300 text-xs font-bold hover:bg-slate-800 hover:text-white transition cursor-pointer">
                                    Hủy bỏ
                                </button>
                                <button type="submit" 
                                        :disabled="isSubmittingRent"
                                        class="inline-flex items-center justify-center gap-1.5 px-5 py-2 rounded-xl bg-gradient-to-r from-amber-500 via-amber-600 to-orange-500 hover:from-amber-600 hover:to-orange-600 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold shadow-lg shadow-amber-500/25 transition hover:scale-[1.01] active:scale-[0.99] cursor-pointer">
                                    <svg x-show="!isSubmittingRent" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/></svg>
                                    <svg x-show="isSubmittingRent" style="display: none;" class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    <span x-text="isSubmittingRent ? 'Đang gửi yêu cầu...' : 'Tôi đã chuyển khoản • Xác nhận thuê'"></span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </template>

    <!-- ======================================================== -->
    <!-- MODAL 3: THÔNG BÁO XÁC NHẬN THUÊ SÁCH THÀNH CÔNG (POPUP) -->
    <!-- ======================================================== -->
    <template x-teleport="body">
        <div x-show="rentSuccessModalOpen" 
             x-cloak
             style="display: none;" 
             role="dialog"
             aria-modal="true"
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             @keydown.escape.window="rentSuccessModalOpen = false">
            <!-- Backdrop -->
            <div x-show="rentSuccessModalOpen"
                 x-transition:enter="transition-opacity ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="rentSuccessModalOpen = false"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

            <!-- Modal Dialog Panel -->
            <div x-show="rentSuccessModalOpen"
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-6 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 scale-95"
                 class="relative z-10 w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-2xl text-center p-6 sm:p-8">
                
                <!-- Icon Chờ duyệt thanh toán nổi bật -->
                <div class="mx-auto w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-amber-100 dark:bg-amber-950/80 text-amber-600 dark:text-amber-400 flex items-center justify-center shadow-lg shadow-amber-500/20 mb-5 relative">
                    <span class="absolute -top-1 -right-1 w-5 h-5 bg-amber-500 rounded-full animate-ping opacity-75"></span>
                    <svg class="w-10 h-10 sm:w-12 sm:h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>

                <!-- Tiêu đề thông báo chờ duyệt -->
                <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">
                    Đã gửi yêu cầu thuê sách!
                </h3>
                <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 mt-2">
                    Yêu cầu thuê sách của bạn đã được gửi. <span class="font-bold text-slate-700 dark:text-slate-300">Quản trị viên</span> đang đối soát chuyển khoản ngân hàng và sẽ kích hoạt quyền đọc ngay sau khi xét duyệt.
                </p>

                <!-- Thẻ tóm tắt thông tin đơn thuê vừa tạo -->
                <div class="mt-6 p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 text-left space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-200/60 dark:border-slate-700/60 text-xs sm:text-sm">
                        <span class="text-slate-500 dark:text-slate-400">Sách thuê:</span>
                        <span class="font-extrabold text-slate-700 dark:text-white truncate max-w-[200px]" x-text="rentalSuccessData?.book_title || '{{ $product->name }}'"></span>
                    </div>

                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="text-slate-500 dark:text-slate-400">Người thuê:</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="rentalSuccessData?.renter_name || '-'"></span>
                    </div>

                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="text-slate-500 dark:text-slate-400">Thời gian thuê:</span>
                        <span class="font-bold text-amber-600 dark:text-amber-400" x-text="(rentalSuccessData?.rental_days || rentalDays) + ' ngày'"></span>
                    </div>

                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="text-slate-500 dark:text-slate-400">Hạn trả dự kiến:</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="rentalSuccessData?.end_date ? (new Date(rentalSuccessData.end_date.replace(/-/g, '/'))).toLocaleDateString('vi-VN') : calculateEndDate(startDate, rentalDays)"></span>
                    </div>

                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="text-slate-500 dark:text-slate-400">Trạng thái:</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 ring-1 ring-amber-500/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            Chờ Quản trị viên duyệt thanh toán
                        </span>
                    </div>

                    <div class="pt-2 border-t border-slate-200/60 dark:border-slate-700/60 flex items-center justify-between text-xs sm:text-sm">
                        <span class="font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Tổng tiền thanh toán:</span>
                        <span class="text-lg sm:text-xl font-black text-amber-600 dark:text-amber-400"
                              x-text="(new Intl.NumberFormat('vi-VN').format(rentalSuccessData?.total_price || totalPrice) + ' ₫')"></span>
                    </div>

                    <div class="pt-1 flex items-center justify-between text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 font-semibold">
                        <span>Tồn kho sách:</span>
                        <span x-text="'Đã giữ 1 cuốn (Còn ' + currentStock + ' cuốn)'"></span>
                    </div>
                </div>

                <!-- 2 Nút hành động: 'Đóng' hoặc 'Xem đơn thuê' -->
                <div class="mt-6 flex flex-col-reverse sm:flex-row items-center gap-3">
                    <button type="button" 
                            @click="rentSuccessModalOpen = false" 
                            class="w-full sm:flex-1 px-6 py-3.5 rounded-2xl border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 font-extrabold text-sm sm:text-base hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                        Đóng
                    </button>
                    <a :href="rentalSuccessUrl || '{{ session('rental') ? route('rentals.show', session('rental')->id) : '#' }}'" 
                       class="w-full sm:flex-1 inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-white font-extrabold text-sm sm:text-base shadow-lg shadow-amber-500/25 transition hover:scale-[1.02] active:scale-[0.98] cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span x-text="(rentalSuccessData?.total_price == 0) ? 'Xem đơn mượn' : 'Xem đơn thuê'">Xem đơn thuê</span>
                    </a>
                </div>
            </div>
        </div>
    </template>

    <!-- ================================================================= -->
    <!-- MODAL 3B: THÔNG BÁO ĐÃ GỬI YÊU CẦU MƯỢN SÁCH TỚI ADMIN XÉT DUYỆT -->
    <!-- ================================================================= -->
    <template x-teleport="body">
        <div x-show="borrowSuccessModalOpen" 
             x-cloak
             style="display: none;" 
             role="dialog"
             aria-modal="true"
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             @keydown.escape.window="borrowSuccessModalOpen = false">
            <!-- Backdrop -->
            <div x-show="borrowSuccessModalOpen"
                 x-transition:enter="transition-opacity ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="borrowSuccessModalOpen = false"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

            <!-- Modal Dialog Panel -->
            <div x-show="borrowSuccessModalOpen"
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-6 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 scale-95"
                 class="relative z-10 w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-2xl text-center p-6 sm:p-8">
                
                <!-- Icon Chờ duyệt nổi bật -->
                <div class="mx-auto w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-amber-100 dark:bg-amber-950/80 text-amber-600 dark:text-amber-400 flex items-center justify-center shadow-lg shadow-amber-500/20 mb-5 relative">
                    <span class="absolute -top-1 -right-1 w-5 h-5 bg-amber-500 rounded-full animate-ping opacity-75"></span>
                    <svg class="w-10 h-10 sm:w-12 sm:h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>

                <!-- Tiêu đề thông báo -->
                <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white tracking-tight">
                    Đã gửi yêu cầu mượn sách!
                </h3>
                <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 mt-2">
                    Yêu cầu mượn của bạn đã được chuyển đến <span class="font-bold text-slate-700 dark:text-slate-300">Quản trị viên</span> để xét duyệt. Bạn sẽ nhận được sách ngay sau khi được duyệt.
                </p>

                <!-- Thẻ tóm tắt thông tin yêu cầu mượn -->
                <div class="mt-6 p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-800 text-left space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-200/60 dark:border-slate-700/60 text-xs sm:text-sm">
                        <span class="text-slate-500 dark:text-slate-400">Sách mượn:</span>
                        <span class="font-extrabold text-slate-700 dark:text-white truncate max-w-[200px]" x-text="borrowRequestData?.book_title || '{{ $product->name }}'"></span>
                    </div>

                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="text-slate-500 dark:text-slate-400">Độc giả yêu cầu:</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="borrowRequestData?.reader_name || '{{ Auth::user()?->name ?? 'Độc giả' }}'"></span>
                    </div>

                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="text-slate-500 dark:text-slate-400">Ngày yêu cầu:</span>
                        <span class="font-bold text-slate-800 dark:text-slate-200" x-text="borrowRequestData?.request_date || '{{ date('d/m/Y') }}'"></span>
                    </div>

                    <div class="flex items-center justify-between text-xs sm:text-sm">
                        <span class="text-slate-500 dark:text-slate-400">Trạng thái:</span>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 ring-1 ring-amber-500/20">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                            Chờ Quản trị viên duyệt
                        </span>
                    </div>

                    <div class="pt-2 border-t border-slate-200/60 dark:border-slate-700/60 flex items-center justify-between text-xs sm:text-sm">
                        <span class="font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Chi phí:</span>
                        <span class="text-lg sm:text-xl font-black text-emerald-600 dark:text-emerald-400">0 ₫ (Miễn phí)</span>
                    </div>
                </div>

                <!-- Nút hành động -->
                <div class="mt-6">
                    <button type="button" 
                            @click="borrowSuccessModalOpen = false" 
                            class="w-full px-6 py-3.5 rounded-2xl bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white font-extrabold text-sm sm:text-base shadow-lg shadow-slate-900/10 transition hover:scale-[1.01] active:scale-[0.98] cursor-pointer">
                        Đã hiểu & Đóng
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- ============================================== -->
    <!-- MODAL 4: YÊU CẦU ĐĂNG NHẬP / ĐĂNG KÝ TÀI KHOẢN -->
    <!-- ============================================== -->
    <template x-teleport="body">
        <div x-show="loginRequiredModalOpen" 
             x-cloak
             style="display: none;" 
             role="dialog"
             aria-modal="true"
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             @keydown.escape.window="loginRequiredModalOpen = false">
            <!-- Backdrop -->
            <div x-show="loginRequiredModalOpen"
                 x-transition:enter="transition-opacity ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="loginRequiredModalOpen = false"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

            <!-- Modal Dialog Panel -->
            <div x-show="loginRequiredModalOpen"
                 x-transition:enter="transition ease-out duration-250 transform"
                 x-transition:enter-start="opacity-0 translate-y-4 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 scale-95"
                 class="relative z-10 w-full max-w-md max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-2xl text-center p-6 sm:p-8">
                
                <!-- Icon Ổ khóa / Đăng nhập -->
                <div class="mx-auto w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-white flex items-center justify-center shadow-lg shadow-slate-900/10 mb-5 relative border border-slate-200 dark:border-slate-700">
                    <svg class="w-8 h-8 sm:w-10 sm:h-10 text-slate-800 dark:text-slate-100" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>

                <!-- Tiêu đề & Thông điệp -->
                <h3 class="text-2xl font-extrabold text-slate-700 dark:text-white tracking-tight">
                    Yêu cầu đăng nhập
                </h3>
                <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 mt-2.5 leading-relaxed">
                    Bạn cần có tài khoản Độc giả để thêm sách vào giỏ mượn hoặc đọc online.
                </p>

                <!-- Các nút hành động: Đăng nhập ngay, Hủy / Để sau -->
                <div class="mt-7 space-y-3">
                    <a :href="loginUrl" 
                       class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl bg-gradient-to-r from-amber-500 via-amber-600 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-extrabold text-sm sm:text-base shadow-lg shadow-amber-500/25 transition-all duration-200 hover:scale-[1.02] active:scale-[0.98] cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/></svg>
                        <span>Đăng nhập ngay</span>
                    </a>

                    <button type="button" 
                            @click="loginRequiredModalOpen = false" 
                            class="w-full px-6 py-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 font-bold text-xs sm:text-sm transition cursor-pointer">
                        Hủy / Để sau
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- ============================================== -->
    <!-- MODAL 5: GIỚI HẠN THỜI GIAN MƯỢN SÁCH (COOLDOWN) -->
    <!-- ============================================== -->
    <template x-teleport="body">
        <div x-show="cooldownModalOpen" 
             x-cloak
             style="display: none;" 
             role="dialog"
             aria-modal="true"
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             @keydown.escape.window="cooldownModalOpen = false">
            <!-- Backdrop -->
            <div x-show="cooldownModalOpen"
                 x-transition:enter="transition-opacity ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="cooldownModalOpen = false"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

            <!-- Modal Dialog Panel -->
            <div x-show="cooldownModalOpen"
                 x-transition:enter="transition ease-out duration-250 transform"
                 x-transition:enter-start="opacity-0 translate-y-4 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 scale-95"
                 class="relative z-10 w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-3xl border border-amber-200/80 dark:border-amber-900/40 shadow-2xl text-center p-6 sm:p-8">
                
                <!-- Icon Đồng hồ cát -->
                <div class="mx-auto w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-gradient-to-tr from-amber-500/20 to-orange-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center shadow-lg shadow-amber-500/10 mb-5 relative border border-amber-300/40 dark:border-amber-700/50">
                    <svg class="w-8 h-8 sm:w-10 sm:h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>

                <!-- Tiêu đề -->
                <h3 class="text-xl sm:text-2xl font-extrabold text-slate-800 dark:text-white tracking-tight">
                    Thông báo lượt mượn sách
                </h3>

                <!-- Thông báo chính (đếm ngược theo đúng cấu trúc yêu cầu) -->
                <div class="mt-4 p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-amber-900 dark:text-amber-200 text-sm sm:text-base font-bold leading-relaxed">
                    <span x-text="cooldownData?.message || 'Bạn đã mượn rồi, vui lòng chờ hết thời gian làm nguội để mượn lại.'"></span>
                </div>

                <!-- Giải thích quy định -->
                <div class="mt-4 text-xs sm:text-sm text-slate-500 dark:text-slate-400 space-y-2 text-left bg-slate-50 dark:bg-slate-800/50 p-4 rounded-2xl border border-slate-100 dark:border-slate-800">
                    <div class="flex items-start gap-2">
                        <span class="text-amber-500 shrink-0 font-bold">•</span>
                        <span>Mỗi cuốn sách được mượn miễn phí tối đa <strong>2 ngày</strong>.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="text-amber-500 shrink-0 font-bold">•</span>
                        <span>Sau khi hết hạn 2 ngày mượn, bạn cần chờ <strong>5 ngày</strong> (tính từ lúc hết hạn) để mượn lại cuốn sách này.</span>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="text-amber-500 shrink-0 font-bold">•</span>
                        <span>Bạn vẫn có thể lựa chọn <strong>Thuê sách theo ngày</strong> để tiếp tục đọc ngay mà không cần chờ đợi.</span>
                    </div>
                </div>

                <!-- Các nút hành động -->
                <div class="mt-6 flex flex-col sm:flex-row gap-3">
                    <button type="button" 
                            @click="cooldownModalOpen = false; rentModalOpen = true" 
                            class="flex-1 inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl bg-gradient-to-r from-amber-500 via-amber-600 to-amber-700 hover:from-amber-600 hover:to-amber-800 text-white font-extrabold text-sm sm:text-base shadow-lg shadow-amber-500/25 transition-all duration-200 hover:scale-[1.01] active:scale-[0.98] cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Thuê sách đọc ngay</span>
                    </button>

                    <button type="button" 
                            @click="cooldownModalOpen = false" 
                            class="sm:w-36 px-6 py-3.5 rounded-2xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 font-extrabold text-sm sm:text-base transition cursor-pointer">
                        Đã hiểu
                    </button>
                </div>
            </div>
        </div>
    </template>
    </div> 
@endsection
