@extends('layouts.app') 
 
@section('title', 'Danh sách Sách - THƯ VIỆN') 
 
@section('content') 
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6" x-data="{ createModalOpen: false, viewMode: localStorage.getItem('books_view_mode') || 'grid' }" x-init="$watch('createModalOpen', val => { document.body.classList.toggle('overflow-hidden', val); if (!val && window.cleanupAllModalsAndBackdrops) window.cleanupAllModalsAndBackdrops(); })">
        <!-- Breadcrumb Navigation --> 
        <nav class="flex items-center gap-2 text-xs font-medium text-slate-400" aria-label="Breadcrumb"> 
            <a href="{{ route('dashboard') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Trang chủ</span>
            </a> 
            <span>/</span> 
            <span class="text-slate-700 dark:text-slate-300 font-semibold">Sách</span> 
        </nav> 
     
        <!-- Page Header & Action CTA (Admin only) --> 
        @if (auth()->check() && auth()->user()->role === 'admin')
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-2 border-b border-slate-200/60 dark:border-slate-800"> 
                <div> 
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-700 dark:text-white tracking-tight">Quản lý kho Sách</h1> 
                    <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Theo dõi tình trạng kho sách, đơn giá và quản lý ấn phẩm trực quan.</p> 
                </div> 
         
                <div class="flex items-center gap-2"> 
                    <a href="{{ route('products.create', ['mode' => 'json']) }}" 
                       class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-indigo-200 dark:border-indigo-800/80 bg-indigo-50/50 dark:bg-indigo-950/30 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 font-bold text-xs transition" 
                       title="Nhập sản phẩm nhanh từ tệp hoặc chuỗi JSON">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                        <span>Nhập JSON</span>
                    </a>
                    <button type="button" 
                            @click="createModalOpen = true" 
                            title="Thêm sách mới"
                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-slate-900 dark:bg-slate-100 hover:bg-black dark:hover:bg-white text-white dark:text-slate-900 border border-transparent rounded-xl font-bold text-xs uppercase tracking-wider focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 shadow-md shadow-slate-900/10 hover:scale-[1.02] transition-all cursor-pointer"> 
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg> 
                        <span>Thêm sản phẩm mới</span> 
                    </button> 
                    <a href="{{ route('products.create') }}" class="p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-600 dark:text-slate-300 transition" title="Mở trang thêm sản phẩm đầy đủ">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                </div> 
            </div> 
        @endif 
     
        <!-- Category Filter Banner (if filtering by category) -->
        @if (isset($selectedCategory) && $selectedCategory)
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 p-4 bg-white dark:bg-slate-900 border border-slate-200/90 dark:border-slate-800 rounded-2xl shadow-sm animate-fade-in">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-white dark:bg-slate-800 text-slate-800 dark:text-white flex items-center justify-center shrink-0 shadow-xs border border-slate-200/80 dark:border-slate-700">
                        @if ($selectedCategory->isLiterature())
                            <x-icon-book-literature class="w-7 h-7 object-contain" variant="adaptive" alt="{{ $selectedCategory->name }}" />
                        @elseif ($selectedCategory->isScience())
                            <x-icon-science-flask class="w-7 h-7 object-contain" variant="adaptive" alt="{{ $selectedCategory->name }}" />
                        @elseif ($selectedCategory->isEncyclopedia())
                            <x-icon-encyclopedia-books class="w-7 h-7 object-contain" variant="adaptive" alt="{{ $selectedCategory->name }}" />
                        @elseif ($selectedCategory->isDetective())
                            <x-icon-detective-hat class="w-7 h-7 object-contain" variant="adaptive" alt="{{ $selectedCategory->name }}" />
                        @else
                            <svg class="w-5 h-5 text-slate-700 dark:text-slate-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        @endif
                    </div>
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Danh mục đang xem</div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-700 dark:text-white flex items-center gap-2">
                            <span>{{ $selectedCategory->name }}</span>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 border border-slate-200/80 dark:border-slate-700">
                                {{ $products->count() }} ấn phẩm
                            </span>
                        </h2>
                    </div>
                </div>

                <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 hover:text-slate-700 dark:hover:text-white hover:border-slate-400 shadow-2xs transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    <span>Xem tất cả danh mục</span>
                </a>
            </div>
        @endif

        <!-- Statistics Cards (Admin only) --> 
        @if (auth()->check() && auth()->user()->role === 'admin')
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5"> 
                <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-sm flex items-center justify-between hover:shadow-md transition"> 
                    <div> 
                        <div class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Tổng sản phẩm</div> 
                        <div class="text-3xl font-extrabold text-slate-700 dark:text-white mt-1">{{ $totalProducts ?? $products->total() }}</div> 
                    </div> 
                    <div class="w-12 h-12 rounded-2xl bg-slate-50 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center border border-slate-100 dark:border-slate-750"> 
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect width="20" height="14" x="2" y="5" rx="2" stroke-width="2"/><line x1="2" y1="10" x2="22" y2="10" stroke-width="2"/></svg> 
                    </div> 
                </div> 
         
                <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-sm flex items-center justify-between hover:shadow-md transition"> 
                    <div> 
                        <div class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Còn hàng</div> 
                        <div class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ $inStockCount ?? $products->where('stock', '>', 0)->count() }}</div> 
                    </div> 
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-100 dark:border-emerald-800/40"> 
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg> 
                    </div> 
                </div> 
         
                <div class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-sm flex items-center justify-between hover:shadow-md transition"> 
                    <div> 
                        <div class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Hết hàng</div> 
                        <div class="text-3xl font-extrabold text-rose-600 dark:text-rose-400 mt-1">{{ $outOfStockCount ?? $products->where('stock', '<=', 0)->count() }}</div> 
                    </div> 
                    <div class="w-12 h-12 rounded-2xl bg-rose-50 dark:bg-slate-800 text-rose-600 dark:text-rose-400 flex items-center justify-center border border-rose-100 dark:border-rose-800/40"> 
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke-width="2"/><line x1="12" y1="8" x2="12" y2="12" stroke-width="2"/><line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"/></svg> 
                    </div> 
                </div> 
            </div> 
        @endif 
     
        <!-- Container quản lý chế độ xem: Lưới thẻ sách (Grid) / Bảng biểu (Table) --> 
        <div class="space-y-4">
            <!-- Header trang: Tiêu đề Kho sách & Chế độ hiển thị (Lưới / Bảng) -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-1">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 shadow-xs border border-slate-200/80 dark:border-slate-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base sm:text-lg font-bold text-slate-800 dark:text-white tracking-tight">Kho sách thư viện</h2>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200/60 dark:border-indigo-800/60">
                                {{ $products->total() ?? $products->count() }} sách
                            </span>
                        </div>
                        <p class="text-xs text-slate-400 dark:text-slate-500">Khám phá và mượn/thuê sách dễ dàng từ bộ sưu tập của thư viện</p>
                    </div>
                </div>

                <!-- Toggle Switch Chế độ hiển thị: Lưới thẻ / Bảng biểu (Sliding Pill Indicator) -->
                <div class="relative inline-flex p-1 bg-slate-200/70 dark:bg-slate-800/90 rounded-2xl border border-slate-200 dark:border-slate-700/80 shrink-0 select-none self-start sm:self-auto shadow-2xs">
                    <!-- Thanh trượt nền mềm mại -->
                    <div class="absolute top-1 bottom-1 left-1 w-22 sm:w-24 bg-white dark:bg-slate-700 rounded-xl shadow-xs border border-slate-200/80 dark:border-slate-600/50 transition-all duration-300 ease-in-out pointer-events-none"
                         :class="viewMode === 'grid' ? 'translate-x-0' : 'translate-x-full'">
                    </div>

                    <!-- Nút Lưới thẻ -->
                    <button type="button" 
                            @click="viewMode = 'grid'; localStorage.setItem('books_view_mode', 'grid')" 
                            :class="viewMode === 'grid' ? 'text-slate-900 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 font-medium'" 
                            class="relative z-10 w-22 sm:w-24 py-1.5 rounded-xl text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5 transition-colors" :class="viewMode === 'grid' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <rect width="7" height="7" x="3" y="3" rx="1" stroke-width="2"/>
                            <rect width="7" height="7" x="14" y="3" rx="1" stroke-width="2"/>
                            <rect width="7" height="7" x="14" y="14" rx="1" stroke-width="2"/>
                            <rect width="7" height="7" x="3" y="14" rx="1" stroke-width="2"/>
                        </svg>
                        <span>Lưới thẻ</span>
                    </button>

                    <!-- Nút Bảng biểu -->
                    <button type="button" 
                            @click="viewMode = 'table'; localStorage.setItem('books_view_mode', 'table')" 
                            :class="viewMode === 'table' ? 'text-slate-900 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 font-medium'" 
                            class="relative z-10 w-22 sm:w-24 py-1.5 rounded-xl text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5 transition-colors" :class="viewMode === 'table' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <line x1="8" y1="6" x2="21" y2="6" stroke-width="2" stroke-linecap="round"/>
                            <line x1="8" y1="12" x2="21" y2="12" stroke-width="2" stroke-linecap="round"/>
                            <line x1="8" y1="18" x2="21" y2="18" stroke-width="2" stroke-linecap="round"/>
                            <line x1="3" y1="6" x2="3.01" y2="6" stroke-width="2" stroke-linecap="round"/>
                            <line x1="3" y1="12" x2="3.01" y2="12" stroke-width="2" stroke-linecap="round"/>
                            <line x1="3" y1="18" x2="3.01" y2="18" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <span>Bảng biểu</span>
                    </button>
                </div>
            </div>

            <!-- Toolbar: Tìm kiếm, Bộ lọc nhanh, Sắp xếp & Danh mục sách (Đẹp mắt, KHÔNG cuộn thanh cuộn ngang) --> 
            <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl border border-slate-200/90 dark:border-slate-800 p-4 sm:p-5 shadow-sm transition-colors space-y-4">
                <!-- HÀNG 1: Ô tìm kiếm (Rộng rãi bên trái) + Cụm Bộ lọc nhanh & Sắp xếp (bên phải) -->
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <!-- Ô tìm kiếm sách -->
                    <form method="GET" action="{{ route('products.index') }}" class="relative flex-1 max-w-xl">
                        @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif
                        @if(request('price_range')) <input type="hidden" name="price_range" value="{{ request('price_range') }}"> @endif
                        @if(request('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
                        @if(request('rental_type')) <input type="hidden" name="rental_type" value="{{ request('rental_type') }}"> @endif
                        @if(request('sort')) <input type="hidden" name="sort" value="{{ request('sort') }}"> @endif

                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <input type="search" 
                               name="search" 
                               id="search-input" 
                               value="{{ request('search', request('keyword')) }}" 
                               class="w-full pl-10 pr-9 py-2 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/90 hover:border-slate-300 dark:hover:border-slate-600 text-slate-800 dark:text-slate-100 placeholder-slate-400 rounded-xl text-xs sm:text-sm shadow-2xs focus:bg-white dark:focus:bg-slate-850 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all duration-200" 
                               placeholder="Tìm kiếm theo tên sách, tác giả...">
                        @if(request('search') || request('keyword'))
                            <a href="{{ request()->fullUrlWithQuery(['search' => null, 'keyword' => null, 'page' => null]) }}" 
                               class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-rose-500 transition-colors"
                               title="Xóa từ khóa tìm kiếm">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </a>
                        @endif
                    </form>

                    <!-- Cụm Bộ lọc nhanh & Sắp xếp -->
                    <div class="flex items-center flex-wrap gap-2 shrink-0">
                        <!-- 1. Dropdown Mức phí thuê -->
                        @php
                            $currentPrice = request('price_range', '');
                            $priceDisplayMap = [
                                'under_3k' => 'Dưới 3k',
                                '3k_5k' => '3k - 5k',
                                'over_5k' => 'Trên 5k',
                                'under_100k' => 'Dưới 3k',
                                '100k_200k' => '3k - 5k',
                                '200k_500k' => 'Trên 5k',
                                'over_500k' => 'Trên 5k',
                            ];
                            $activePriceLabel = $priceDisplayMap[$currentPrice] ?? null;
                        @endphp

                        <div class="relative shrink-0" x-data="{ openPrice: false }" @click.outside="openPrice = false" @keydown.escape.window="openPrice = false">
                            <button type="button" 
                                    @click="openPrice = !openPrice"
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-200 border cursor-pointer {{ $activePriceLabel ? 'bg-indigo-50 dark:bg-indigo-950/70 border-indigo-300 dark:border-indigo-700 text-indigo-600 dark:text-indigo-400 font-bold shadow-2xs' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 shadow-2xs' }}">
                                <svg class="w-3.5 h-3.5 {{ $activePriceLabel ? 'text-indigo-600 dark:text-indigo-400' : 'text-amber-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>{{ $activePriceLabel ? 'Phí: ' . $activePriceLabel : 'Mức phí thuê' }}</span>
                                <svg class="w-3 h-3 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180 text-indigo-500': openPrice }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <div x-show="openPrice"
                                 x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 -translate-y-1 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 -translate-y-1 scale-95"
                                 class="absolute right-0 mt-1.5 w-48 rounded-xl bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border border-slate-200/90 dark:border-slate-800 shadow-xl p-1 z-50">
                                <div class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 border-b border-slate-100 dark:border-slate-800 mb-1">
                                    Phí thuê mỗi ngày
                                </div>
                                <a href="{{ request()->fullUrlWithQuery(['price_range' => null, 'page' => null]) }}"
                                   class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs font-semibold {{ empty($currentPrice) ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                                    <span>Tất cả mức phí</span>
                                    @if(empty($currentPrice)) <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg> @endif
                                </a>
                                <a href="{{ request()->fullUrlWithQuery(['price_range' => 'under_3k', 'page' => null]) }}"
                                   class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs font-semibold {{ in_array($currentPrice, ['under_3k', 'under_100k']) ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                                    <span>Dưới 3k/ngày</span>
                                    @if(in_array($currentPrice, ['under_3k', 'under_100k'])) <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg> @endif
                                </a>
                                <a href="{{ request()->fullUrlWithQuery(['price_range' => '3k_5k', 'page' => null]) }}"
                                   class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs font-semibold {{ in_array($currentPrice, ['3k_5k', '100k_200k']) ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                                    <span>3k - 5k/ngày</span>
                                    @if(in_array($currentPrice, ['3k_5k', '100k_200k'])) <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg> @endif
                                </a>
                                <a href="{{ request()->fullUrlWithQuery(['price_range' => 'over_5k', 'page' => null]) }}"
                                   class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-xs font-semibold {{ in_array($currentPrice, ['over_5k', '200k_500k', 'over_500k']) ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                                    <span>Trên 5k/ngày</span>
                                    @if(in_array($currentPrice, ['over_5k', '200k_500k', 'over_500k'])) <svg class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg> @endif
                                </a>
                            </div>
                        </div>

                        <!-- 2. Nút Toggle: Sẵn sàng cho thuê (1-click toggle) -->
                        @php
                            $currentStatus = request('status', request('rental_type', ''));
                            $isAvailableOnly = in_array($currentStatus, ['available', 'in_stock', 'rent', 'daily_rental']);
                        @endphp

                        <a href="{{ request()->fullUrlWithQuery(['status' => $isAvailableOnly ? null : 'available', 'rental_type' => null, 'page' => null]) }}"
                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold transition-all duration-200 border shrink-0 cursor-pointer {{ $isAvailableOnly ? 'bg-emerald-600 border-emerald-600 text-white shadow-2xs shadow-emerald-500/20 font-bold' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-emerald-400/60 shadow-2xs' }}"
                           title="{{ $isAvailableOnly ? 'Đang lọc: Chỉ hiện sách sẵn sàng (bấm để hủy)' : 'Bấm để chỉ hiển thị sách sẵn sàng cho thuê' }}">
                            <svg class="w-3.5 h-3.5 {{ $isAvailableOnly ? 'text-white' : 'text-emerald-500' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                @if($isAvailableOnly)
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                @else
                                    <circle cx="12" cy="12" r="9" stroke-width="2"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4"/>
                                @endif
                            </svg>
                            <span>Sẵn sàng cho thuê</span>
                        </a>

                        <!-- 3. Sắp xếp (Dropdown custom Alpine.js) -->
                        <div class="relative shrink-0" 
                             x-data="{ 
                                 open: false, 
                                 selected: '{{ request('sort', 'newest') }}',
                                 options: [
                                     { value: 'newest', label: 'Mới nhất' },
                                     { value: 'most_rented', label: 'Thuê nhiều' },
                                     { value: 'rating', label: 'Đánh giá cao' },
                                     { value: 'price_asc', label: 'Giá tăng dần' },
                                     { value: 'price_desc', label: 'Giá giảm dần' }
                                 ],
                                 get currentLabel() {
                                     const opt = this.options.find(o => o.value === this.selected);
                                     return opt ? opt.label : 'Mới nhất';
                                 },
                                 select(val) {
                                     this.selected = val;
                                     this.open = false;
                                     const url = new URL(window.location.href);
                                     url.searchParams.set('sort', val);
                                     url.searchParams.delete('page');
                                     window.location.href = url.toString();
                                 }
                             }" 
                             @click.outside="open = false" 
                             @keydown.escape.window="open = false">

                            <select id="sort-select" class="hidden" aria-hidden="true">
                                <option value="newest" {{ request('sort', 'newest') == 'newest' ? 'selected' : '' }}>Mới nhất</option>
                                <option value="most_rented" {{ request('sort') == 'most_rented' ? 'selected' : '' }}>Được thuê nhiều nhất</option>
                                <option value="rating" {{ request('sort') == 'rating' ? 'selected' : '' }}>Đánh giá cao nhất</option>
                                <option value="price_asc" {{ request('sort') == 'price_asc' ? 'selected' : '' }}>Giá tăng dần</option>
                                <option value="price_desc" {{ request('sort') == 'price_desc' ? 'selected' : '' }}>Giá giảm dần</option>
                            </select>

                            <button type="button" 
                                    @click="open = !open" 
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-750 text-slate-700 dark:text-slate-200 shadow-2xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 transition-all cursor-pointer select-none"
                                    :class="{ 'ring-2 ring-indigo-500/20 border-indigo-500 dark:border-indigo-400': open }">
                                <span class="whitespace-nowrap" x-text="currentLabel">Mới nhất</span>
                                <svg class="w-3.5 h-3.5 text-slate-400 transition-transform duration-200" 
                                     :class="{ 'rotate-180 text-indigo-500': open }" 
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div x-show="open" 
                                 x-cloak 
                                 x-transition:enter="transition ease-out duration-150" 
                                 x-transition:enter-start="opacity-0 -translate-y-1 scale-95" 
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100" 
                                 x-transition:leave="transition ease-in duration-100" 
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100" 
                                 x-transition:leave-end="opacity-0 -translate-y-1 scale-95" 
                                 class="absolute right-0 mt-1.5 w-48 rounded-xl bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border border-slate-200/90 dark:border-slate-800 shadow-xl p-1 z-50">
                                <div class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 border-b border-slate-100 dark:border-slate-800 mb-1">
                                    Sắp xếp theo
                                </div>
                                <template x-for="item in options" :key="item.value">
                                    <button type="button" 
                                            @click="select(item.value)" 
                                            class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center justify-between transition-colors cursor-pointer"
                                            :class="selected === item.value 
                                                ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400' 
                                                : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800'">
                                        <span x-text="item.label"></span>
                                        <svg x-show="selected === item.value" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- 4. Nút Xóa lọc (nếu có lọc active) -->
                        @php
                            $hasActiveFilters = request()->hasAny(['price_range', 'rental_type', 'status', 'category', 'search', 'keyword']) || (request('sort') && request('sort') !== 'newest');
                        @endphp

                        @if($hasActiveFilters)
                            <a href="{{ route('products.index') }}" 
                               class="inline-flex items-center gap-1 px-3 py-2 rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/60 border border-rose-200/80 dark:border-rose-800/60 transition-colors shrink-0"
                               title="Xóa tất cả bộ lọc">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                <span>Xóa lọc</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- HÀNG 2: Danh mục Thể loại sách (Hiển thị dạng thẻ pill bo tròn tinh tế, TỰ ĐỘNG XUỐNG DÒNG - TUYỆT ĐỐI KHÔNG CÓ THANH CUỘN!) -->
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800/80 flex items-center flex-wrap gap-2" id="filter-tags-container">
                    <span class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider shrink-0 mr-1 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        Danh mục:
                    </span>

                    <a href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}"
                       class="filter-tag-btn {{ !request('category') ? 'active bg-indigo-600 border-indigo-600 text-white font-bold shadow-xs shadow-indigo-500/25' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 hover:border-slate-300 shadow-2xs font-medium' }} inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs transition-all duration-200 border cursor-pointer select-none">
                        <span>Tất cả</span>
                    </a>

                    @if(isset($categories) && $categories->isNotEmpty())
                        @foreach($categories as $cat)
                            <a href="{{ request()->fullUrlWithQuery(['category' => $cat->slug, 'page' => null]) }}"
                               class="filter-tag-btn {{ request('category') === $cat->slug ? 'active bg-indigo-600 border-indigo-600 text-white font-bold shadow-xs shadow-indigo-500/25' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 hover:border-slate-300 shadow-2xs font-medium' }} inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs transition-all duration-200 border cursor-pointer select-none">
                                @if($cat->isLiterature())
                                    <x-icon-book-literature class="w-3.5 h-3.5 object-contain shrink-0" :variant="request('category') === $cat->slug ? 'white' : 'adaptive'" alt="" />
                                @elseif($cat->isScience())
                                    <x-icon-science-flask class="w-3.5 h-3.5 object-contain shrink-0" :variant="request('category') === $cat->slug ? 'white' : 'adaptive'" alt="" />
                                @elseif($cat->isEncyclopedia())
                                    <x-icon-encyclopedia-books class="w-3.5 h-3.5 object-contain shrink-0" :variant="request('category') === $cat->slug ? 'white' : 'adaptive'" alt="" />
                                @elseif($cat->isDetective())
                                    <x-icon-detective-hat class="w-3.5 h-3.5 object-contain shrink-0" :variant="request('category') === $cat->slug ? 'white' : 'adaptive'" alt="" />
                                @endif
                                <span>{{ $cat->name }}</span>
                            </a>
                        @endforeach
                    @else
                        <button type="button" data-filter-tag="tinh-cam" class="filter-tag-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 shadow-2xs"><span>Tình cảm</span></button>
                        <button type="button" data-filter-tag="tam-ly-ky-nang" class="filter-tag-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 shadow-2xs"><span>Tâm lý - Kỹ năng</span></button>
                        <button type="button" data-filter-tag="manga-comic" class="filter-tag-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 shadow-2xs"><span>Manga/Comic</span></button>
                        <button type="button" data-filter-tag="tieu-thuyet" class="filter-tag-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium bg-white dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 shadow-2xs"><span>Tiểu thuyết</span></button>
                    @endif
                </div>
            </div>

            <!-- CHẾ ĐỘ 1: LƯỚI THẺ SÁCH (BOOK CARDS) VỚI STAGGER ANIMATION, HOVER LIFT VÀ IMAGE ZOOM -->
            <div x-show="viewMode === 'grid'" 
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 animate-fade-in-up" id="book-cards-grid">
                    @forelse ($products as $index => $product)
                        @php
                            // Xác định nhãn Hot dựa trên lượt mượn/thuê thực tế (Hot Tuần / Hot Tháng theo chu kỳ tự động reset)
                            $hotBadge = $product->hot_badge;

                            // Đánh giá sao & lượt đánh giá (Rating & Reviews)
                            $ratingScore = number_format(4.6 + (($product->id * 7) % 5) * 0.1, 1);
                            $reviewCount = 45 + (($product->id * 23) % 210);

                            // Phân loại thể loại theo Tag
                            $catSlug = strtolower($product->category?->slug ?? '');
                            $catName = strtolower($product->category?->name ?? '');
                            $prodNameLower = strtolower($product->name);

                            if (str_contains($catSlug, 'tinh-cam') || str_contains($catName, 'tình cảm') || str_contains($catSlug, 'boy-love') || str_contains($catName, 'boy love') || str_contains($prodNameLower, 'yêu') || str_contains($prodNameLower, 'tình')) {
                                $assignedTag = 'tinh-cam';
                            } elseif (str_contains($catSlug, 'khoa-hoc') || str_contains($catName, 'khoa học') || str_contains($catSlug, 'bach-khoa') || str_contains($prodNameLower, 'tư duy') || str_contains($prodNameLower, 'kỹ năng') || str_contains($prodNameLower, 'tâm lý') || str_contains($prodNameLower, 'đắc nhân tâm') || str_contains($prodNameLower, 'thói quen')) {
                                $assignedTag = 'tam-ly-ky-nang';
                            } elseif (str_contains($catSlug, 'truyen-tranh') || str_contains($catName, 'truyện tranh') || str_contains($catSlug, 'manga') || str_contains($catSlug, 'comic') || str_contains($prodNameLower, 'manga') || str_contains($prodNameLower, 'comic') || str_contains($prodNameLower, 'tập') || str_contains($prodNameLower, 'conan') || str_contains($prodNameLower, 'one piece') || str_contains($prodNameLower, 'doraemon')) {
                                $assignedTag = 'manga-comic';
                            } elseif (str_contains($catSlug, 'tieu-thuyet') || str_contains($catName, 'tiểu thuyết') || str_contains($catSlug, 'van-hoc') || str_contains($catName, 'văn học') || str_contains($prodNameLower, 'tiểu thuyết') || str_contains($prodNameLower, 'văn học') || str_contains($prodNameLower, 'rừng na uy') || str_contains($prodNameLower, 'giả kim')) {
                                $assignedTag = 'tieu-thuyet';
                            } else {
                                $modTags = ['tam-ly-ky-nang', 'manga-comic', 'tieu-thuyet', 'tinh-cam'];
                                $assignedTag = $modTags[$product->id % 4];
                            }

                            $readCount = 120 + (($product->id * 43) % 950) + ($product->stock * 3);
                            $createdTimestamp = $product->created_at ? $product->created_at->timestamp : $product->id;
                        @endphp
                        <div class="book-card group bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 overflow-hidden flex flex-col justify-between shadow-sm hover:shadow-md hover:border-slate-300 dark:hover:border-slate-700 transition-all duration-300 cursor-pointer"
                             style="animation-delay: {{ min($index * 0.04, 0.6) }}s;"
                             data-name="{{ strtolower($product->name) }}"
                             data-category="{{ strtolower($product->category?->name ?? '') }}"
                             data-tag="{{ $assignedTag }}"
                             data-rating="{{ $ratingScore }}"
                             data-views="{{ $readCount }}"
                             data-created="{{ $createdTimestamp }}"
                             data-price="{{ (float) $product->price }}"
                             data-stock="{{ (int) $product->stock }}"
                             data-rental="{{ ($product->daily_rental_rate > 0 || $product->rental_price_per_day > 0) ? '1' : '0' }}"
                             data-id="{{ $product->id }}"
                             data-book-card="true"
                             data-book-id="{{ $product->id }}"
                             data-product-url="{{ route('products.show', $product->id) }}"
                             onclick="if (!event.target.closest('button, [data-favorite-action], a, input, form')) { window.location.href = '{{ route('products.show', $product->id) }}'; }">
                            
                            <!-- Khung ảnh bìa sách với overflow-hidden và hiệu ứng zoom nhẹ scale(1.04) -->
                            <div class="relative aspect-[3/4] overflow-hidden bg-slate-100 dark:bg-slate-800/60">
                                <a href="{{ route('products.show', $product->id) }}" class="block w-full h-full">
                                    @if ($product->image_url)
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=600&auto=format&fit=crop&q=80';" class="book-cover-img w-full h-full object-cover transition-transform duration-300 ease group-hover:scale-[1.04]">
                                    @else
                                        <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 dark:text-slate-500 p-6">
                                            <div class="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 flex items-center justify-center shadow-inner mb-2">
                                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                            </div>
                                            <span class="text-xs font-semibold">Chưa có ảnh bìa</span>
                                        </div>
                                    @endif
                                </a>

                                <!-- Nhãn Sách Hot (Badge) góc trên bên trái -->
                                @if ($hotBadge)
                                    <div class="absolute top-2.5 left-2.5 z-10 pointer-events-none">
                                        @if ($hotBadge === 'Hot Tuần')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-400 text-slate-950 border border-amber-300/90 shadow-sm uppercase tracking-wide">
                                                <svg class="w-3.5 h-3.5 shrink-0 text-red-600" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.176 7.547 7.547 0 01-1.705-1.715.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.578 3.75 3.75 0 013.255 3.75z" clip-rule="evenodd" />
                                                </svg>
                                                <span>Hot Tuần</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-600 text-white border border-rose-400/60 shadow-sm uppercase tracking-wide">
                                                <svg class="w-3.5 h-3.5 shrink-0 text-amber-300" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path fill-rule="evenodd" d="M12.963 2.286a.75.75 0 00-1.071-.136 9.742 9.742 0 00-3.539 6.176 7.547 7.547 0 01-1.705-1.715.75.75 0 00-1.152-.082A9 9 0 1015.68 4.534a7.46 7.46 0 01-2.717-2.248zM15.75 14.25a3.75 3.75 0 11-7.313-1.172c.628.465 1.35.81 2.133 1a5.99 5.99 0 011.925-3.578 3.75 3.75 0 013.255 3.75z" clip-rule="evenodd" />
                                                </svg>
                                                <span>Hot Tháng</span>
                                            </span>
                                        @endif
                                    </div>
                                @endif

                                <!-- Nút Tim (Yêu thích) góc trên bên phải - Thu nhỏ gọn gàng -->
                                @if (!auth()->check() || auth()->user()->role !== 'admin')
                                    @guest
                                    <button type="button" 
                                            @click.prevent.stop="window.location.href = '{{ route('login', ['redirect' => route('products.show', $product->id)]) }}'"
                                            data-favorite-action="$store.favorites.toggle({{ $product->id }}, '{{ addslashes($product->name) }}')"
                                            class="absolute top-2.5 right-2.5 z-10 w-7 h-7 sm:w-7.5 sm:h-7.5 rounded-full bg-white/90 dark:bg-slate-900/90 hover:bg-white dark:hover:bg-slate-800 backdrop-blur-md shadow-xs border border-slate-200/80 dark:border-slate-700/80 flex items-center justify-center transition-all duration-200 hover:scale-110 active:scale-90 cursor-pointer group/heart"
                                            title="Đăng nhập để lưu yêu thích"
                                            aria-label="Đăng nhập để lưu yêu thích">
                                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 transition-all duration-200 fill-none text-slate-400 dark:text-slate-400 group-hover/heart:text-rose-500" 
                                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                        </svg>
                                    </button>
                                    @else
                                    <button type="button" 
                                            @click.prevent.stop="$store.favorites.toggle({{ $product->id }}, '{{ addslashes($product->name) }}')"
                                            class="absolute top-2.5 right-2.5 z-10 w-7 h-7 sm:w-7.5 sm:h-7.5 rounded-full bg-white/90 dark:bg-slate-900/90 hover:bg-white dark:hover:bg-slate-800 backdrop-blur-md shadow-xs border border-slate-200/80 dark:border-slate-700/80 flex items-center justify-center transition-all duration-200 hover:scale-110 active:scale-90 cursor-pointer group/heart"
                                            :title="$store.favorites.has({{ $product->id }}) ? 'Bỏ lưu yêu thích' : 'Lưu sách yêu thích'"
                                            aria-label="Lưu sách yêu thích">
                                        <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 transition-all duration-200" 
                                             :class="$store.favorites.has({{ $product->id }}) ? 'fill-rose-500 text-rose-500 scale-110' : 'fill-none text-slate-400 dark:text-slate-400 group-hover/heart:text-rose-500'" 
                                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                        </svg>
                                    </button>
                                    @endguest
                                @endif

                                <!-- Badge Danh mục trên ảnh bìa góc dưới bên trái -->
                                @if ($product->category)
                                    <div class="absolute bottom-2.5 left-2.5 z-10 pointer-events-none">
                                        <span class="inline-flex items-center gap-1.5 text-[10.5px] px-2.5 py-0.5 rounded-full font-bold bg-slate-900/85 dark:bg-slate-950/85 text-white backdrop-blur-md shadow-xs border border-white/10">
                                            @if ($product->category->isLiterature())
                                                <x-icon-book-literature class="w-3 h-3 object-contain shrink-0" variant="white" alt="" />
                                            @elseif ($product->category->isScience())
                                                <x-icon-science-flask class="w-3 h-3 object-contain shrink-0" variant="white" alt="" />
                                            @elseif ($product->category->isEncyclopedia())
                                                <x-icon-encyclopedia-books class="w-3 h-3 object-contain shrink-0" variant="white" alt="" />
                                            @elseif ($product->category->isDetective())
                                                <x-icon-detective-hat class="w-3 h-3 object-contain shrink-0" variant="white" alt="" />
                                            @endif
                                            <span>{{ $product->category->name }}</span>
                                        </span>
                                    </div>
                                @endif

                                <!-- Badge Tồn kho trên ảnh bìa góc dưới bên phải -->
                                <div class="absolute bottom-2.5 right-2.5 z-10 pointer-events-none">
                                    @if ($product->stock > 0)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/95 dark:bg-slate-900/95 text-emerald-700 dark:text-emerald-300 shadow-md backdrop-blur-md border border-emerald-200/60 dark:border-emerald-800/60">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Còn {{ $product->stock }}</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/95 dark:bg-slate-900/95 text-rose-700 dark:text-rose-300 shadow-md backdrop-blur-md border border-rose-200/60 dark:border-rose-800/60">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            <span>Hết hàng</span>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Thông tin sách & nút hành động -->
                            <div class="p-5 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center justify-between text-xs text-slate-400 dark:text-slate-500 mb-1.5">
                                        <span class="font-mono font-semibold">#SP-{{ $product->id }}</span>
                                        @if ($product->daily_rental_rate)
                                            <span class="text-amber-600 dark:text-amber-400 font-bold">Thuê: {{ number_format($product->daily_rental_rate, 0, ',', '.') }} ₫/ngày</span>
                                        @endif
                                    </div>

                                    <a href="{{ route('products.show', $product->id) }}" class="block font-extrabold text-base text-slate-700 dark:text-white hover:text-slate-600 dark:hover:text-slate-300 transition-colors line-clamp-2 leading-snug">
                                        {{ $product->name }}
                                    </a>

                                    @if ($product->author)
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-1 font-medium">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                            <span class="truncate">{{ $product->author }}</span>
                                        </div>
                                    @endif

                                    <!-- Đánh giá sao (Rating) ngay bên dưới tên tác giả -->
                                    <div class="flex items-center gap-2 mt-2">
                                        <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-500/10 dark:bg-amber-400/10 border border-amber-500/20 dark:border-amber-400/20 text-amber-600 dark:text-amber-400">
                                            <span class="text-xs leading-none">⭐</span>
                                            <span class="text-xs font-black text-slate-700 dark:text-amber-300 leading-none">{{ $ratingScore }}/5</span>
                                        </div>
                                        <span class="text-[11px] text-slate-400 dark:text-slate-500 font-medium">({{ $reviewCount }} đánh giá)</span>
                                    </div>

                                    @if ($product->description)
                                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 line-clamp-2 leading-relaxed">
                                            {{ $product->description }}
                                        </p>
                                    @endif
                                </div>

                                <div class="pt-4 mt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="text-[11px] text-slate-400 dark:text-slate-500 block leading-tight">Đơn giá</span>
                                        <span class="text-lg font-black text-slate-700 dark:text-white">
                                            {{ number_format($product->price, 0, ',', '.') }} <span class="text-xs font-semibold text-slate-400">₫</span>
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-1.5">
                                        <!-- Nút Thêm vào giỏ hàng ngay bên trái nút Xem -->
                                        @guest
                                        <a href="{{ route('login', ['redirect' => route('products.show', $product->id)]) }}"
                                           class="inline-flex items-center justify-center p-2 rounded-xl border text-xs font-bold transition-all duration-200 hover:scale-105 active:scale-95 cursor-pointer shadow-xs bg-amber-500/10 hover:bg-amber-500 text-amber-600 hover:text-white dark:bg-amber-400/15 dark:text-amber-300 dark:hover:bg-amber-400 dark:hover:text-slate-950 border-amber-500/20 dark:border-amber-400/30 group/cart"
                                           title="Thêm vào giỏ hàng">
                                            <svg class="w-3.5 h-3.5 transition-transform group-hover/cart:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                            </svg>
                                        </a>
                                        @else
                                        <button type="button" 
                                                @click.prevent.stop="$store.cart.addItem({
                                                    id: {{ $product->id }},
                                                    name: @js($product->name),
                                                    author: @js($product->author ?? ''),
                                                    price: {{ (float) $product->price }},
                                                    daily_rental_rate: {{ (float) $product->daily_rental_rate }},
                                                    image_url: @js($product->image_url),
                                                    stock: {{ (int) $product->stock }}
                                                }, null, $event)" 
                                                :class="$store.cart.hasItem({{ $product->id }}) 
                                                    ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/30 dark:border-emerald-500/40' 
                                                    : 'bg-amber-500/10 hover:bg-amber-500 text-amber-600 hover:text-white dark:bg-amber-400/15 dark:text-amber-300 dark:hover:bg-amber-400 dark:hover:text-slate-950 border-amber-500/20 dark:border-amber-400/30'"
                                                class="inline-flex items-center justify-center p-2 rounded-xl border text-xs font-bold transition-all duration-200 hover:scale-105 active:scale-95 cursor-pointer shadow-xs group/cart"
                                                :title="$store.cart.hasItem({{ $product->id }}) ? 'Đã có trong giỏ hàng (Bấm để thêm tiếp)' : 'Thêm vào giỏ hàng'">
                                            <svg class="w-3.5 h-3.5 transition-transform group-hover/cart:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                            </svg>
                                        </button>
                                        @endguest

                                        <a href="{{ route('products.show', $product->id) }}" class="inline-flex items-center gap-1 px-3.5 py-2 rounded-xl bg-slate-700 hover:bg-slate-800 text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white text-xs font-bold shadow-xs transition hover:scale-105" title="Xem chi tiết">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Xem</span>
                                        </a>

                                        @if (auth()->check() && auth()->user()->role === 'admin')
                                            <a href="{{ route('products.edit', $product->id) }}" class="p-2 rounded-xl text-amber-600 hover:text-amber-700 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/60 border border-amber-200/80 dark:border-amber-800/60 transition" title="Chỉnh sửa">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full py-16 text-center text-slate-400 dark:text-slate-500 text-sm">
                            <div class="w-16 h-16 mx-auto rounded-3xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mb-3">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                            </div>
                            <p class="font-bold text-slate-700 dark:text-slate-300 text-base">Chưa có sản phẩm nào trong cơ sở dữ liệu.</p>
                            <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Các sản phẩm khi được thêm mới sẽ hiển thị tại đây.</p>
                        </div>
                    @endforelse
                </div>

                <div id="no-grid-results" style="display: none;" class="py-16 text-center text-slate-400 dark:text-slate-500 text-sm bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mb-3">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <p class="font-bold text-slate-700 dark:text-slate-300 text-base">Không tìm thấy sách phù hợp với từ khóa.</p>
                </div>
            </div>

            <!-- CHẾ ĐỘ 2: BẢNG DỮ LIỆU SÁCH (TABLE) --> 
            <div x-show="viewMode === 'table'" 
                 x-cloak
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 style="display: none;" 
                 class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-sm overflow-hidden transition-colors"> 
                <div class="overflow-x-auto animate-fade-in-up" id="table-view-content"> 
                    <table class="w-full text-left border-collapse" id="products-table"> 
                        <thead class="bg-slate-50/75 dark:bg-slate-800/60 border-b border-slate-100 dark:border-slate-800"> 
                            <tr> 
                                <th class="px-6 py-4 text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Mã SP</th> 
                                <th class="px-6 py-4 text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Hình ảnh</th> 
                                <th class="px-6 py-4 text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Tên sách / Sản phẩm</th> 
                                <th class="px-6 py-4 text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Đơn giá</th> 
                                <th class="px-6 py-4 text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Tồn kho</th> 
                                <th class="px-6 py-4 text-right text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Thao tác</th> 
                            </tr> 
                        </thead> 
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800"> 
                            @forelse ($products as $product) 
                                @php
                                    $catSlug = strtolower($product->category?->slug ?? '');
                                    $catName = strtolower($product->category?->name ?? '');
                                    $prodNameLower = strtolower($product->name);

                                    if (str_contains($catSlug, 'tinh-cam') || str_contains($catName, 'tình cảm') || str_contains($catSlug, 'boy-love') || str_contains($catName, 'boy love') || str_contains($prodNameLower, 'yêu') || str_contains($prodNameLower, 'tình')) {
                                        $rowTag = 'tinh-cam';
                                    } elseif (str_contains($catSlug, 'khoa-hoc') || str_contains($catName, 'khoa học') || str_contains($catSlug, 'bach-khoa') || str_contains($prodNameLower, 'tư duy') || str_contains($prodNameLower, 'kỹ năng') || str_contains($prodNameLower, 'tâm lý') || str_contains($prodNameLower, 'đắc nhân tâm') || str_contains($prodNameLower, 'thói quen')) {
                                        $rowTag = 'tam-ly-ky-nang';
                                    } elseif (str_contains($catSlug, 'truyen-tranh') || str_contains($catName, 'truyện tranh') || str_contains($catSlug, 'manga') || str_contains($catSlug, 'comic') || str_contains($prodNameLower, 'manga') || str_contains($prodNameLower, 'comic') || str_contains($prodNameLower, 'tập') || str_contains($prodNameLower, 'conan') || str_contains($prodNameLower, 'one piece') || str_contains($prodNameLower, 'doraemon')) {
                                        $rowTag = 'manga-comic';
                                    } elseif (str_contains($catSlug, 'tieu-thuyet') || str_contains($catName, 'tiểu thuyết') || str_contains($catSlug, 'van-hoc') || str_contains($catName, 'văn học') || str_contains($prodNameLower, 'tiểu thuyết') || str_contains($prodNameLower, 'văn học') || str_contains($prodNameLower, 'rừng na uy') || str_contains($prodNameLower, 'giả kim')) {
                                        $rowTag = 'tieu-thuyet';
                                    } else {
                                        $modTags = ['tam-ly-ky-nang', 'manga-comic', 'tieu-thuyet', 'tinh-cam'];
                                        $rowTag = $modTags[$product->id % 4];
                                    }
                                    $rowRating = number_format(4.6 + (($product->id * 7) % 5) * 0.1, 1);
                                    $rowViews = 120 + (($product->id * 43) % 950) + ($product->stock * 3);
                                    $rowCreated = $product->created_at ? $product->created_at->timestamp : $product->id;
                                @endphp
                                <tr class="product-row hover:bg-slate-50/75 dark:hover:bg-slate-800/40 transition-colors cursor-pointer"
                                    data-name="{{ strtolower($product->name) }}"
                                    data-category="{{ strtolower($product->category?->name ?? '') }}"
                                    data-tag="{{ $rowTag }}"
                                    data-rating="{{ $rowRating }}"
                                    data-views="{{ $rowViews }}"
                                    data-created="{{ $rowCreated }}"
                                    data-price="{{ (float) $product->price }}"
                                    data-stock="{{ (int) $product->stock }}"
                                    data-rental="{{ ($product->daily_rental_rate > 0 || $product->rental_price_per_day > 0) ? '1' : '0' }}"
                                    data-id="{{ $product->id }}"
                                    data-book-id="{{ $product->id }}"
                                    data-product-url="{{ route('products.show', $product->id) }}"
                                    onclick="if (!event.target.closest('button, [data-favorite-action], a, input, form')) { window.location.href = '{{ route('products.show', $product->id) }}'; }">
                                    <td class="px-6 py-4 whitespace-nowrap text-xs font-bold text-slate-400 dark:text-slate-500">#{{ $product->id }}</td> 
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($product->image_url)
                                            <a href="{{ route('products.show', $product->id) }}" class="block w-12 h-16 rounded-xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-xs hover:scale-105 transition-transform duration-150">
                                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" loading="lazy" onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=600&auto=format&fit=crop&q=80';" class="w-full h-full object-cover">
                                            </a>
                                        @else
                                            <div class="w-12 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 flex items-center justify-center text-slate-400 dark:text-slate-500 shadow-xs">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4"> 
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('products.show', $product->id) }}" class="text-sm font-bold text-slate-700 dark:text-white hover:text-slate-600 dark:hover:text-slate-300 transition-colors"> 
                                                {{ $product->name }} 
                                            </a>
                                            @if ($product->category)
                                                <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="inline-flex items-center gap-1 text-[10px] px-2 py-0.5 rounded-full font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700 transition">
                                                    @if ($product->category->isLiterature())
                                                        <x-icon-book-literature class="w-3 h-3 object-contain shrink-0" variant="adaptive" alt="" />
                                                    @elseif ($product->category->isScience())
                                                        <x-icon-science-flask class="w-3 h-3 object-contain shrink-0" variant="adaptive" alt="" />
                                                    @elseif ($product->category->isEncyclopedia())
                                                        <x-icon-encyclopedia-books class="w-3 h-3 object-contain shrink-0" variant="adaptive" alt="" />
                                                    @elseif ($product->category->isDetective())
                                                        <x-icon-detective-hat class="w-3 h-3 object-contain shrink-0" variant="adaptive" alt="" />
                                                    @endif
                                                    <span>{{ $product->category->name }}</span>
                                                </a>
                                            @endif
                                        </div>
                                        @if ($product->author)
                                            <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 font-medium">Tác giả: {{ $product->author }}</div>
                                        @endif
                                        @if ($product->description) 
                                            <div class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 truncate max-w-sm">{{ Str::limit($product->description, 65) }}</div> 
                                        @endif 
                                    </td> 
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-slate-700 dark:text-white"> 
                                        {{ number_format($product->price, 0, ',', '.') }} <span class="text-xs font-medium text-slate-500 dark:text-slate-400">₫</span>
                                    </td> 
                                    <td class="px-6 py-4 whitespace-nowrap"> 
                                        @if ($product->stock > 0) 
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800/60">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                <span>Còn {{ $product->stock }} cuốn</span>
                                            </span> 
                                        @else 
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200/60 dark:border-rose-800/60">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                <span>Hết hàng</span>
                                            </span> 
                                        @endif 
                                    </td> 
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium"> 
                                        <div class="inline-flex items-center gap-2"> 
                                            @if ($product->stock > 0 && (!auth()->check() || auth()->user()->role !== 'admin'))
                                                @guest
                                                <a href="{{ route('login', ['redirect' => route('products.show', $product->id)]) }}"
                                                   class="inline-flex items-center gap-1 text-amber-700 dark:text-amber-300 hover:text-amber-900 dark:hover:text-amber-100 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/50 px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-amber-200/80 dark:border-amber-800/60 transition-colors cursor-pointer" 
                                                   title="Thêm vào giỏ sách">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                                    <span>+ Giỏ</span>
                                                </a>
                                                @else
                                                <button type="button" 
                                                        @click="$store.cart.addItem({
                                                            id: {{ $product->id }},
                                                            name: '{{ addslashes($product->name) }}',
                                                            author: '{{ addslashes($product->author ?? '') }}',
                                                            price: {{ (float) $product->price }},
                                                            daily_rental_rate: {{ (float) $product->daily_rental_rate }},
                                                            image_url: '{{ $product->image_url }}',
                                                            stock: {{ $product->stock }}
                                                        }, null, $event)" 
                                                        class="inline-flex items-center gap-1 text-amber-700 dark:text-amber-300 hover:text-amber-900 dark:hover:text-amber-100 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/50 px-2.5 py-1.5 rounded-lg text-xs font-semibold border border-amber-200/80 dark:border-amber-800/60 transition-colors cursor-pointer" 
                                                        title="Thêm vào giỏ sách">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                                    <span>+ Giỏ</span>
                                                </button>
                                                @endguest
                                            @endif

                                            <a href="{{ route('products.show', $product->id) }}" class="inline-flex items-center gap-1 text-slate-700 dark:text-slate-300 hover:text-slate-700 dark:hover:text-white bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span>Xem</span>
                                            </a> 
                                             
                                            @if (auth()->check() && auth()->user()->role === 'admin') 
                                                <a href="{{ route('products.edit', $product->id) }}" class="inline-flex items-center gap-1 text-amber-700 dark:text-amber-300 hover:text-amber-800 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/50 px-3 py-1.5 rounded-lg text-xs font-semibold border border-amber-200/80 dark:border-amber-800/60 transition-colors">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                    <span>Sửa</span>
                                                </a> 

                                                <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa sản phẩm này không?');"> 
                                                    @csrf 
                                                    @method('DELETE') 
                                                    <button type="submit" class="inline-flex items-center gap-1 text-rose-700 dark:text-rose-300 hover:text-rose-800 bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-100 dark:hover:bg-rose-900/50 px-3 py-1.5 rounded-lg text-xs font-semibold border border-rose-200/80 dark:border-rose-800/60 transition-colors">
                                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                        <span>Xóa</span>
                                                    </button> 
                                                </form> 
                                            @endif 
                                        </div> 
                                    </td> 
                                </tr> 
                            @empty 
                                <tr> 
                                    <td colspan="6" class="px-6 py-16 text-center text-slate-400 dark:text-slate-500 text-sm"> 
                                        <div class="w-16 h-16 mx-auto rounded-3xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mb-3">
                                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                        </div>
                                        <p class="font-bold text-slate-700 dark:text-slate-300 text-base">Chưa có sản phẩm nào trong cơ sở dữ liệu.</p>
                                        <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Các sản phẩm khi được thêm mới sẽ hiển thị tại đây.</p>
                                    </td> 
                                </tr> 
                            @endforelse 
                        </tbody> 
                    </table> 
                </div> 
            </div> 

            <!-- Phân trang danh sách sản phẩm (24 sản phẩm/trang) -->
            @if ($products->hasPages())
                <div class="mt-8 p-4 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/90 dark:border-slate-800 shadow-sm">
                    {{ $products->links() }}
                </div>
            @endif
        </div>

        <!-- MODAL FORM THÊM SẢN PHẨM MỚI (Admin) -->
        @if (auth()->check() && auth()->user()->role === 'admin')
            <template x-teleport="body">
                <div x-show="createModalOpen" 
                     x-cloak
                     style="display: none;"
                     class="fixed inset-0 z-50 flex items-center justify-center p-4"
                     aria-labelledby="create-modal-title" role="dialog" aria-modal="true"
                     @keydown.escape.window="createModalOpen = false">
                
                <!-- Backdrop làm mờ -->
                <div x-show="createModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity"
                     @click="createModalOpen = false"></div>

                <div x-show="createModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100 scale-100"
                     x-transition:leave-end="opacity-0 scale-95"
                     class="relative z-10 w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-3xl bg-white dark:bg-slate-900 text-left shadow-2xl transition-all border border-slate-200/80 dark:border-slate-800"
                     @click.stop>
                        
                        <!-- Modal Header -->
                        <div class="flex items-center justify-between px-6 py-5 border-b border-slate-100 dark:border-slate-800">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                </div>
                                <div>
                                    <h3 class="text-lg font-extrabold text-slate-700 dark:text-white" id="create-modal-title">
                                        Thêm sản phẩm mới
                                    </h3>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        Điền đầy đủ thông tin để lưu sách mới vào cơ sở dữ liệu
                                    </p>
                                </div>
                            </div>
                            <button type="button" 
                                    @click="createModalOpen = false" 
                                    class="p-2 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <!-- Modal Form -->
                        <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                            @csrf

                            <!-- Hàng 1: Tên sách & Tác giả -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="modal_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                        Tên sách <span class="text-rose-500">*</span>
                                    </label>
                                    <input type="text" name="name" id="modal_name" required 
                                           class="w-full px-3.5 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 dark:placeholder-slate-500 transition"
                                           placeholder="Ví dụ: Đắc Nhân Tâm, Clean Code...">
                                </div>

                                <div>
                                    <label for="modal_author" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                        Tác giả
                                    </label>
                                    <input type="text" name="author" id="modal_author" 
                                           class="w-full px-3.5 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 dark:placeholder-slate-500 transition"
                                           placeholder="Ví dụ: Dale Carnegie, Robert C. Martin...">
                                </div>
                            </div>

                            <!-- Hàng 2: Danh mục & Số lượng tồn kho -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="modal_category_id" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                        Danh mục
                                    </label>
                                    <select name="category_id" id="modal_category_id" 
                                            class="w-full px-3.5 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 transition">
                                        <option value="">-- Chọn thể loại / danh mục --</option>
                                        @if(isset($categories))
                                            @foreach ($categories as $cat)
                                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>

                                <div>
                                    <label for="modal_stock" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                        Số lượng tồn kho
                                    </label>
                                    <input type="number" name="stock" id="modal_stock" min="0" value="1" 
                                           class="w-full px-3.5 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 font-semibold transition"
                                           placeholder="1">
                                </div>
                            </div>

                            <!-- Hàng 3: Đơn giá bán lẻ & Phí thuê theo ngày -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="modal_price" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                        Đơn giá bán lẻ (VNĐ) <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="relative">
                                        <input type="number" name="price" id="modal_price" required min="0" step="1000" 
                                               class="w-full pl-3.5 pr-10 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 font-semibold transition"
                                               placeholder="150000">
                                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-xs font-bold text-slate-400">₫</div>
                                    </div>
                                </div>

                                <div>
                                    <label for="modal_rental_price" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                        Phí thuê theo ngày (VNĐ)
                                    </label>
                                    <div class="relative">
                                        <input type="number" name="rental_price_per_day" id="modal_rental_price" min="0" step="500" 
                                               class="w-full pl-3.5 pr-10 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 font-semibold transition"
                                               placeholder="Mặc định: 5% giá sách/ngày">
                                        <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-xs font-bold text-slate-400">₫</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Hàng 4: Hình ảnh bìa sách (Upload file hoặc nhập link URL ảnh) -->
                            <div x-data="{
                                mode: 'upload',
                                preview: '',
                                urlVal: '',
                                onFile(e) {
                                    const file = e.target.files[0];
                                    if (file) {
                                        this.preview = URL.createObjectURL(file);
                                    }
                                },
                                onUrl() {
                                    this.preview = this.urlVal.trim();
                                },
                                clear() {
                                    this.preview = '';
                                    this.urlVal = '';
                                    const fi = document.getElementById('modal_image_file');
                                    if (fi) fi.value = '';
                                }
                            }" class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                                        Hình ảnh bìa sách
                                    </label>
                                    <div class="inline-flex p-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                        <button type="button" @click="mode = 'upload'"
                                                :class="mode === 'upload' ? 'bg-white dark:bg-slate-900 text-slate-700 dark:text-white font-bold shadow-2xs' : 'text-slate-500 dark:text-slate-400'"
                                                class="px-2.5 py-1 rounded-md transition text-xs cursor-pointer">
                                            Upload file
                                        </button>
                                        <button type="button" @click="mode = 'url'"
                                                :class="mode === 'url' ? 'bg-white dark:bg-slate-900 text-slate-700 dark:text-white font-bold shadow-2xs' : 'text-slate-500 dark:text-slate-400'"
                                                class="px-2.5 py-1 rounded-md transition text-xs cursor-pointer">
                                            Link URL
                                        </button>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3">
                                    <!-- Xem trước ảnh -->
                                    <div x-show="preview" class="relative w-16 h-22 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 shadow-xs shrink-0 bg-slate-100 dark:bg-slate-800">
                                        <img :src="preview" alt="Xem trước" class="w-full h-full object-cover" x-on:error="preview = ''">
                                        <button type="button" @click="clear()" class="absolute top-1 right-1 p-0.5 bg-rose-600 text-white rounded-full hover:bg-rose-700 shadow transition" title="Xóa ảnh">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </button>
                                    </div>

                                    <!-- Upload file input -->
                                    <div x-show="mode === 'upload'" class="flex-1">
                                        <label for="modal_image_file" class="flex flex-col items-center justify-center border-2 border-dashed border-slate-200 dark:border-slate-700 hover:border-slate-400 dark:hover:border-slate-500 rounded-xl p-3 cursor-pointer bg-slate-50/50 dark:bg-slate-800/40 hover:bg-slate-100/50 transition">
                                            <svg class="w-5 h-5 text-slate-400 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Chọn tệp ảnh bìa (PNG, JPG, WEBP tối đa 2MB)</span>
                                            <input type="file" name="image" id="modal_image_file" accept="image/*" @change="onFile" class="hidden">
                                        </label>
                                    </div>

                                    <!-- URL input -->
                                    <div x-show="mode === 'url'" style="display: none;" class="flex-1">
                                        <input type="url" name="image_url" id="modal_image_url" 
                                               x-model="urlVal" @input="onUrl()"
                                               placeholder="Dán link ảnh (https://...)" 
                                               class="w-full px-3.5 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 placeholder-slate-400 transition">
                                        <p class="text-[10px] text-slate-400 mt-1">Dán link ảnh trực tiếp bắt đầu bằng http:// hoặc https://</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Hàng 5: Mô tả tóm tắt sách -->
                            <div>
                                <label for="modal_description" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                    Mô tả tóm tắt
                                </label>
                                <textarea name="description" id="modal_description" rows="2" 
                                          class="w-full px-3.5 py-2 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 dark:placeholder-slate-500 transition"
                                          placeholder="Nhập tóm tắt nội dung sách..."></textarea>
                            </div>

                            <!-- Footer Buttons: Hủy & Lưu / Thêm mới -->
                            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                                <button type="button" 
                                        @click="createModalOpen = false" 
                                        class="px-4 py-2 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                                    Hủy
                                </button>
                                <button type="submit" 
                                        class="inline-flex items-center gap-2 px-6 py-2.5 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white text-sm font-bold rounded-xl shadow-md shadow-slate-900/10 hover:scale-[1.02] transition-all cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Lưu / Thêm mới</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        @endif
    </div>
@endsection 
 
@push('scripts') 
<script> 
    document.addEventListener('DOMContentLoaded', function () {
        const searchInput = document.getElementById('search-input');
        const sortSelect = document.getElementById('sort-select');
        const filterTagBtns = document.querySelectorAll('.filter-tag-btn');
        let currentTag = 'all';

        function updateFilterTagButtons() {
            filterTagBtns.forEach(btn => {
                const tag = btn.getAttribute('data-filter-tag');
                if (tag === currentTag) {
                    btn.className = 'filter-tag-btn active inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold transition-all duration-200 cursor-pointer shrink-0 shadow-2xs border bg-indigo-600 border-indigo-600 text-white shadow-indigo-500/25 active:scale-95';
                } else {
                    btn.className = 'filter-tag-btn inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-medium transition-all duration-200 cursor-pointer shrink-0 shadow-2xs border bg-slate-100/80 dark:bg-slate-800/80 border-slate-200/80 dark:border-slate-700/80 text-slate-600 dark:text-slate-300 hover:bg-slate-200/80 dark:hover:bg-slate-700 hover:text-slate-700 dark:hover:text-white active:scale-95';
                }
            });
        }

        function applySortAndFilter() {
            const keyword = (searchInput ? searchInput.value : '').toLowerCase().trim();
            const sortBy = sortSelect ? sortSelect.value : 'newest';
            let visibleGridCount = 0;
            let visibleTableCount = 0;

            // 1. Xử lý Lưới thẻ sách (Grid)
            const gridContainer = document.getElementById('book-cards-grid');
            if (gridContainer) {
                const cards = Array.from(gridContainer.querySelectorAll('.book-card'));

                cards.forEach(card => {
                    const name = (card.getAttribute('data-name') || '').toLowerCase();
                    const cat = (card.getAttribute('data-category') || '').toLowerCase();
                    const tag = card.getAttribute('data-tag') || '';

                    const matchTag = (currentTag === 'all') || (tag === currentTag);
                    const matchKeyword = (keyword === '') || name.includes(keyword) || cat.includes(keyword);

                    const isMatch = matchTag && matchKeyword;
                    card.style.display = isMatch ? '' : 'none';
                    if (isMatch) visibleGridCount++;
                });

                // Sắp xếp Cards
                const sortedCards = [...cards].sort((a, b) => {
                    if (sortBy === 'newest') {
                        const dateA = parseInt(a.getAttribute('data-created') || a.getAttribute('data-id') || 0);
                        const dateB = parseInt(b.getAttribute('data-created') || b.getAttribute('data-id') || 0);
                        return dateB - dateA;
                    } else if (sortBy === 'most_rented' || sortBy === 'popular') {
                        const viewsA = parseInt(a.getAttribute('data-views') || 0);
                        const viewsB = parseInt(b.getAttribute('data-views') || 0);
                        return viewsB - viewsA;
                    } else if (sortBy === 'rating') {
                        const rateA = parseFloat(a.getAttribute('data-rating') || 0);
                        const rateB = parseFloat(b.getAttribute('data-rating') || 0);
                        return rateB - rateA;
                    } else if (sortBy === 'price_asc') {
                        const priceA = parseFloat(a.getAttribute('data-price') || 0);
                        const priceB = parseFloat(b.getAttribute('data-price') || 0);
                        return priceA - priceB;
                    } else if (sortBy === 'price_desc') {
                        const priceA = parseFloat(a.getAttribute('data-price') || 0);
                        const priceB = parseFloat(b.getAttribute('data-price') || 0);
                        return priceB - priceA;
                    }
                    return 0;
                });

                sortedCards.forEach(card => gridContainer.appendChild(card));

                const noGridResults = document.getElementById('no-grid-results');
                if (noGridResults) {
                    noGridResults.style.display = (visibleGridCount === 0) ? 'block' : 'none';
                }
            }

            // 2. Xử lý Bảng biểu (Table)
            const tableBody = document.querySelector('#products-table tbody');
            if (tableBody) {
                const rows = Array.from(tableBody.querySelectorAll('.product-row'));
                rows.forEach(row => {
                    const name = (row.getAttribute('data-name') || '').toLowerCase();
                    const cat = (row.getAttribute('data-category') || '').toLowerCase();
                    const tag = row.getAttribute('data-tag') || '';

                    const matchTag = (currentTag === 'all') || (tag === currentTag);
                    const matchKeyword = (keyword === '') || name.includes(keyword) || cat.includes(keyword);

                    const isMatch = matchTag && matchKeyword;
                    row.style.display = isMatch ? '' : 'none';
                    if (isMatch) visibleTableCount++;
                });

                // Sắp xếp Rows
                const sortedRows = [...rows].sort((a, b) => {
                    if (sortBy === 'newest') {
                        const dateA = parseInt(a.getAttribute('data-created') || a.getAttribute('data-id') || 0);
                        const dateB = parseInt(b.getAttribute('data-created') || b.getAttribute('data-id') || 0);
                        return dateB - dateA;
                    } else if (sortBy === 'most_rented' || sortBy === 'popular') {
                        const viewsA = parseInt(a.getAttribute('data-views') || 0);
                        const viewsB = parseInt(b.getAttribute('data-views') || 0);
                        return viewsB - viewsA;
                    } else if (sortBy === 'rating') {
                        const rateA = parseFloat(a.getAttribute('data-rating') || 0);
                        const rateB = parseFloat(b.getAttribute('data-rating') || 0);
                        return rateB - rateA;
                    } else if (sortBy === 'price_asc') {
                        const priceA = parseFloat(a.getAttribute('data-price') || 0);
                        const priceB = parseFloat(b.getAttribute('data-price') || 0);
                        return priceA - priceB;
                    } else if (sortBy === 'price_desc') {
                        const priceA = parseFloat(a.getAttribute('data-price') || 0);
                        const priceB = parseFloat(b.getAttribute('data-price') || 0);
                        return priceB - priceA;
                    }
                    return 0;
                });

                sortedRows.forEach(row => tableBody.appendChild(row));
            }
        function triggerContentAnimation() {
            const gridEl = document.getElementById('book-cards-grid');
            const tableEl = document.getElementById('table-view-content');
            [gridEl, tableEl].forEach(el => {
                if (el) {
                    el.classList.remove('animate-fade-in-up');
                    void el.offsetWidth;
                    el.classList.add('animate-fade-in-up');
                }
            });
        }

        filterTagBtns.forEach(btn => {
            btn.addEventListener('click', function () {
                currentTag = this.getAttribute('data-filter-tag') || 'all';
                updateFilterTagButtons();
                applySortAndFilter();
                triggerContentAnimation();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applySortAndFilter);
        }

        if (sortSelect) {
            sortSelect.addEventListener('change', function () {
                applySortAndFilter();
                triggerContentAnimation();
            });
        }
    });
</script> 
@endpush
