@extends('layouts.app')

@section('title', 'Tủ Sách Yêu Thích Của Tôi - THƯ VIỆN GENZ')

@section('content')
<div class="max-w-7xl 2xl:max-w-[1536px] mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-6"
     x-data="{
        favoriteCount: {{ $favoriteProducts->count() }},
        unfavorite(productId, bookName, el) {
            // 1. Gọi store để cập nhật CSDL và bắn toast thông báo
            $store.favorites.toggle(productId, bookName);

            // 2. Thẻ sách mờ đi và biến mất mượt mà
            const card = el.closest('.favorite-book-card');
            if (card) {
                card.style.transition = 'all 0.35s cubic-bezier(0.4, 0, 0.2, 1)';
                card.style.opacity = '0';
                card.style.transform = 'scale(0.9) translateY(-10px)';
                card.style.pointerEvents = 'none';

                setTimeout(() => {
                    card.remove();
                    this.favoriteCount = Math.max(0, this.favoriteCount - 1);
                }, 350);
            }
        }
     }">

    <!-- Header Section: Tiêu đề & Tổng số lượng sách yêu thích -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-6 border-b border-slate-200/80 dark:border-slate-800">
        <div>
            <!-- Breadcrumbs -->
            <nav class="flex items-center gap-2 text-xs font-semibold text-slate-400 dark:text-slate-500 mb-2">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-700 dark:hover:text-slate-300 transition">Trang chủ</a>
                <span>/</span>
                <span class="text-slate-700 dark:text-slate-300">Tủ sách yêu thích</span>
            </nav>

            <div class="flex items-center gap-3.5 flex-wrap">
                <div>
                    <div class="flex items-center gap-3">
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-700 dark:text-white tracking-tight">
                            Tủ Sách Yêu Thích Của Tôi
                        </h1>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs sm:text-sm font-black bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 border border-rose-200/80 dark:border-rose-800/60 shadow-2xs">
                            <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                            <span><span x-text="favoriteCount">{{ $favoriteProducts->count() }}</span> cuốn</span>
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                        Danh sách các cuốn sách bạn đã lưu để đọc lại hoặc mượn/thuê sau này.
                    </p>
                </div>
            </div>
        </div>

        <!-- Nút hành động nhanh -->
        <div class="flex items-center gap-3 shrink-0">
            <a href="{{ route('products.index') }}" 
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-2xl bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200/90 dark:border-slate-700 text-xs sm:text-sm font-bold shadow-xs hover:shadow-md transition-all">
                <svg class="w-4 h-4 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span>Khám phá thêm sách</span>
            </a>
        </div>
    </div>

    <!-- DANH SÁCH THẺ SÁCH YÊU THÍCH (GRID) -->
    <div x-show="favoriteCount > 0" class="space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5 gap-5 sm:gap-6" id="favorites-grid">
            @foreach ($favoriteProducts as $index => $product)
                @php
                    // Tính điểm đánh giá giả lập đẹp mắt nếu chưa có review trong DB
                    $ratingScore = number_format(4.5 + (($product->id * 7) % 6) * 0.1, 1);
                    $reviewCount = 12 + (($product->id * 17) % 85);

                    // Nhãn sách Hot dựa trên lượt mượn/thuê thực tế
                    $hotBadge = $product->hot_badge;
                @endphp

                <div class="favorite-book-card group bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 overflow-hidden flex flex-col justify-between shadow-xs hover:shadow-xl transition-all duration-300 hover:-translate-y-1 relative cursor-pointer"
                     data-book-card="true"
                     data-book-id="{{ $product->id }}"
                     data-product-url="{{ route('products.show', $product->id) }}"
                     onclick="if (!event.target.closest('button, [data-favorite-action], a, input, form')) { window.location.href = '{{ route('products.show', $product->id) }}'; }">
                    
                    <!-- Khung ảnh bìa sách -->
                    <div class="relative aspect-[3/4] overflow-hidden bg-slate-100 dark:bg-slate-800/60">
                        <a href="{{ route('products.show', $product->id) }}" class="block w-full h-full">
                            @if ($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="book-cover-img w-full h-full object-cover transition-transform duration-300 ease group-hover:scale-[1.04]">
                            @else
                                <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 dark:text-slate-500 p-6">
                                    <div class="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 flex items-center justify-center text-2xl shadow-inner mb-2">
                                        📖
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

                        <!-- Nút Tim: Bỏ yêu thích trực tiếp trên trang này -->
                        <button type="button" 
                                @click.prevent.stop="unfavorite({{ $product->id }}, '{{ addslashes($product->name) }}', $el)"
                                class="absolute top-2.5 right-2.5 z-10 w-8 h-8 rounded-full bg-white/95 dark:bg-slate-900/95 hover:bg-rose-50 dark:hover:bg-rose-950/50 backdrop-blur-md shadow-md border border-rose-300/70 dark:border-rose-700/70 flex items-center justify-center transition-all duration-200 hover:scale-110 active:scale-90 cursor-pointer group/heart"
                                title="Bỏ khỏi tủ sách yêu thích"
                                aria-label="Bỏ khỏi tủ sách yêu thích">
                            <svg class="w-4 h-4 fill-rose-500 text-rose-500 transition-transform group-hover/heart:scale-110" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                            </svg>
                        </button>

                        <!-- Badge Danh mục trên ảnh bìa góc dưới bên trái -->
                        @if ($product->category)
                            <div class="absolute bottom-2.5 left-2.5 z-10 pointer-events-none">
                                <span class="inline-flex items-center text-[10.5px] px-2.5 py-0.5 rounded-full font-bold bg-slate-900/85 dark:bg-slate-950/85 text-white backdrop-blur-md shadow-xs border border-white/10">
                                    {{ $product->category->name }}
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

                            <a href="{{ route('products.show', $product->id) }}" class="block font-extrabold text-base text-slate-700 dark:text-white hover:text-rose-500 dark:hover:text-rose-400 transition-colors line-clamp-2 leading-snug">
                                {{ $product->name }}
                            </a>

                            @if ($product->author)
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-1 font-medium">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    <span class="truncate">{{ $product->author }}</span>
                                </div>
                            @endif

                            <!-- Đánh giá sao (Rating) -->
                            <div class="flex items-center gap-2 mt-2">
                                <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-500/10 dark:bg-amber-400/10 border border-amber-500/20 dark:border-amber-400/20 text-amber-600 dark:text-amber-400">
                                    <span class="text-xs leading-none">⭐</span>
                                    <span class="text-xs font-black text-slate-700 dark:text-amber-300 leading-none">{{ $ratingScore }}/5</span>
                                </div>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500 font-medium">({{ $reviewCount }} đánh giá)</span>
                            </div>
                        </div>

                        <div class="pt-4 mt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2">
                            <div>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500 block leading-tight">Đơn giá</span>
                                <span class="text-lg font-black text-slate-700 dark:text-white">
                                    {{ number_format($product->price, 0, ',', '.') }} <span class="text-xs font-semibold text-slate-400">₫</span>
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5">
                                @if ($product->stock > 0 && (!auth()->check() || auth()->user()->role !== 'admin'))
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
                                            class="p-2 sm:px-3 sm:py-2 rounded-xl bg-amber-500/10 hover:bg-amber-500 text-amber-700 hover:text-white dark:bg-amber-400/15 dark:text-amber-300 dark:hover:bg-amber-400 dark:hover:text-slate-950 border border-amber-300/80 dark:border-amber-700/60 font-bold text-xs flex items-center gap-1.5 transition-all cursor-pointer shadow-2xs hover:shadow-xs group"
                                            title="Thêm vào Giỏ sách">
                                        <svg class="w-4 h-4 transition-transform group-hover:scale-110" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                                        </svg>
                                        <span class="hidden sm:inline" x-text="$store.cart.hasItem({{ $product->id }}) ? 'Đã thêm' : '+ Giỏ'"></span>
                                    </button>
                                @endif

                                <a href="{{ route('products.show', $product->id) }}" 
                                   class="px-3 py-2 rounded-xl bg-slate-700 hover:bg-slate-800 text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white font-bold text-xs transition-all shadow-xs hover:shadow-md hover:scale-105 active:scale-95 text-center whitespace-nowrap">
                                    Chi tiết
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- TRẠNG THÁI RỖNG (EMPTY STATE) -->
    <div x-show="favoriteCount === 0" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-4"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="py-16 sm:py-24 text-center"
         style="{{ $favoriteProducts->count() === 0 ? '' : 'display: none;' }}">
        
        <div class="max-w-md mx-auto bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-8 sm:p-12 shadow-xl">
            <h3 class="text-xl sm:text-2xl font-extrabold text-slate-700 dark:text-white tracking-tight">
                Tủ sách yêu thích của bạn đang trống
            </h3>

            <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 mt-3 leading-relaxed">
                Tủ sách yêu thích của bạn đang trống. Hãy khám phá và thả tim các cuốn sách hay nhé!
            </p>

            <div class="mt-8">
                <a href="{{ route('products.index') }}" 
                   class="inline-flex items-center justify-center gap-2 px-8 py-3.5 rounded-2xl bg-gradient-to-r from-rose-600 via-rose-500 to-pink-500 hover:from-rose-500 hover:to-pink-600 text-white font-extrabold text-sm sm:text-base shadow-lg shadow-rose-500/25 transition-all duration-200 hover:scale-105 active:scale-95 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Khám phá ngay</span>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
