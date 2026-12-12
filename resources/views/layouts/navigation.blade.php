<nav x-data="{ 
        open: false, 
        darkMode: document.documentElement.classList.contains('dark'),
        toggleTheme() {
            window.toggleThemeMode((newDarkState) => {
                this.darkMode = newDarkState;
            });
        },
        handleOpenCart(e) {
            if (window.handleOpenCart) {
                window.handleOpenCart(e);
            } else if (window.setIsCartOpen) {
                window.setIsCartOpen(true);
            }
        }
     }" 
     x-init="window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => { if (!localStorage.getItem('theme')) darkMode = e.matches; })"
     class="bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-b border-slate-200/90 dark:border-slate-800 sticky top-0 z-50 shadow-sm transition-colors duration-200 w-full overflow-x-clip">
    <!-- Primary Navigation Menu -->
    <div class="max-w-[1720px] mx-auto px-4 sm:px-6 lg:px-8 w-full">
        <div class="flex items-center justify-between h-16 w-full" style="display: flex; align-items: center; justify-content: space-between;">
            <!-- 1. Cụm bên trái: Nút Quay lại & Brand Logo -->
            <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
                <!-- Nút Quay lại (Back) sát mép trái ngoài cùng -->
                @php
                    $isHome = request()->routeIs('dashboard') || request()->is('/') || request()->is('dashboard');
                @endphp
                <button type="button" 
                        onclick="handleGlobalBack(event)" 
                        id="global-nav-back-btn"
                        class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl border border-slate-200/90 dark:border-slate-700 {{ $isHome ? 'opacity-65 cursor-default bg-slate-100/70 dark:bg-slate-800/40 text-slate-400 dark:text-slate-500' : 'bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-750 hover:border-slate-400 dark:hover:border-slate-500 shadow-2xs hover:shadow-xs cursor-pointer' }} text-xs font-bold transition-all group shrink-0"
                        title="{{ $isHome ? 'Bạn đang ở trang chủ' : 'Quay lại trang vừa xem trước đó' }}">
                    <svg class="w-4 h-4 {{ $isHome ? 'text-slate-400 dark:text-slate-500' : 'text-slate-500 dark:text-slate-400 group-hover:text-slate-700 dark:group-hover:text-white group-hover:-translate-x-0.5' }} transition-transform shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span class="hidden xs:inline">Quay lại</span>
                </button>

                <div class="h-5 w-px bg-slate-200/80 dark:bg-slate-700/80 hidden sm:block"></div>

                <!-- Brand Logo -->
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group shrink-0 text-slate-700 dark:text-white transition-colors duration-200">
                    <x-library-logo class="h-8 sm:h-9 w-auto text-slate-700 dark:text-white group-hover:scale-105 transition-all duration-200 shrink-0" />
                    <div class="flex flex-col border-l-2 border-slate-300 dark:border-slate-700 pl-2.5 shrink-0">
                        <span class="font-extrabold text-sm sm:text-base tracking-tight text-slate-700 dark:text-white uppercase leading-none">THƯ VIỆN GENZ</span>
                        <span class="text-[9px] sm:text-[10px] font-bold text-slate-500 dark:text-slate-400 tracking-wider uppercase mt-1">THƯ VIỆN TRỰC TUYẾN</span>
                    </div>
                </a>
            </div>

            <!-- 2. Cụm ở giữa: Menu Navigation Items với Sliding Underline Indicator (transition-all duration-300 ease-out) -->
            <div x-data="{
                    indicatorLeft: 0,
                    indicatorWidth: 0,
                    indicatorOpacity: 0,
                    initialized: false,
                    updateIndicator(el) {
                        if (!el) return;
                        const container = this.$refs.navContainer;
                        if (!container) return;
                        const cRect = container.getBoundingClientRect();
                        const rRect = el.getBoundingClientRect();
                        this.indicatorLeft = rRect.left - cRect.left;
                        this.indicatorWidth = rRect.width;
                        this.indicatorOpacity = 1;
                    },
                    resetToActive() {
                        const container = this.$refs.navContainer;
                        if (!container) return;
                        const activeEl = container.querySelector('[data-nav-active=\'true\']');
                        if (activeEl) {
                            this.updateIndicator(activeEl);
                        } else {
                            this.indicatorOpacity = 0;
                        }
                    }
                 }"
                 x-init="$nextTick(() => { resetToActive(); setTimeout(() => { initialized = true; }, 50); }); window.addEventListener('resize', () => resetToActive()); window.addEventListener('load', () => resetToActive());"
                 @mouseleave="resetToActive()"
                 x-ref="navContainer"
                 class="relative hidden lg:flex items-center h-full flex-row flex-nowrap whitespace-nowrap gap-1.5 xl:gap-2.5 shrink-0">

                <!-- Đường gạch chân Active / Hover trượt mượt mà (Sliding Navigation Indicator) -->
                <span class="absolute bottom-0 h-[2.5px] bg-slate-700 dark:bg-white rounded-full pointer-events-none z-20 shadow-xs"
                      :class="initialized ? 'transition-all duration-300 ease-out' : 'transition-opacity duration-150'"
                      :style="`left: ${indicatorLeft}px; width: ${indicatorWidth}px; opacity: ${indicatorOpacity};`"
                      style="opacity: 0;">
                </span>

                <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    <span>Trang chủ</span>
                </x-nav-link>

                <x-nav-link :href="route('products.index')" :active="request()->routeIs('products.*') && !request()->has('category')" class="inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('products.*') && !request()->has('category') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                    <span>Sách</span>
                </x-nav-link>

                {{-- Mục Trợ lý AI (Chatbot tư vấn & gợi ý sách) --}}
                <x-nav-link :href="route('chatbot')" :active="request()->routeIs('chatbot')" class="inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('chatbot') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                    </svg>
                    <span>Trợ lý AI</span>
                </x-nav-link>

                <!-- Mục Danh mục (Dropdown menu hover & click) cho khách vãng lai và mọi người dùng -->
                <div class="relative" 
                     x-data="{ open: false }" 
                     @mouseenter="open = true; if (typeof updateIndicator === 'function') updateIndicator($refs.categoryBtn)" 
                     @mouseleave="open = false">
                    <button type="button" 
                            x-ref="categoryBtn"
                            @click="open = !open" 
                            @mouseenter="if (typeof updateIndicator === 'function') updateIndicator($el)"
                            @focus="if (typeof updateIndicator === 'function') updateIndicator($el)"
                            data-nav-active="{{ (request()->has('category') || request()->routeIs('categories.*')) ? 'true' : 'false' }}"
                            class="nav-item-link inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 px-2 py-1 text-xs xl:text-sm leading-5 focus:outline-none transition-colors duration-200 cursor-pointer {{ (request()->has('category') || request()->routeIs('categories.*')) ? 'font-bold text-slate-700 dark:text-white' : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-100' }}"
                            :class="{ 'text-slate-700 dark:text-white font-bold': open }">
                        <svg class="w-4 h-4 shrink-0 {{ (request()->has('category') || request()->routeIs('categories.*')) ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" :class="{ 'text-slate-700 dark:text-white': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                        <span>Danh mục</span>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-slate-400" :class="{ 'rotate-180 text-slate-700 dark:text-white': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Menu Dropdown dạng danh sách -->
                    <div x-show="open" 
                         x-transition:enter="transition ease-out duration-250 transform" 
                         x-transition:enter-start="opacity-0 -translate-y-2.5" 
                         x-transition:enter-end="opacity-100 translate-y-0" 
                         x-transition:leave="transition ease-in duration-200 transform" 
                         x-transition:leave-start="opacity-100 translate-y-0" 
                         x-transition:leave-end="opacity-0 -translate-y-2.5" 
                         class="absolute left-0 mt-1.5 w-64 rounded-2xl bg-white dark:bg-slate-900 shadow-2xl border border-slate-200/90 dark:border-slate-800 py-2 z-50 overflow-hidden" 
                         style="display: none;" 
                         @click.outside="open = false">
                        
                        @php
                            $navCats = $globalCategories ?? $navbarCategories ?? collect();
                        @endphp
                        <div class="px-4 py-2 border-b border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/50 flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Thể loại sách</span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 border border-slate-200/80 dark:border-slate-700">
                                {{ $navCats->count() }} danh mục
                            </span>
                        </div>

                        @if (auth()->check() && auth()->user()->role === 'admin')
                        <div class="p-1 border-b border-slate-100 dark:border-slate-800 bg-amber-50/40 dark:bg-amber-950/20">
                            <a href="{{ route('categories.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold text-amber-700 dark:text-amber-300 hover:bg-amber-100/60 dark:hover:bg-amber-900/40 transition">
                                <span class="flex items-center gap-2">
                                    <svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>Quản lý danh mục (Admin)</span>
                                </span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-200/70 dark:bg-amber-800 text-amber-800 dark:text-amber-200">CRUD</span>
                            </a>
                        </div>
                        @endif

                        <div class="max-h-72 overflow-y-auto py-1 space-y-0.5">
                            @forelse ($navCats as $category)
                                <a href="{{ route('products.index', ['category' => $category->slug]) }}" 
                                   class="flex items-center justify-between px-4 py-2 text-xs sm:text-sm font-medium transition-colors group {{ request('category') === $category->slug ? 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-white font-bold' : 'text-slate-700 dark:text-slate-300 hover:bg-slate-100/80 dark:hover:bg-slate-800/80 hover:text-slate-700 dark:hover:text-white' }}">
                                    <div class="flex items-center gap-2.5 truncate">
                                        <span class="w-1.5 h-1.5 rounded-full {{ request('category') === $category->slug ? 'bg-slate-900 dark:bg-white' : 'bg-slate-300 dark:bg-slate-600 group-hover:bg-slate-900 dark:group-hover:bg-white' }} transition-colors shrink-0"></span>
                                        <span class="truncate">{{ $category->name }}</span>
                                    </div>
                                    @if ($category->products_count !== null && $category->products_count > 0)
                                        <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 group-hover:bg-slate-200 dark:group-hover:bg-slate-700 group-hover:text-slate-700 dark:group-hover:text-white shrink-0">
                                            {{ $category->products_count }}
                                        </span>
                                    @endif
                                </a>
                            @empty
                                <div class="px-4 py-3 text-xs text-slate-400 dark:text-slate-500 text-center">
                                    Chưa có danh mục nào
                                </div>
                            @endforelse
                        </div>

                        <div class="border-t border-slate-100 dark:border-slate-800 pt-1 mt-1 px-1">
                            <a href="{{ route('products.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold text-slate-700 dark:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                <span class="flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                                    <span>Xem toàn bộ kho sách</span>
                                </span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Mục Lịch sử thuê - mượn sách (Chỉ hiển thị cho thành viên đã đăng nhập và không phải admin) --}}
                @if (auth()->check() && auth()->user()->role !== 'admin')
                <x-nav-link :href="route('rentals.index')" :active="request()->routeIs('rentals.*')" class="inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('rentals.*') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Lịch sử thuê - mượn</span>
                </x-nav-link>
                @endif

                {{-- Khám phá Dropdown (Giới thiệu & Hỏi đáp) cho khách vãng lai --}}
                @guest
                <div class="relative" 
                     x-data="{ open: false }" 
                     @mouseenter="open = true; if (typeof updateIndicator === 'function') updateIndicator($refs.exploreBtn)" 
                     @mouseleave="open = false">
                    <button type="button" 
                            x-ref="exploreBtn"
                            @click="open = !open" 
                            @mouseenter="if (typeof updateIndicator === 'function') updateIndicator($el)"
                            @focus="if (typeof updateIndicator === 'function') updateIndicator($el)"
                            data-nav-active="{{ (request()->routeIs('about') || request()->routeIs('faqs')) ? 'true' : 'false' }}"
                            class="nav-item-link inline-flex items-center gap-1.5 whitespace-nowrap shrink-0 px-2 py-1 text-xs xl:text-sm leading-5 focus:outline-none transition-colors duration-200 cursor-pointer {{ (request()->routeIs('about') || request()->routeIs('faqs')) ? 'font-bold text-slate-700 dark:text-white' : 'font-medium text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-100' }}"
                            :class="{ 'text-slate-700 dark:text-white font-bold': open }">
                        <svg class="w-4 h-4 shrink-0 {{ (request()->routeIs('about') || request()->routeIs('faqs')) ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Khám phá</span>
                        <svg class="w-3.5 h-3.5 transition-transform duration-200 shrink-0 text-slate-400" :class="{ 'rotate-180 text-slate-700 dark:text-white': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="open" 
                         x-transition:enter="transition ease-out duration-200 transform" 
                         x-transition:enter-start="opacity-0 -translate-y-2" 
                         x-transition:enter-end="opacity-100 translate-y-0" 
                         x-transition:leave="transition ease-in duration-150 transform" 
                         x-transition:leave-start="opacity-100 translate-y-0" 
                         x-transition:leave-end="opacity-0 -translate-y-2" 
                         class="absolute left-0 mt-1.5 w-52 rounded-2xl bg-white dark:bg-slate-900 shadow-xl border border-slate-200/90 dark:border-slate-800 py-1.5 z-50 overflow-hidden" 
                         style="display: none;" 
                         @click.outside="open = false">
                        <a href="{{ route('about') }}" class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-white transition">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Giới thiệu thư viện</span>
                        </a>
                        <a href="{{ route('faqs') }}" class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-white transition">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>Hỏi đáp (FAQs)</span>
                        </a>
                    </div>
                </div>
                @endguest

                @if (auth()->check() && auth()->user()->role === 'admin')
                <x-nav-link :href="route('borrow-requests.index')" :active="request()->routeIs('borrow-requests.*')" class="inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('borrow-requests.*') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    <span>Yêu cầu mượn</span>
                </x-nav-link>

                <x-nav-link :href="route('rentals.index')" :active="request()->routeIs('rentals.*')" class="inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('rentals.*') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>Đơn thuê sách</span>
                </x-nav-link>

                <x-nav-link :href="route('borrowings.index')" :active="request()->routeIs('borrowings.*')" class="inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('borrowings.*') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                    </svg>
                    <span>Mượn - trả</span>
                </x-nav-link>

                <x-nav-link :href="route('readers.index')" :active="request()->routeIs('readers.*')" class="inline-flex items-center gap-1.5 whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('readers.*') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    <span>Độc giả</span>
                </x-nav-link>
                @endif
            </div>

            <!-- 3. Cụm bên phải: Nút chuyển Theme, Giỏ sách, Chuông thông báo & Nút User Profile trong luồng Flexbox chung -->
            <div class="hidden sm:flex items-center gap-1.5 xl:gap-2.5 shrink-0">
                <!-- Nút Giỏ sách (Library Bag / Cart Icon) -->
                @if (!auth()->check() || auth()->user()->role !== 'admin')
                <button type="button" 
                        data-cart-button="desktop"
                        @click="handleOpenCart($event)" 
                        onclick="handleOpenCart(event);" 
                        class="cursor-pointer relative z-50 p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700/80 transition shadow-2xs shrink-0 group active:scale-95" 
                        title="Mở Giỏ sách (Thuê & Mượn)">
                    <span class="cart-ripple-container absolute inset-0 overflow-hidden rounded-xl pointer-events-none -z-0"></span>
                    <svg class="w-5 h-5 transition-transform group-hover:scale-110 pointer-events-none relative z-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                    <span x-show="$store.cart.count > 0" 
                          x-text="$store.cart.count" 
                          style="position: absolute; top: -5px; right: -5px; z-index: 10; display: none;" 
                          class="cart-count-badge min-w-[20px] h-[20px] px-1 rounded-full bg-amber-500 text-white text-[10px] font-black flex items-center justify-center shadow-md ring-2 ring-white dark:ring-slate-900 animate-pulse pointer-events-none">
                    </span>
                </button>
                @endif

                <!-- Chuông Thông báo Real-time (Notification Bell with Dropdown Popover) -->
                <div class="relative shrink-0" 
                     x-data="{
                        open: false,
                        unreadCount: {{ auth()->check() ? auth()->user()->notifications()->unread()->count() : 1 }},
                        notifications: [],
                        loading: false,
                        async loadNotifications() {
                            @auth
                            try {
                                this.loading = true;
                                const res = await fetch('{{ route('notifications.index') }}', {
                                    headers: { 'Accept': 'application/json' }
                                });
                                if (res.ok) {
                                    const data = await res.json();
                                    this.notifications = data.notifications || [];
                                    this.unreadCount = data.unread_count ?? 0;
                                }
                            } catch (e) {
                                console.error(e);
                            } finally {
                                this.loading = false;
                            }
                            @else
                            this.notifications = [
                                {
                                    id: 0,
                                    title: 'Chào mừng bạn đến với Thư viện GenZ!',
                                    message: 'Đăng nhập ngay để khám phá kho sách đa dạng và nhận ưu đãi mượn sách miễn phí!',
                                    type: 'system',
                                    is_read: false,
                                    link: '{{ route('login') }}',
                                    time_ago: 'Vừa xong'
                                }
                            ];
                            @endauth
                        },
                        async markAllRead() {
                            @auth
                            try {
                                const res = await fetch('{{ route('notifications.read-all') }}', {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                        'Accept': 'application/json'
                                    }
                                });
                                if (res.ok) {
                                    this.unreadCount = 0;
                                    this.notifications.forEach(n => n.is_read = true);
                                }
                            } catch (e) {
                                console.error(e);
                            }
                            @else
                            this.unreadCount = 0;
                            this.notifications.forEach(n => n.is_read = true);
                            @endauth
                        },
                        async markRead(id, link) {
                            @auth
                            try {
                                if (id) {
                                    await fetch('/notifications/' + id + '/read', {
                                        method: 'PATCH',
                                        headers: {
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                            'Accept': 'application/json'
                                        }
                                    });
                                }
                            } catch (e) {}
                            @endauth
                            if (link) window.location.href = link;
                        }
                     }"
                     x-init="loadNotifications()"
                     @click.outside="open = false" 
                     @keydown.escape.window="open = false">

                    <button type="button" 
                            @click="open = !open; if(open && notifications.length === 0) loadNotifications();"
                            class="relative p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700/80 transition-colors shadow-2xs cursor-pointer shrink-0" 
                            :class="{ 'bg-slate-100 dark:bg-slate-800 text-indigo-600 dark:text-indigo-400': open }"
                            title="Thông báo hệ thống">
                        <svg class="w-5 h-5 transition-transform group-hover:rotate-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>

                        <!-- Huy hiệu thông báo chưa đọc -->
                        <span x-show="unreadCount > 0" 
                              x-text="unreadCount > 99 ? '99+' : unreadCount" 
                              style="position: absolute; top: -4px; right: -4px; display: none;" 
                              class="min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-black flex items-center justify-center shadow-md ring-2 ring-white dark:ring-slate-900 animate-pulse pointer-events-none">
                        </span>
                    </button>

                    <!-- Popover Dropdown -->
                    <div x-show="open" 
                         x-cloak 
                         x-transition:enter="transition ease-out duration-200" 
                         x-transition:enter-start="opacity-0 -translate-y-2 scale-95" 
                         x-transition:enter-end="opacity-100 translate-y-0 scale-100" 
                         x-transition:leave="transition ease-in duration-150" 
                         x-transition:leave-start="opacity-100 translate-y-0 scale-100" 
                         x-transition:leave-end="opacity-0 -translate-y-2 scale-95" 
                         class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border border-slate-200/90 dark:border-slate-800 shadow-2xl p-0 z-50 overflow-hidden" 
                         style="display: none;">
                         
                         <div class="px-4 py-3 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-slate-50/70 dark:bg-slate-800/40">
                             <div class="flex items-center gap-2">
                                 <span class="font-bold text-sm text-slate-700 dark:text-white">Thông báo</span>
                                 <span x-show="unreadCount > 0" x-text="unreadCount + ' mới'" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-100 dark:bg-rose-950/70 text-rose-600 dark:text-rose-400"></span>
                             </div>
                             <button type="button" 
                                     @click="markAllRead()" 
                                     class="text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-semibold cursor-pointer">
                                 Đánh dấu đã đọc
                             </button>
                         </div>

                         <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 dark:divide-slate-800/60">
                             <template x-for="item in notifications" :key="item.id">
                                 <div @click="markRead(item.id, item.link)" 
                                      class="p-3.5 hover:bg-slate-50 dark:hover:bg-slate-800/60 transition-colors cursor-pointer flex items-start gap-3 relative"
                                      :class="{ 'bg-indigo-50/30 dark:bg-indigo-950/20': !item.is_read }">
                                     <div class="w-8 h-8 rounded-xl shrink-0 flex items-center justify-center text-sm shadow-xs"
                                          :class="{
                                             'bg-amber-100 text-amber-700 dark:bg-amber-950 dark:text-amber-300': item.type === 'rental' || item.type === 'vip',
                                             'bg-emerald-100 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300': item.type === 'borrow' || item.type === 'return',
                                             'bg-rose-100 text-rose-700 dark:bg-rose-950 dark:text-rose-300': item.type === 'overdue',
                                             'bg-indigo-100 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300': item.type === 'system'
                                          }">
                                         <template x-if="item.type === 'rental'"><span>📖</span></template>
                                         <template x-if="item.type === 'borrow'"><span>✅</span></template>
                                         <template x-if="item.type === 'vip'"><span>👑</span></template>
                                         <template x-if="item.type === 'overdue'"><span>⏰</span></template>
                                         <template x-if="item.type === 'system'"><span>🔔</span></template>
                                     </div>

                                     <div class="flex-1 min-w-0">
                                         <div class="flex items-center justify-between gap-1 mb-0.5">
                                             <p class="text-xs font-bold text-slate-700 dark:text-white truncate" x-text="item.title"></p>
                                             <span class="text-[10px] text-slate-400 shrink-0" x-text="item.time_ago || ''"></span>
                                         </div>
                                         <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed" x-text="item.message"></p>
                                     </div>

                                     <span x-show="!item.is_read" class="w-2 h-2 rounded-full bg-indigo-600 shrink-0 mt-1.5 self-start"></span>
                                 </div>
                             </template>

                             <div x-show="notifications.length === 0" class="py-8 text-center text-slate-400 text-xs">
                                 <p>Bạn không có thông báo nào mới</p>
                             </div>
                         </div>

                         <div class="p-2 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/30 text-center">
                             @auth
                             <a href="{{ route('notifications.index') }}" class="block py-1 text-xs font-bold text-slate-700 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                 Xem tất cả thông báo →
                             </a>
                             @else
                             <a href="{{ route('login') }}" class="block py-1 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                 Đăng nhập để xem lịch sử thông báo →
                             </a>
                             @endauth
                         </div>
                    </div>
                </div>

                <!-- Nút chuyển đổi Dark Mode (nằm bên trái User Profile) -->
                <button type="button" 
                        @click="toggleTheme()" 
                        class="p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-700/80 transition-colors shadow-2xs cursor-pointer shrink-0" 
                        title="Chuyển chế độ Sáng / Tối (Hỗ trợ tự động theo hệ thống)">
                    <!-- Icon Mặt trời (hiển thị khi đang Dark Mode) -->
                    <svg x-show="darkMode" class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <!-- Icon Mặt trăng (hiển thị khi đang Light Mode) -->
                    <svg x-show="!darkMode" class="w-5 h-5 text-slate-600 dark:text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                </button>

                @auth
                @if (Auth::user()->role !== 'admin')
                @php
                    $navUser = Auth::user();
                    $isNavYearly = $navUser->hasActiveYearlySubscription();
                    $isNavMonthly = $navUser->hasActiveMonthlySubscription();
                    $isNavSixMonths = $navUser->hasActiveSixMonthsSubscription();
                @endphp
                <!-- Nút Quick-Access trên Thanh Header/Navigation: Mua gói VIP / Nâng cấp VIP / Bạn đã là VIP -->
                <div class="relative inline-flex items-center shrink-0">
                    <span class="vip-glow-aura" aria-hidden="true"></span>
                    <button type="button" 
                            @click="$dispatch('open-vip-modal')" 
                            onclick="window.dispatchEvent(new CustomEvent('open-vip-modal'))"
                            class="vip-glow-btn group relative inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-slate-950 font-black text-xs shadow-md shadow-orange-500/30 hover:scale-105 active:scale-95 transition-all cursor-pointer border border-amber-300/90 shrink-0 overflow-hidden"
                            title="{{ $isNavYearly ? 'Bạn đã là thành viên VIP' : ($isNavMonthly || $isNavSixMonths ? 'Nâng cấp Gói VIP' : 'Đăng ký hoặc Nâng cấp Gói Đọc Sách VIP') }}">
                        <!-- Nền dải màu cam chuyển động -->
                        <span class="vip-orange-track absolute inset-0 pointer-events-none" aria-hidden="true"></span>

                        <!-- Dải ánh sáng cam lướt qua lướt lại -->
                        <span class="vip-light-beam pointer-events-none" aria-hidden="true"></span>

                        <!-- Text nổi bật -->
                        <span class="relative z-10 font-black tracking-tight drop-shadow-xs">
                            @if ($isNavYearly)
                                Bạn đã là VIP
                            @elseif ($isNavMonthly || $isNavSixMonths)
                                Nâng cấp VIP
                            @else
                                Mua gói VIP
                            @endif
                        </span>
                    </button>
                </div>
                @endif

                <!-- Nút User Profile Dropdown (Alpine.js & Tailwind CSS) -->
                <div class="relative" 
                     x-data="{ userMenuOpen: false }" 
                     @click.outside="userMenuOpen = false" 
                     @keydown.escape.window="userMenuOpen = false">
                    <!-- Trigger Button -->
                    <button type="button" 
                            @click="userMenuOpen = !userMenuOpen" 
                            :aria-expanded="userMenuOpen.toString()"
                            aria-haspopup="true"
                            class="inline-flex items-center gap-1.5 xl:gap-2 px-2.5 xl:px-3 py-1.5 border border-slate-200/80 dark:border-slate-700 rounded-full text-sm font-medium text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 dark:hover:border-slate-600 focus:outline-none focus:ring-0 focus:ring-offset-0 transition ease-in-out duration-150 shadow-xs cursor-pointer shrink-0">
                        <!-- Avatar circle with user initial -->
                        <div class="w-7 h-7 rounded-full bg-slate-800 dark:bg-slate-700 text-white font-bold flex items-center justify-center text-xs shadow-xs shrink-0 border border-slate-700 dark:border-slate-600">
                            {{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                        </div>

                        <span class="font-semibold text-slate-800 dark:text-slate-200 max-w-[115px] lg:max-w-[130px] xl:max-w-[150px] truncate">{{ Auth::user()->name }}</span>

                        <!-- Role badge -->
                        <span class="hidden 2xl:inline-block text-[11px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wide shrink-0
                            {{ Auth::user()->role === 'admin' ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 ring-1 ring-rose-500/20' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 ring-1 ring-slate-400/20' }}">
                            {{ Auth::user()->role === 'admin' ? 'Quản trị viên' : 'Thành viên' }}
                        </span>

                        <!-- Mũi tên Xoay 180 độ (Arrow Transition) -->
                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0 transition-transform duration-200 ease-in-out" 
                             :class="{ 'rotate-180': userMenuOpen }"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <!-- Menu Dropdown Content (Slide Down / Up & Fade Animation) -->
                    <div x-show="userMenuOpen"
                         x-cloak
                         style="display: none;"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 -translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-2"
                         @click="userMenuOpen = false"
                         class="absolute right-0 z-50 mt-2 w-60 sm:w-64 rounded-2xl shadow-xl bg-white dark:bg-slate-800 border border-slate-100 dark:border-slate-700/80 overflow-hidden divide-y divide-slate-100 dark:divide-slate-700/70">
                        
                        <!-- Header thông tin tài khoản -->
                        <div class="px-4 py-2.5 bg-slate-50/70 dark:bg-slate-800/90">
                            <p class="text-[11px] font-bold text-slate-400 dark:text-slate-400 uppercase tracking-wider">Đang đăng nhập bằng</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200 truncate mt-0.5">{{ Auth::user()->email }}</p>
                        </div>

                        <!-- Danh sách tùy chọn điều hướng -->
                        <div class="py-1">
                            <a href="{{ route('profile.edit') }}" 
                                class="flex items-center gap-2.5 px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 hover:text-slate-700 dark:hover:text-white transition duration-150 group">
                                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span>Hồ sơ cá nhân</span>
                            </a>

                            @if (Auth::user()->role !== 'admin')
                            <a href="{{ route('rentals.index') }}" 
                                class="flex items-center justify-between px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:text-amber-600 dark:hover:text-amber-400 transition duration-150 group">
                                <div class="flex items-center gap-2.5">
                                    <svg class="w-4 h-4 text-slate-400 group-hover:text-amber-500 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                    </svg>
                                    <div class="flex flex-col text-left">
                                        <span class="font-bold text-slate-800 dark:text-slate-100 group-hover:text-amber-600 dark:group-hover:text-amber-400">Phiếu mượn</span>
                                        <span class="text-[10px] text-slate-400 dark:text-slate-500 font-normal">Lịch sử thuê - mượn sách</span>
                                    </div>
                                </div>
                                <span class="text-xs text-slate-400 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                            </a>

                            <a href="{{ route('favorites.index') }}" 
                                class="flex items-center justify-between px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 hover:text-rose-600 dark:hover:text-rose-400 transition duration-150 group">
                                <div class="flex items-center gap-2.5">
                                    <svg class="w-4 h-4 text-rose-500 fill-rose-500 group-hover:scale-110 transition-transform shrink-0" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg>
                                    <div class="flex flex-col text-left">
                                        <span class="font-bold text-slate-800 dark:text-slate-100 group-hover:text-rose-600 dark:group-hover:text-rose-400">Sách đã lưu</span>
                                        <span class="text-[10px] text-slate-400 dark:text-slate-500 font-normal">Tủ sách yêu thích</span>
                                    </div>
                                </div>
                                <span class="text-xs text-slate-400 group-hover:translate-x-0.5 transition-transform">&rarr;</span>
                            </a>
                            @endif

                            <a href="{{ route('about') }}" 
                                class="flex items-center gap-2.5 px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 hover:text-slate-700 dark:hover:text-white transition duration-150 group">
                                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Giới thiệu thư viện</span>
                            </a>

                            <a href="{{ route('faqs') }}" 
                                class="flex items-center gap-2.5 px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 hover:text-slate-700 dark:hover:text-white transition duration-150 group">
                                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>Câu hỏi thường gặp (FAQs)</span>
                            </a>

                            @if (Auth::user()->role === 'admin')
                            <a href="{{ route('categories.index') }}" 
                                class="flex items-center gap-2.5 px-4 py-2.5 text-xs sm:text-sm font-semibold text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition duration-150 group">
                                <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                </svg>
                                <span>Quản lý danh mục</span>
                            </a>

                            <a href="{{ route('settings.footer.edit') }}" 
                                class="flex items-center gap-2.5 px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700/60 hover:text-slate-700 dark:hover:text-white transition duration-150 group">
                                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 dark:group-hover:text-slate-200 transition-colors shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <span>Cài đặt Footer</span>
                            </a>
                            @endif
                        </div>

                        <!-- Đăng xuất -->
                        <div class="py-1">
                            <form method="POST" action="{{ route('logout') }}" @submit.prevent="window.handleLogoutTransition ? window.handleLogoutTransition($event.target) : $event.target.submit()">
                                @csrf
                                <button type="submit" 
                                        class="w-full flex items-center gap-2.5 px-4 py-2.5 text-start text-xs sm:text-sm font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition duration-150 cursor-pointer">
                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                    </svg>
                                    <span>Đăng xuất</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                @else
                <div class="flex items-center gap-3">
                    <a href="{{ route('login') }}" class="px-4 py-2 text-sm font-semibold text-slate-700 dark:text-slate-300 hover:text-slate-700 dark:hover:text-white transition">
                        Đăng nhập
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="px-4 py-2 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white text-sm font-bold rounded-xl shadow-sm transition">
                            Đăng ký
                        </a>
                    @endif
                </div>
                @endauth
            </div>

            <!-- 4. Mobile Cart Button, Theme toggle & Hamburger Button -->
            <div class="-me-2 flex items-center gap-1 lg:hidden">
                <!-- Mobile Cart Button với Ripple & State isCartOpen (Chỉ hiển thị cho người dùng và khách) -->
                @if (!auth()->check() || auth()->user()->role !== 'admin')
                <button type="button" 
                        data-cart-button="mobile"
                        @click="handleOpenCart($event)" 
                        onclick="handleOpenCart(event);" 
                        class="cursor-pointer relative z-50 p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:text-slate-700 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition shrink-0 active:scale-95" 
                        title="Mở Giỏ sách">
                    <!-- Vùng chứa Ripple giới hạn trong khung nút bo tròn -->
                    <span class="cart-ripple-container absolute inset-0 overflow-hidden rounded-xl pointer-events-none -z-0"></span>

                    <!-- Icon Giỏ sách -->
                    <svg class="w-5 h-5 pointer-events-none relative z-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>

                    <!-- Badge số lượng sách trong giỏ: nổi bật ở góc trên bên phải, không bị nuốt hay cắt xén -->
                    <span x-show="$store.cart.count > 0" 
                          x-text="$store.cart.count" 
                          style="position: absolute; top: -5px; right: -5px; z-index: 10; display: none;" 
                          class="cart-count-badge min-w-[20px] h-[20px] px-1 rounded-full bg-amber-500 text-white text-[10px] font-black flex items-center justify-center shadow-md ring-2 ring-white dark:ring-slate-900 animate-pulse pointer-events-none">
                    </span>
                </button>
                @endif

                <button type="button" @click="toggleTheme()" class="p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer" title="Đổi chế độ Sáng / Tối">
                    <svg x-show="darkMode" class="w-5 h-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <svg x-show="!darkMode" class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                </button>

                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 focus:outline-none transition duration-150 ease-in-out cursor-pointer">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden lg:hidden border-t border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 transition-colors">
        <div class="pt-2 pb-3 space-y-1 px-3">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" class="rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                <span>Trang chủ</span>
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('products.index')" :active="request()->routeIs('products.*')" class="rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
                <span>Sách</span>
            </x-responsive-nav-link>

            {{-- Mục Trợ lý AI trên Mobile Menu --}}
            <x-responsive-nav-link :href="route('chatbot')" :active="request()->routeIs('chatbot')" class="rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                </svg>
                <span>Trợ lý AI</span>
            </x-responsive-nav-link>

            <!-- Mục Giỏ sách trên Mobile Menu (Chỉ hiển thị cho người dùng và khách) -->
            @if (!auth()->check() || auth()->user()->role !== 'admin')
            <button type="button" 
                    @click="handleOpenCart($event); open = false" 
                    onclick="handleOpenCart(event);" 
                    class="cursor-pointer w-full rounded-xl flex items-center justify-between px-3 py-2 text-base font-medium text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800 transition text-left">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                    <span>Giỏ sách của bạn</span>
                </div>
                <span x-show="$store.cart.count > 0" 
                      x-text="$store.cart.count + ' cuốn'" 
                      class="text-xs font-bold px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300">
                </span>
            </button>
            @endif

            <!-- Mục Danh mục dạng Accordion cho Mobile -->
            <div x-data="{ expanded: {{ (request()->has('category') || request()->routeIs('categories.*')) ? 'true' : 'false' }} }">
                <button type="button" 
                        @click="expanded = !expanded" 
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-base font-medium transition-colors cursor-pointer {{ (request()->has('category') || request()->routeIs('categories.*')) ? 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-white font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 {{ (request()->has('category') || request()->routeIs('categories.*')) ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                        <span>Danh mục</span>
                    </div>
                    <svg class="w-4 h-4 transition-transform duration-200" :class="{ 'rotate-180 text-slate-700 dark:text-white': expanded }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="expanded" style="display: none;" class="pl-4 pr-1 py-1 space-y-1">
                    @if (auth()->check() && auth()->user()->role === 'admin')
                    <a href="{{ route('categories.index') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-xs font-bold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 border border-amber-200/80 dark:border-amber-800/60 mb-1.5">
                        <span class="flex items-center gap-2">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>Quản lý danh mục (Admin)</span>
                        </span>
                        <span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-200/70 dark:bg-amber-800 text-amber-800 dark:text-amber-200">CRUD</span>
                    </a>
                    @endif

                    @php
                        $mobileNavCats = $globalCategories ?? $navbarCategories ?? collect();
                    @endphp
                    @forelse ($mobileNavCats as $category)
                        <a href="{{ route('products.index', ['category' => $category->slug]) }}" 
                           class="flex items-center justify-between px-3 py-1.5 rounded-xl text-xs sm:text-sm font-medium transition-colors {{ request('category') === $category->slug ? 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-white font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white hover:bg-slate-50 dark:hover:bg-slate-800' }}">
                            <div class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full {{ request('category') === $category->slug ? 'bg-slate-900 dark:bg-white' : 'bg-slate-400 dark:bg-slate-600' }}"></span>
                                <span>{{ $category->name }}</span>
                            </div>
                            @if ($category->products_count !== null && $category->products_count > 0)
                                <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">
                                    {{ $category->products_count }}
                                </span>
                            @endif
                        </a>
                    @empty
                        <div class="px-3 py-1.5 text-xs text-slate-400">Chưa có danh mục nào</div>
                    @endforelse

                    <a href="{{ route('products.index') }}" class="block px-3 py-1.5 text-xs font-bold text-slate-700 dark:text-white hover:underline">
                        → Xem toàn bộ kho sách
                    </a>
                </div>
            </div>

            {{-- Mục Lịch sử thuê - mượn sách (Chỉ hiển thị cho thành viên đã đăng nhập và không phải admin) --}}
            @if (auth()->check() && auth()->user()->role !== 'admin')
            <x-responsive-nav-link :href="route('rentals.index')" :active="request()->routeIs('rentals.*')" class="rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4 {{ request()->routeIs('rentals.*') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Lịch sử thuê - mượn sách</span>
            </x-responsive-nav-link>
            @endif

            @if (auth()->check() && auth()->user()->role === 'admin')
            <x-responsive-nav-link :href="route('borrow-requests.index')" :active="request()->routeIs('borrow-requests.*')" class="rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                <span>Yêu cầu mượn</span>
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('rentals.index')" :active="request()->routeIs('rentals.*')" class="rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Đơn thuê sách</span>
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('borrowings.index')" :active="request()->routeIs('borrowings.*')" class="rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                </svg>
                <span>Mượn - trả</span>
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('readers.index')" :active="request()->routeIs('readers.*')" class="rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
                <span>Độc giả</span>
            </x-responsive-nav-link>
            @endif

            <x-responsive-nav-link :href="route('about')" :active="request()->routeIs('about')" class="rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4 {{ request()->routeIs('about') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Giới thiệu</span>
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('faqs')" :active="request()->routeIs('faqs')" class="rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4 {{ request()->routeIs('faqs') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>Hỏi đáp (FAQs)</span>
            </x-responsive-nav-link>

            @auth
            <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')" class="rounded-xl flex items-center gap-2">
                <svg class="w-4 h-4 {{ request()->routeIs('notifications.*') ? 'text-slate-700 dark:text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                <span>Thông báo</span>
            </x-responsive-nav-link>
            @endauth
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-3 border-t border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-850">
            @auth
            <div class="px-4 flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-slate-800 dark:bg-slate-700 text-white font-bold flex items-center justify-center text-sm shadow-xs border border-slate-700">
                    {{ strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
                </div>
                <div>
                    <div class="font-bold text-sm text-slate-800 dark:text-slate-200 flex items-center gap-2">
                        <span>{{ Auth::user()->name }}</span>
                        <span class="text-[10px] px-2 py-0.5 rounded-full font-bold uppercase
                            {{ Auth::user()->role === 'admin' ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 ring-1 ring-rose-500/20' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 ring-1 ring-slate-400/20' }}">
                            {{ Auth::user()->role === 'admin' ? 'Quản trị viên' : 'Thành viên' }}
                        </span>
                    </div>
                    <div class="font-medium text-xs text-slate-500 dark:text-slate-400">{{ Auth::user()->email }}</div>
                </div>
            </div>

            <div class="mt-3 space-y-1 px-3">
                @if (Auth::user()->role !== 'admin')
                @php
                    $mobileNavUser = Auth::user();
                    $isMobileYearly = $mobileNavUser->hasActiveYearlySubscription();
                    $isMobileMonthly = $mobileNavUser->hasActiveMonthlySubscription();
                    $isMobileSixMonths = $mobileNavUser->hasActiveSixMonthsSubscription();
                @endphp
                <div class="relative w-full mb-2">
                    <span class="vip-glow-aura rounded-xl" aria-hidden="true"></span>
                    <button type="button" 
                            @click="$dispatch('open-vip-modal')" 
                            onclick="window.dispatchEvent(new CustomEvent('open-vip-modal'))"
                            class="vip-glow-btn group relative w-full py-2.5 px-4 rounded-xl text-slate-950 font-black text-xs flex items-center justify-center gap-2 shadow-sm transition active:scale-95 cursor-pointer border border-amber-300/80 overflow-hidden">
                        <!-- Nền dải màu cam chuyển động -->
                        <span class="vip-orange-track absolute inset-0 pointer-events-none" aria-hidden="true"></span>

                        <!-- Dải ánh sáng cam lướt qua lướt lại -->
                        <span class="vip-light-beam pointer-events-none" aria-hidden="true"></span>

                        <span class="relative z-10 font-black tracking-tight drop-shadow-xs">
                            @if ($isMobileYearly)
                                Bạn đã là thành viên VIP
                            @elseif ($isMobileMonthly)
                                Nâng cấp lên gói 6 tháng hoặc 1 năm
                            @elseif ($isMobileSixMonths)
                                Nâng cấp lên gói 1 năm
                            @else
                                Mua gói VIP (Nhận ngay EXP)
                            @endif
                        </span>
                    </button>
                </div>
                @endif

                <x-responsive-nav-link :href="route('profile.edit')" class="rounded-xl flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <span>Hồ sơ cá nhân</span>
                </x-responsive-nav-link>

                @if (Auth::user()->role !== 'admin')
                <x-responsive-nav-link :href="route('rentals.index')" class="rounded-xl flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        <span>Phiếu mượn <span class="text-xs text-slate-400 font-normal">(Lịch sử thuê - mượn sách)</span></span>
                    </div>
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('favorites.index')" class="rounded-xl flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-rose-500 fill-rose-500" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                        <span>Sách đã lưu <span class="text-xs text-slate-400 font-normal">(Tủ sách yêu thích)</span></span>
                    </div>
                </x-responsive-nav-link>
                @endif

                @if (Auth::user()->role === 'admin')
                <x-responsive-nav-link :href="route('settings.footer.edit')" class="rounded-xl flex items-center gap-2">
                    <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>Cài đặt Footer</span>
                </x-responsive-nav-link>
                @endif

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault(); window.handleLogoutTransition ? window.handleLogoutTransition(this.closest('form')) : this.closest('form').submit();"
                            class="rounded-xl flex items-center gap-2 text-rose-600 dark:text-rose-400">
                        <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                        </svg>
                        <span>Đăng xuất</span>
                    </x-responsive-nav-link>
                </form>
            </div>
            @else
            <div class="mt-2 space-y-2 px-4">
                <a href="{{ route('login') }}" class="block text-center py-2 px-4 rounded-xl border border-slate-300 dark:border-slate-700 text-sm font-semibold text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-800">
                    Đăng nhập
                </a>
                @if (Route::has('register'))
                <a href="{{ route('register') }}" class="block text-center py-2 px-4 rounded-xl bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white text-sm font-bold shadow-sm transition">
                    Đăng ký
                </a>
                @endif
            </div>
            @endauth
        </div>
    </div>
</nav>
