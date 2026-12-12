<x-app-layout>
    @section('title', 'Trang chủ - THƯ VIỆN')

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-extrabold text-2xl text-slate-700 dark:text-white tracking-tight">
                    @if(auth()->check() && auth()->user()->role === 'admin')
                        Trang quản trị viên
                    @else
                        Khám phá Thư viện
                    @endif
                </h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    @if(auth()->check() && auth()->user()->role === 'admin')
                        Tổng quan hoạt động, thống kê sách và quản lý mượn/thuê của thư viện.
                    @else
                        Chọn cuốn bạn sách yêu thích và bắt đầu trải nghiệm thuê/mượn sách ngay hôm nay.
                    @endif
                </p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 space-y-10 sm:space-y-12 lg:space-y-14 pb-12">
        @if (session('info'))
            <div class="flex items-center gap-3 p-4 bg-sky-50 dark:bg-sky-950/40 border border-sky-200/80 dark:border-sky-800 rounded-2xl text-sky-800 dark:text-sky-300 text-sm shadow-xs animate-fade-in">
                <div class="w-8 h-8 rounded-xl bg-sky-500 text-white flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <div class="font-semibold">{{ session('info') }}</div>
            </div>
        @endif

        <!-- KHỐI NỘI DUNG CHÍNH (FULL-WIDTH CONTAINER) -->
        <div class="space-y-10 sm:space-y-12 lg:space-y-14">
        @php
            $rawProducts = ($products ?? collect());

            // Tính toán Top 5 sách thịnh hành để tích hợp trực tiếp vào Banner & Kho sách
            $trendingBooks = ($topBooks ?? collect());
            if ($trendingBooks->isEmpty()) {
                $trendingBooks = $rawProducts->take(5);
            } else {
                $trendingBooks = $trendingBooks->take(5);
            }
            $top5Ids = $trendingBooks->pluck('id')->filter()->toArray();

            // Dải sách chạy Marquee: Ưu tiên Top Thịnh Hành lên đầu kèm các sách nổi bật
            $showcaseItems = $trendingBooks->concat($rawProducts)->unique('id')->take(8)->values();

            $defaultShowcases = [
                ['id' => null, 'name' => 'Dế Mèn Phiêu Lưu Ký', 'author' => 'Tô Hoài', 'image_url' => null, 'badge' => 'TOP 1 Thịnh Hành', 'gradient' => 'from-amber-600 via-orange-700 to-slate-900'],
                ['id' => null, 'name' => 'Lược Sử Loài Người', 'author' => 'Yuval Noah Harari', 'image_url' => null, 'badge' => 'TOP 2 Thịnh Hành', 'gradient' => 'from-indigo-600 via-blue-800 to-slate-900'],
                ['id' => null, 'name' => 'Nhà Giả Kim', 'author' => 'Paulo Coelho', 'image_url' => null, 'badge' => 'TOP 3 Thịnh Hành', 'gradient' => 'from-emerald-600 via-teal-800 to-slate-900'],
                ['id' => null, 'name' => 'Đắc Nhân Tâm', 'author' => 'Dale Carnegie', 'image_url' => null, 'badge' => 'Yêu Thích', 'gradient' => 'from-purple-600 via-fuchsia-800 to-slate-900'],
                ['id' => null, 'name' => 'Tuổi Trẻ Đáng Giá Bao Nhiêu', 'author' => 'Rosie Nguyễn', 'image_url' => null, 'badge' => 'Xu Hướng', 'gradient' => 'from-rose-600 via-pink-800 to-slate-900'],
                ['id' => null, 'name' => 'Cây Cam Ngọt Của Tôi', 'author' => 'José Mauro', 'image_url' => null, 'badge' => 'Bán Chạy', 'gradient' => 'from-cyan-600 via-blue-800 to-slate-900'],
                ['id' => null, 'name' => 'Hoàng Tử Bé', 'author' => 'Antoine de Saint-Exupéry', 'image_url' => null, 'badge' => 'Kinh Điển', 'gradient' => 'from-amber-600 via-sky-800 to-slate-900'],
                ['id' => null, 'name' => 'Chiến Binh Cầu Vồng', 'author' => 'Andrea Hirata', 'image_url' => null, 'badge' => 'Truyền Cảm Hứng', 'gradient' => 'from-teal-600 via-emerald-800 to-slate-900'],
            ];

            $floatingShowcaseCards = [];
            for ($i = 0; $i < 8; $i++) {
                if (isset($showcaseItems[$i])) {
                    $item = $showcaseItems[$i];
                    $rankIndex = in_array($item->id, $top5Ids) ? array_search($item->id, $top5Ids) : null;

                    $badgeText = match($rankIndex) {
                        0 => 'TOP 1 Thịnh Hành',
                        1 => 'TOP 2 Thịnh Hành',
                        2 => 'TOP 3 Thịnh Hành',
                        3 => 'Top 4 Thịnh Hành',
                        4 => 'Top 5 Thịnh Hành',
                        default => $item->hot_badge
                            ? ($item->hot_badge === 'Hot Tuần' ? 'Hot Tuần' : 'Hot Tháng')
                            : match($i % 4) {
                                0 => 'Đề Xuất',
                                1 => 'Yêu Thích',
                                2 => 'Xu Hướng',
                                default => 'Nổi Bật',
                            },
                    };

                    $floatingShowcaseCards[] = [
                        'id' => $item->id,
                        'name' => $item->name,
                        'author' => $item->author ?? 'Tác giả',
                        'image_url' => $item->image_url,
                        'badge' => $badgeText,
                        'gradient' => match($i % 4) {
                            0 => 'from-amber-600 via-orange-700 to-slate-900',
                            1 => 'from-indigo-600 via-blue-800 to-slate-900',
                            2 => 'from-emerald-600 via-teal-800 to-slate-900',
                            default => 'from-purple-600 via-fuchsia-800 to-slate-900',
                        },
                    ];
                } else {
                    $fallback = $defaultShowcases[$i % count($defaultShowcases)];
                    $floatingShowcaseCards[] = $fallback;
                }
            }
        @endphp

        <!-- 1. HERO WELCOME BANNER (Giao diện tông màu xám nhạt dịu mắt mượt mà) -->
        <div class="relative overflow-hidden rounded-2xl sm:rounded-3xl min-h-[195px] lg:min-h-[216px] bg-slate-800/80 border border-slate-700/60 shadow-xl shadow-black/20 px-5 py-4 sm:px-6 sm:py-5 lg:px-8 lg:py-5.5 transition-colors">

            <!-- Ambient Glow Background (Độ sâu thẳm tông xám nhạt tự nhiên, dịu mắt) -->
            <div class="absolute -right-8 -top-8 w-72 h-56 bg-slate-700/30 rounded-full blur-3xl pointer-events-none hero-aurora-glow-1"></div>
            <div class="absolute right-16 top-1/2 -translate-y-1/2 w-80 h-36 bg-gradient-to-r from-slate-700/20 via-slate-700/30 to-amber-500/5 rounded-full blur-3xl pointer-events-none hero-aurora-glow-2"></div>
            <div class="absolute right-1/3 -bottom-8 w-44 h-44 bg-slate-700/20 rounded-full blur-2xl pointer-events-none"></div>
            <div class="absolute right-6 top-1/2 -translate-y-1/2 w-[520px] h-48 bg-gradient-to-r from-slate-700/15 via-slate-700/25 to-amber-500/5 rounded-full blur-3xl pointer-events-none"></div>

            <!-- BANNER CONTENT WRAPPER: KHỐI CHỮ TRÁI & MARQUEE SÁCH BÊN PHẢI CHẠY SÁT ĐẾN CHỮ "TẬN" -->
            <div class="relative z-20 flex flex-col lg:flex-row items-stretch lg:items-center justify-between w-full min-h-[185px] lg:min-h-[205px] -my-4 sm:-my-5 lg:-my-5.5 gap-4 lg:gap-4">
                
                <!-- CỘT TRÁI: Tiêu đề, Mô tả ngắn & 2 Nút hành động chính -->
                <div class="shrink-0 max-w-lg xl:max-w-[500px] pointer-events-auto py-4 sm:py-5 lg:py-5.5 pr-2 sm:pr-3">
                    <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white leading-snug">
                        @if(Auth::check() && Auth::user()->role === 'admin')
                            Chào mừng đến với Trang quản trị Admin!
                        @else
                            Chào mừng đến với Thư viện GenZ!
                        @endif
                    </h1>

                    <p class="mt-2 text-xs sm:text-sm text-slate-300 leading-relaxed max-w-[480px]">
                        @if(Auth::check() && Auth::user()->role === 'admin')
                            Quản trị kho sách, duyệt phiếu mượn và theo dõi các chỉ số hoạt động toàn thư viện trong tầm tay.
                        @elseif(Auth::check())
                            Chào {{ Auth::user()->name }}, khám phá ngay kho sách phong phú và trải nghiệm dịch vụ mượn - thuê trực tuyến tiện lợi.
                        @else
                            Khám phá kho sách phong phú, trải nghiệm mượn - thuê trực tuyến tiện lợi và tận hưởng không gian đọc văn minh.
                        @endif
                    </p>

                    <!-- Spotlight Sách Thịnh Hành Nhất (Tích hợp thông minh trong Banner) -->
                    @if ($trendingBooks->isNotEmpty())
                        @php 
                            $topTrendingBook = $trendingBooks->first();
                            $topRentalCount = $topTrendingBook->rentals_count ?? ($topTrendingBook->stock > 0 ? $topTrendingBook->stock : 30);
                        @endphp
                        <div class="mt-3 flex items-center gap-2 flex-wrap">
                            <a href="{{ route('products.show', $topTrendingBook->id) }}" 
                               class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-900/80 hover:bg-slate-900 border border-amber-400/30 hover:border-amber-400 text-xs text-slate-200 transition-all duration-150 group shadow-xs">
                                <span class="flex h-2 w-2 relative">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                                </span>
                                <span class="text-amber-400 font-black uppercase tracking-wider text-[10px]">#1 Thịnh hành:</span>
                                <span class="font-bold text-white group-hover:text-amber-300 transition-colors truncate max-w-[170px] sm:max-w-[220px]">
                                    {{ $topTrendingBook->name }}
                                </span>
                                <span class="text-[10px] text-amber-300 font-bold bg-amber-400/10 px-1.5 py-0.2 rounded border border-amber-400/20">
                                    {{ $topRentalCount }} lượt
                                </span>
                            </a>

                            <a href="#dashboard-catalog-section"
                               onclick="if (window.applyQuickSmartFilter) { applyQuickSmartFilter('trending', document.getElementById('filter-btn-trending')); }"
                               class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-400 hover:text-amber-300 transition px-2.5 py-1.5 rounded-xl hover:bg-white/10 cursor-pointer">
                                <span>Xem Top 5</span>
                                <span class="text-xs">&darr;</span>
                            </a>
                        </div>
                    @endif

                    <!-- Cụm 2 Nút Action chính: "Xem kho sách" và "Gói VIP & Ưu đãi" -->
                    <div class="mt-4 flex flex-wrap items-center gap-2.5 sm:gap-3">
                        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 sm:px-4.5 sm:py-2 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-bold text-xs sm:text-sm shadow-xs hover:shadow-md transition-all duration-150 cursor-pointer">
                            <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                            <span>Xem kho sách</span>
                        </a>

                        @if(Auth::check() && Auth::user()->role === 'admin')
                            <a href="{{ route('products.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 sm:px-4.5 sm:py-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 text-white border border-slate-700/80 font-semibold text-xs sm:text-sm transition-all duration-150 cursor-pointer">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span>Thêm sách mới</span>
                            </a>
                        @elseif(Auth::check())
                            <a href="{{ route('profile.edit') }}#vip-subscription" class="inline-flex items-center gap-1.5 px-4 py-2 sm:px-4.5 sm:py-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 text-white border border-slate-700/80 font-semibold text-xs sm:text-sm transition-all duration-150 cursor-pointer group">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0 text-amber-400 transition-transform group-hover:scale-110" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                                <span>Gói VIP & Ưu đãi</span>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 px-4 py-2 sm:px-4.5 sm:py-2 rounded-xl bg-slate-800/80 hover:bg-slate-700/80 text-white border border-slate-700/80 font-semibold text-xs sm:text-sm transition-all duration-150 cursor-pointer group">
                                <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0 text-amber-400 transition-transform group-hover:scale-110" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                                <span>Gói VIP & Ưu đãi</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- CỘT PHẢI: FLOATING BOOK CARDS SHOWCASE (Chạy sát đến mép chữ "tận", hiệu ứng biến mất dạng Ombre mờ ảo) -->
                <div class="hidden lg:block flex-1 min-w-0 h-[216px] relative overflow-hidden pointer-events-none book-marquee-container -ml-6 lg:-ml-8 -mr-5 sm:-mr-6 lg:-mr-8">
                    <div class="relative w-full h-full flex items-center">
                        <!-- Lớp sương mờ Ombre mềm mại che mượt mép biến mất của sách, xóa tan hoàn toàn cảm giác cột cứng -->
                        <div class="absolute inset-y-0 left-0 w-28 sm:w-36 z-20 pointer-events-none bg-gradient-to-r from-slate-800 via-slate-800/70 via-[40%] to-transparent" aria-hidden="true"></div>
                        <div class="absolute inset-y-0 right-0 w-12 z-20 pointer-events-none bg-gradient-to-l from-slate-800/80 to-transparent" aria-hidden="true"></div>

                        <div class="book-marquee-track pointer-events-auto">
                            <!-- Group 1 -->
                            <div class="book-marquee-group">
                                @foreach($floatingShowcaseCards as $index => $card)
                                    <div class="book-card-item">
                                        <div class="book-card-bobber book-card-bob-{{ ($index % 2 === 0) ? 'even' : 'odd' }}">
                                            <a href="{{ $card['id'] ? route('products.show', $card['id']) : route('products.index') }}"
                                               title="{{ $card['name'] }} - {{ $card['author'] }}"
                                               class="book-card-anchor group block w-[120px] h-[174px] rounded-2xl overflow-hidden border border-white/10 shadow-2xl shadow-black/80 bg-slate-900 relative cursor-pointer select-none">
                                                
                                                @if (!empty($card['image_url']))
                                                    <img src="{{ $card['image_url'] }}" alt="{{ $card['name'] }}" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
                                                @else
                                                    <div class="w-full h-full bg-gradient-to-br {{ $card['gradient'] }} p-3 flex flex-col justify-between relative select-none">
                                                        <!-- Giả lập gáy sách -->
                                                        <div class="absolute inset-y-0 left-0 w-2.5 bg-white/20 border-r border-black/30"></div>
                                                        <div class="text-right">
                                                            <span class="text-[9px] font-black text-amber-300/90 tracking-wider">THƯ VIỆN</span>
                                                        </div>
                                                        <div class="my-auto pl-2 text-center">
                                                            <p class="text-xs font-black text-white line-clamp-3 leading-snug drop-shadow-md">{{ $card['name'] }}</p>
                                                        </div>
                                                        <div class="text-center pl-2">
                                                            <p class="text-[10px] text-slate-300 truncate font-semibold">{{ $card['author'] }}</p>
                                                        </div>
                                                    </div>
                                                @endif

                                                <!-- Lớp kính bóng bề mặt -->
                                                <div class="absolute inset-0 bg-gradient-to-tr from-white/15 via-transparent to-transparent pointer-events-none"></div>

                                                <!-- Mini Badge nhãn dán góc trên -->
                                                <div class="absolute top-2 left-2 z-10 pointer-events-none">
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-black bg-slate-950/90 backdrop-blur-sm text-amber-400 border border-amber-400/40 shadow-xs">
                                                        {{ $card['badge'] }}
                                                    </span>
                                                </div>

                                                <!-- Footer gradient tối chứa tên sách -->
                                                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/95 via-slate-950/80 to-transparent p-2 pt-5 pointer-events-none">
                                                    <p class="text-[10.5px] font-bold text-white truncate text-center leading-tight drop-shadow-sm">{{ $card['name'] }}</p>
                                                </div>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Group 2 (Clone chính xác cho vòng lặp vô tận liền mạch) -->
                            <div class="book-marquee-group" aria-hidden="true">
                                @foreach($floatingShowcaseCards as $index => $card)
                                    <div class="book-card-item">
                                        <div class="book-card-bobber book-card-bob-{{ ($index % 2 === 0) ? 'even' : 'odd' }}">
                                            <a href="{{ $card['id'] ? route('products.show', $card['id']) : route('products.index') }}"
                                               tabindex="-1"
                                               title="{{ $card['name'] }} - {{ $card['author'] }}"
                                               class="book-card-anchor group block w-[120px] h-[174px] rounded-2xl overflow-hidden border border-white/10 shadow-2xl shadow-black/80 bg-slate-900 relative cursor-pointer select-none">
                                                
                                                @if (!empty($card['image_url']))
                                                    <img src="{{ $card['image_url'] }}" alt="{{ $card['name'] }}" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
                                                @else
                                                    <div class="w-full h-full bg-gradient-to-br {{ $card['gradient'] }} p-3 flex flex-col justify-between relative select-none">
                                                        <!-- Giả lập gáy sách -->
                                                        <div class="absolute inset-y-0 left-0 w-2.5 bg-white/20 border-r border-black/30"></div>
                                                        <div class="text-right">
                                                            <span class="text-[9px] font-black text-amber-300/90 tracking-wider">THƯ VIỆN</span>
                                                        </div>
                                                        <div class="my-auto pl-2 text-center">
                                                            <p class="text-xs font-black text-white line-clamp-3 leading-snug drop-shadow-md">{{ $card['name'] }}</p>
                                                        </div>
                                                        <div class="text-center pl-2">
                                                            <p class="text-[10px] text-slate-300 truncate font-semibold">{{ $card['author'] }}</p>
                                                        </div>
                                                    </div>
                                                @endif

                                                <!-- Lớp kính bóng bề mặt -->
                                                <div class="absolute inset-0 bg-gradient-to-tr from-white/15 via-transparent to-transparent pointer-events-none"></div>

                                                <!-- Mini Badge nhãn dán góc trên -->
                                                <div class="absolute top-2 left-2 z-10 pointer-events-none">
                                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[9px] font-black bg-slate-950/90 backdrop-blur-sm text-amber-400 border border-amber-400/40 shadow-xs">
                                                        {{ $card['badge'] }}
                                                    </span>
                                                </div>

                                                <!-- Footer gradient tối chứa tên sách -->
                                                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/95 via-slate-950/80 to-transparent p-2 pt-5 pointer-events-none">
                                                    <p class="text-[10.5px] font-bold text-white truncate text-center leading-tight drop-shadow-sm">{{ $card['name'] }}</p>
                                                </div>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            (function() {
                function initHeroMarqueeSlowdown() {
                    const track = document.querySelector('.book-marquee-track');
                    if (!track || track.dataset.slowdownInit) return;
                    track.dataset.slowdownInit = 'true';

                    function setPlaybackRate(rate) {
                        track.querySelectorAll('.book-marquee-group').forEach(function(group) {
                            if (group.getAnimations) {
                                group.getAnimations().forEach(function(anim) {
                                    anim.playbackRate = rate;
                                });
                            }
                        });
                    }

                    track.addEventListener('mouseenter', function() {
                        setPlaybackRate(0.18);
                    });

                    track.addEventListener('mouseleave', function() {
                        setPlaybackRate(1.0);
                    });
                }

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initHeroMarqueeSlowdown);
                } else {
                    initHeroMarqueeSlowdown();
                }
                window.addEventListener('pageshow', initHeroMarqueeSlowdown);
            })();
        </script>



        <!-- 2. QUICK STATS CARDS (Admin only) -->
        @if (auth()->check() && auth()->user()->role === 'admin')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <!-- Stat 1: Total Products -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Tổng sản phẩm</p>
                            <h3 class="text-3xl font-extrabold text-slate-700 dark:text-white mt-1">{{ $totalProducts ?? 0 }}</h3>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center text-xs text-slate-700 dark:text-slate-300 font-medium">
                        <a href="{{ route('products.index') }}" class="hover:text-slate-700 dark:hover:text-white flex items-center gap-1 transition-colors">
                            <span>Quản lý kho hàng</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>

                <!-- Stat 2: In Stock -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Còn hàng</p>
                            <h3 class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ $inStockCount ?? 0 }}</h3>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center text-xs text-slate-500 dark:text-slate-400">
                        <span>Sẵn sàng phục vụ độc giả</span>
                    </div>
                </div>

                <!-- Stat 3: Out of Stock -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Hết hàng</p>
                            <h3 class="text-3xl font-extrabold text-rose-600 dark:text-rose-400 mt-1">{{ $outOfStockCount ?? 0 }}</h3>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-rose-50 dark:bg-slate-800 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center text-xs text-slate-500 dark:text-slate-400">
                        <span>Cần bổ sung thêm ấn phẩm</span>
                    </div>
                </div>

                <!-- Stat 4: Role & Account -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md transition">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Vai trò tài khoản</p>
                            <h3 class="text-lg font-extrabold text-slate-800 dark:text-slate-100 mt-2 truncate">
                                {{ Auth::user()->role === 'admin' ? 'Quản trị viên' : 'Thành viên' }}
                            </h3>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                        </div>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center text-xs text-slate-700 dark:text-slate-300 font-medium">
                        <a href="{{ route('profile.edit') }}" class="hover:text-slate-700 dark:hover:text-white flex items-center gap-1 transition-colors">
                            <span>Chỉnh sửa hồ sơ</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
            </div>
        @endif

        <!-- 3. QUICK ACTIONS GRID (Admin only) -->
        @if (auth()->check() && auth()->user()->role === 'admin')
            <div>
                <h3 class="text-lg font-bold text-slate-700 dark:text-white mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span>Thao tác nhanh</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5">
                    <a href="{{ route('products.index') }}" class="group bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md hover:border-slate-400 dark:hover:border-slate-600 transition-all duration-200">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-base text-slate-700 dark:text-white mt-4 group-hover:text-slate-700 dark:group-hover:text-white transition-colors">Quản lý Sách</h4>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Duyệt danh sách sách thư viện, kiểm tra đơn giá, số lượng tồn kho và quản lý ấn phẩm.</p>
                    </a>

                    <a href="{{ route('categories.index') }}" class="group bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md hover:border-blue-300 dark:hover:border-blue-600 transition-all duration-200">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 dark:bg-slate-800 text-blue-600 dark:text-blue-400 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-base text-slate-700 dark:text-white mt-4 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">Quản lý Danh mục</h4>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Phân loại kho sách theo thể loại, chuyên ngành và nhóm chủ đề.</p>
                    </a>

                    <a href="{{ route('borrow-requests.index') }}" class="group bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md hover:border-amber-300 dark:hover:border-amber-600 transition-all duration-200">
                        <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-slate-800 text-amber-600 dark:text-amber-400 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                        </div>
                        <div class="flex items-center justify-between mt-4">
                            <h4 class="font-bold text-base text-slate-700 dark:text-white group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors">Yêu cầu mượn</h4>
                            @if(isset($pendingRequests) && $pendingRequests > 0)
                                <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-amber-100 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 animate-pulse">
                                    {{ $pendingRequests }} chờ duyệt
                                </span>
                            @endif
                        </div>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Tiếp nhận yêu cầu từ độc giả, kiểm tra tình trạng sách và phê duyệt/từ chối.</p>
                    </a>

                    <a href="{{ route('borrowings.index') }}" class="group bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md hover:border-emerald-300 dark:hover:border-emerald-600 transition-all duration-200">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-slate-800 text-emerald-600 dark:text-emerald-400 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-base text-slate-700 dark:text-white mt-4 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">Mượn - trả sách</h4>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Quản lý theo dõi hạn mượn, ghi nhận hoàn trả sách và lập phiếu mượn mới.</p>
                    </a>

                    <a href="{{ route('readers.index') }}" class="group bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md hover:border-slate-400 dark:hover:border-slate-600 transition-all duration-200">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-base text-slate-700 dark:text-white mt-4 group-hover:text-slate-700 dark:group-hover:text-white transition-colors">Quản lý Độc giả</h4>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Xem danh sách thành viên thư viện, trạng thái tài khoản và thông tin độc giả.</p>
                    </a>

                    <a href="{{ route('profile.edit') }}" class="group bg-white dark:bg-slate-900 p-6 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md hover:border-slate-400 dark:hover:border-slate-600 transition-all duration-200">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center group-hover:scale-110 transition-transform">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <h4 class="font-bold text-base text-slate-700 dark:text-white mt-4 group-hover:text-slate-700 dark:group-hover:text-white transition-colors">Hồ sơ cá nhân</h4>
                        <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Thay đổi họ tên, địa chỉ email, cập nhật mật khẩu và bảo mật thông tin.</p>
                    </a>
                </div>
            </div>

            <!-- 3.5 BIỂU ĐỒ THỐNG KÊ DOANH THU & HOẠT ĐỘNG THƯ VIỆN (CHART.JS ANALYTICS) -->
            <div class="space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-700 dark:text-white flex items-center gap-2">
                            <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            <span>Thống kê & Phân tích Doanh thu</span>
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Theo dõi doanh thu phát sinh từ thuê sách, biến động số lượt mượn/thuê 6 tháng gần nhất.
                        </p>
                    </div>

                    <!-- Mini Summary Badges -->
                    <div class="flex items-center gap-2.5">
                        <div class="px-3.5 py-1.5 rounded-xl bg-amber-50 dark:bg-amber-950/50 border border-amber-200/80 dark:border-amber-800/60 text-xs font-bold text-amber-700 dark:text-amber-300">
                            Doanh thu: {{ number_format($totalRevenue ?? 0, 0, ',', '.') }} ₫
                        </div>
                        <div class="px-3.5 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-200/80 dark:border-indigo-800/60 text-xs font-bold text-indigo-700 dark:text-indigo-300">
                            Đơn thuê: {{ $totalRentals ?? 0 }}
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <!-- Biểu đồ Cột / Đường: Doanh thu & Lượt thuê theo 6 tháng (Chiếm 2 cột) -->
                    <div class="lg:col-span-2 bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h4 class="font-bold text-sm text-slate-700 dark:text-white">Xu hướng Doanh thu & Đơn thuê</h4>
                                <p class="text-xs text-slate-400">Dữ liệu tổng hợp theo chu kỳ 6 tháng gần đây</p>
                            </div>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                6 tháng qua
                            </span>
                        </div>
                        <div class="relative h-64 sm:h-72 w-full">
                            <canvas id="adminRevenueChart"></canvas>
                        </div>
                    </div>

                    <!-- Biểu đồ Tròn: Tỉ lệ Thuê vs Mượn sách miễn phí (Chiếm 1 cột) -->
                    <div class="bg-white dark:bg-slate-900 p-5 sm:p-6 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex flex-col justify-between space-y-4">
                        <div>
                            <div class="flex items-center justify-between">
                                <h4 class="font-bold text-sm text-slate-700 dark:text-white">Cơ cấu Mượn vs Thuê</h4>
                                <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400">Tỷ lệ</span>
                            </div>
                            <p class="text-xs text-slate-400 mt-0.5">Phân bố đơn hàng mượn miễn phí vs đơn thuê có phí</p>
                        </div>
                        <div class="relative h-48 sm:h-52 w-full flex items-center justify-center">
                            <canvas id="adminOrderTypeChart"></canvas>
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 dark:border-slate-800 text-center text-xs">
                            <div class="p-2 rounded-xl bg-slate-50 dark:bg-slate-800">
                                <span class="text-slate-400 text-[10px] block">Đơn Thuê</span>
                                <span class="font-bold text-amber-600 dark:text-amber-400">{{ $totalRentals ?? 0 }}</span>
                            </div>
                            <div class="p-2 rounded-xl bg-slate-50 dark:bg-slate-800">
                                <span class="text-slate-400 text-[10px] block">Lượt Mượn</span>
                                <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $activeBorrowings ?? 0 }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2 Bảng Xếp Hạng: Top 5 Sách Ăn Khách & Top 5 Khách Hàng Tích Cực -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Top 5 Sách -->
                    <div class="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs">
                        <div class="flex items-center justify-between mb-3.5">
                            <h4 class="font-bold text-sm text-slate-700 dark:text-white flex items-center gap-2">
                                <span>Top 5 Sách được thuê nhiều nhất</span>
                            </h4>
                            <a href="{{ route('products.index') }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                Xem tất cả
                            </a>
                        </div>
                        <div class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            @forelse($topBooks ?? [] as $index => $b)
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-6 h-6 rounded-lg font-black text-xs flex items-center justify-center shrink-0 {{ $index === 0 ? 'bg-amber-400 text-slate-950' : ($index === 1 ? 'bg-slate-300 dark:bg-slate-700 text-slate-700 dark:text-white' : ($index === 2 ? 'bg-amber-700/30 text-amber-600' : 'bg-slate-100 dark:bg-slate-800 text-slate-400')) }}">
                                            {{ $index + 1 }}
                                        </span>
                                        <div class="min-w-0">
                                            <a href="{{ route('products.show', $b->id) }}" class="font-bold text-xs sm:text-sm text-slate-700 dark:text-white truncate block hover:text-indigo-600">
                                                {{ $b->name }}
                                            </a>
                                            <span class="text-[11px] text-slate-400 truncate block">{{ $b->author ?? 'Tác giả' }}</span>
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 shrink-0">
                                        {{ $b->rentals_count ?? 0 }} lượt
                                    </span>
                                </div>
                            @empty
                                <div class="py-6 text-center text-xs text-slate-400">Chưa có dữ liệu thống kê</div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Top 5 Khách hàng -->
                    <div class="bg-white dark:bg-slate-900 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs">
                        <div class="flex items-center justify-between mb-3.5">
                            <h4 class="font-bold text-sm text-slate-700 dark:text-white flex items-center gap-2">
                                <span>Top 5 Bạn đọc thân thiết</span>
                            </h4>
                            <a href="{{ route('readers.index') }}" class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                Xem bạn đọc
                            </a>
                        </div>
                        <div class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            @forelse($topCustomers ?? [] as $index => $c)
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-8 h-8 rounded-full bg-slate-800 text-white font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ strtoupper(mb_substr($c->name, 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <span class="font-bold text-xs sm:text-sm text-slate-700 dark:text-white truncate block">
                                                {{ $c->name }}
                                            </span>
                                            <span class="text-[11px] text-slate-400 truncate block">{{ $c->email }}</span>
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 shrink-0">
                                        {{ $c->rentals_count ?? 0 }} đơn thuê
                                    </span>
                                </div>
                            @empty
                                <div class="py-6 text-center text-xs text-slate-400">Chưa có dữ liệu độc giả</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <!-- 4. KHO SÁCH & THANH CÔNG CỤ TÌM KIẾM / CHUYỂN ĐỔI CHẾ ĐỘ XEM -->
        <div id="dashboard-catalog-section" x-data="{ viewMode: localStorage.getItem('books_view_mode') || 'grid' }" class="space-y-6 scroll-mt-6">
            <!-- Toolbar: Tiêu đề, Chế độ xem, Sắp xếp & Ô tìm kiếm --> 
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-4 sm:p-5 shadow-xs transition-colors space-y-3.5">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3.5">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center shrink-0 border border-slate-200/60 dark:border-slate-700/60 shadow-2xs">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M6.15 2L14.98 2L14.98 16.73L6.53 16.81L6.15 17.12L5.99 17.66L6.15 18.05L6.53 18.36L8.24 18.36L8.32 17.66L8.47 17.58L10.49 17.66L10.49 22L9.48 21.3L9.17 21.38L8.32 22L8.24 19.75L6.38 19.75L5.91 19.6L5.22 18.98L4.6 17.74L4.6 3.86L4.91 3.01L5.6 2.31L6.38 2Z" />
                                <path d="M16.53 2L18.32 2L18.55 2.08L19.02 2.39L19.4 3.16L19.4 15.64L19.17 16.19L18.78 16.57L18.47 16.73L18.16 16.81L16.53 16.81Z" />
                                <rect x="12.04" y="18.36" width="7.36" height="1.39" rx="0.7" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-bold text-slate-800 dark:text-white">Kho sách thư viện</h2>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                    {{ $totalProducts ?? 0 }} ấn phẩm
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Khám phá các ấn phẩm sách đang có sẵn tại thư viện</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-2 sm:gap-2.5">
                        <!-- Toggle Switch Chế độ hiển thị: Lưới thẻ / Bảng biểu (Sliding Highlight Indicator) -->
                        <div class="relative inline-flex p-1 bg-slate-100 dark:bg-slate-800/80 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 shrink-0 select-none">
                            <!-- Active Pill Indicator (Thanh trượt nền mượt mà) -->
                            <div class="absolute top-1 bottom-1 left-1 w-24 sm:w-28 bg-white dark:bg-slate-700 rounded-xl shadow-xs border border-slate-200/60 dark:border-slate-600/50 transition-all duration-300 ease-in-out pointer-events-none"
                                 :class="viewMode === 'grid' ? 'translate-x-0' : 'translate-x-full'">
                            </div>

                            <!-- Nút Lưới thẻ -->
                            <button type="button" 
                                    @click="viewMode = 'grid'; localStorage.setItem('books_view_mode', 'grid')" 
                                    :class="viewMode === 'grid' ? 'text-slate-700 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 font-medium'" 
                                    class="relative z-10 w-24 sm:w-28 py-1.5 rounded-xl text-xs flex items-center justify-center gap-1.5 transition-colors duration-200 cursor-pointer">
                                <svg class="w-4 h-4 transition-colors duration-200" :class="viewMode === 'grid' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400 dark:text-slate-500'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                                    :class="viewMode === 'table' ? 'text-slate-700 dark:text-white font-bold' : 'text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 font-medium'" 
                                    class="relative z-10 w-24 sm:w-28 py-1.5 rounded-xl text-xs flex items-center justify-center gap-1.5 transition-colors duration-200 cursor-pointer">
                                <svg class="w-4 h-4 transition-colors duration-200" :class="viewMode === 'table' ? 'text-indigo-600 dark:text-indigo-400' : 'text-slate-400 dark:text-slate-500'" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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

                        <!-- Bộ sắp xếp (Custom Dropdown Sort chuẩn Dark Mode) -->
                        <div class="relative shrink-0" 
                             x-data="{ 
                                 open: false, 
                                 selected: 'newest',
                                 options: [
                                     { value: 'newest', label: 'Mới nhất' },
                                     { value: 'popular', label: 'Mượn nhiều nhất' },
                                     { value: 'rating', label: 'Đánh giá cao nhất' }
                                 ],
                                 get currentLabel() {
                                     const opt = this.options.find(o => o.value === this.selected);
                                     return opt ? opt.label : 'Mới nhất';
                                 },
                                 select(val) {
                                     this.selected = val;
                                     this.open = false;
                                     const el = document.getElementById('dashboard-sort-select');
                                     if (el) {
                                         el.value = val;
                                         el.dispatchEvent(new Event('change'));
                                     }
                                 }
                             }" 
                             @click.outside="open = false" 
                             @keydown.escape.window="open = false">

                            <select id="dashboard-sort-select" class="hidden" aria-hidden="true">
                                <option value="newest">Mới nhất</option>
                                <option value="popular">Mượn nhiều nhất</option>
                                <option value="rating">Đánh giá cao nhất</option>
                            </select>

                            <button type="button" 
                                    @click="open = !open" 
                                    class="inline-flex items-center gap-2 pl-3.5 pr-3 py-2 rounded-xl text-xs sm:text-sm font-semibold border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-750 hover:border-slate-300 dark:hover:border-slate-600 focus:outline-none focus:ring-2 focus:ring-slate-400/20 transition-all shadow-2xs cursor-pointer select-none"
                                    :class="{ 'ring-2 ring-slate-400/20 border-slate-400': open }"
                                    aria-haspopup="listbox" 
                                    :aria-expanded="open">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/>
                                </svg>
                                <span class="whitespace-nowrap" x-text="currentLabel">Mới nhất</span>
                                <svg class="w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200 transform" 
                                     :class="{ 'rotate-180 text-amber-500': open }" 
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div x-show="open" 
                                 x-cloak 
                                 x-transition:enter="transition ease-out duration-200" 
                                 x-transition:enter-start="opacity-0 -translate-y-2" 
                                 x-transition:enter-end="opacity-100 translate-y-0" 
                                 x-transition:leave="transition ease-in duration-150" 
                                 x-transition:leave-start="opacity-100 translate-y-0" 
                                 x-transition:leave-end="opacity-0 -translate-y-2" 
                                 class="absolute right-0 sm:left-0 sm:right-auto mt-2 w-56 rounded-2xl bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border border-slate-200/90 dark:border-slate-800 shadow-2xl shadow-slate-950/20 dark:shadow-slate-950/60 p-1.5 z-50 overflow-hidden" 
                                 style="display: none;" 
                                 role="listbox">
                                <div class="px-3 py-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 border-b border-slate-100 dark:border-slate-800/80 mb-1">
                                    Tiêu chí sắp xếp
                                </div>
                                <template x-for="item in options" :key="item.value">
                                    <button type="button" 
                                            @click="select(item.value)" 
                                            class="w-full text-left px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold flex items-center justify-between gap-2.5 transition-colors cursor-pointer group"
                                            :class="selected === item.value 
                                                ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-950 font-bold' 
                                                : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800/90'">
                                        <span x-text="item.label"></span>
                                        <svg x-show="selected === item.value" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Ô tìm kiếm nhanh -->
                        <div class="w-full sm:w-60 lg:w-72 relative"> 
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </div>
                            <input type="search" id="dashboard-search-input" class="w-full pl-10 pr-4 py-2 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 rounded-xl text-sm focus:ring-2 focus:ring-slate-400/20 focus:border-slate-400 transition" placeholder="Tìm kiếm nhanh tên sách..."> 
                        </div> 
                    </div>
                </div>

                <!-- HÀNG BỘ LỌC TINH GỌN (THỂ LOẠI & TRẠNG THÁI) -->
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800/90 space-y-2.5">
                    <!-- 1. Thể loại Sách (Category Pills) -->
                    <div class="flex items-center gap-1.5 overflow-x-auto py-0.5 scrollbar-none" id="dashboard-filter-tags-container">
                        <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider shrink-0 mr-1.5 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                            Thể loại:
                        </span>

                        <button type="button" 
                                data-filter-tag="all"
                                class="dashboard-filter-tag-btn active inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border border-transparent bg-slate-900 text-white dark:bg-white dark:text-slate-950 active:scale-95">
                            <span>Tất cả</span>
                        </button>

                        <button type="button" 
                                data-filter-tag="tinh-cam"
                                class="dashboard-filter-tag-btn inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-medium transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border bg-slate-100/80 dark:bg-slate-800/70 border-slate-200/60 dark:border-slate-700/60 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/80 dark:hover:bg-slate-700/80 active:scale-95">
                            <span>Tình cảm</span>
                        </button>

                        <button type="button" 
                                data-filter-tag="tam-ly-ky-nang"
                                class="dashboard-filter-tag-btn inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-medium transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border bg-slate-100/80 dark:bg-slate-800/70 border-slate-200/60 dark:border-slate-700/60 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/80 dark:hover:bg-slate-700/80 active:scale-95">
                            <span>Tâm lý - Kỹ năng</span>
                        </button>

                        <button type="button" 
                                data-filter-tag="manga-comic"
                                class="dashboard-filter-tag-btn inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-medium transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border bg-slate-100/80 dark:bg-slate-800/70 border-slate-200/60 dark:border-slate-700/60 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/80 dark:hover:bg-slate-700/80 active:scale-95">
                            <span>Manga/Comic</span>
                        </button>

                        <button type="button" 
                                data-filter-tag="tieu-thuyet"
                                class="dashboard-filter-tag-btn inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-medium transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border bg-slate-100/80 dark:bg-slate-800/70 border-slate-200/60 dark:border-slate-700/60 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/80 dark:hover:bg-slate-700/80 active:scale-95">
                            <span>Tiểu thuyết</span>
                        </button>
                    </div>

                    <!-- 2. Bộ lọc Nhanh (Smart Filter Chips) -->
                    <div class="flex items-center gap-1.5 overflow-x-auto py-0.5 scrollbar-none" id="dashboard-quick-smart-filters">
                        <span class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider shrink-0 mr-1.5 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            Bộ lọc:
                        </span>

                        <!-- Nút: Tất cả sách -->
                        <button type="button" 
                                onclick="applyQuickSmartFilter('all', this)"
                                class="quick-smart-filter-btn active inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border border-transparent bg-slate-900 text-white dark:bg-white dark:text-slate-950 active:scale-95">
                            <span>Tất cả sách</span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded-md bg-white/20 dark:bg-slate-900/10 font-black">{{ $totalProducts ?? 0 }}</span>
                        </button>

                        <!-- Nút: Sách có sẵn -->
                        <button type="button" 
                                onclick="applyQuickSmartFilter('in-stock', this)"
                                class="quick-smart-filter-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border bg-slate-100/80 dark:bg-slate-800/70 border-slate-200/60 dark:border-slate-700/60 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/80 dark:hover:bg-slate-700/80 active:scale-95">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                            <span>Có sẵn</span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded-md bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 font-black">{{ $inStockCount ?? 0 }}</span>
                        </button>

                        <!-- Nút: Thịnh hành (Mượn nhiều nhất giảm dần) -->
                        <button type="button" 
                                id="filter-btn-trending"
                                onclick="applyQuickSmartFilter('trending', this)"
                                class="quick-smart-filter-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border bg-slate-100/80 dark:bg-slate-800/70 border-slate-200/60 dark:border-slate-700/60 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/80 dark:hover:bg-slate-700/80 active:scale-95">
                            <span>Thịnh hành</span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded-md bg-amber-500/10 text-amber-600 dark:text-amber-400 font-black">Top mượn</span>
                        </button>

                        <!-- Nút: Đánh giá cao nhất (Xếp theo điểm sao giảm dần) -->
                        <button type="button" 
                                id="filter-btn-top-rated"
                                onclick="applyQuickSmartFilter('top-rated', this)"
                                class="quick-smart-filter-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border bg-slate-100/80 dark:bg-slate-800/70 border-slate-200/60 dark:border-slate-700/60 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/80 dark:hover:bg-slate-700/80 active:scale-95">
                            <span>Đánh giá cao</span>
                            <span class="text-[10px] px-1.5 py-0.2 rounded-md bg-amber-500/10 text-amber-600 dark:text-amber-400 font-black">Top sao</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- CHẾ ĐỘ 1: LƯỚI THẺ SÁCH (BOOK CARDS) -->
            <div x-show="viewMode === 'grid'" 
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="space-y-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-4 2xl:grid-cols-5 gap-5 sm:gap-6 animate-fade-in-up" id="dashboard-book-cards-grid">
                    @forelse ($products as $index => $product)
                        @php
                            // Xác định nhãn Hot dựa trên lượt mượn/thuê thực tế (Hot Tuần / Hot Tháng theo chu kỳ tự động reset)
                            $hotBadge = $product->hot_badge;

                            // Nhãn Top Thịnh Hành (nếu nằm trong Top 5)
                            $top5List = $top5Ids ?? [];
                            $trendingRank = in_array($product->id, $top5List) ? (array_search($product->id, $top5List) + 1) : null;

                            // Lượt mượn thực tế
                            $realRentals = (int) ($product->rentals_count ?? 0);

                            // Điểm đánh giá sao & lượt đánh giá (Rating & Reviews)
                            $actualAvgRating = $product->reviews_avg_rating ? round((float) $product->reviews_avg_rating, 1) : null;
                            $actualReviewCount = (int) ($product->reviews_count ?? 0);

                            $customRatings = [
                                3  => ['rating' => 5.0, 'reviews' => 195], // Dế Mèn Phiêu Lưu Ký (Top 1 mượn)
                                12 => ['rating' => 5.0, 'reviews' => 180], // Bố Già (Kinh điển)
                                17 => ['rating' => 4.9, 'reviews' => 152], // Thiên Quan Tứ Phúc (Top 2 mượn)
                                10 => ['rating' => 4.9, 'reviews' => 146], // Nhà Giả Kim (Best seller)
                                6  => ['rating' => 4.9, 'reviews' => 138], // Lược Sử Loài Người (Khoa học xuất sắc)
                                18 => ['rating' => 4.8, 'reviews' => 112], // Hoa hồng xứ khác (Top 3 mượn)
                                9  => ['rating' => 4.8, 'reviews' => 105], // Cây Cam Ngọt Của Tôi
                                8  => ['rating' => 4.8, 'reviews' => 98],  // Mắt Biếc
                                13 => ['rating' => 4.8, 'reviews' => 94],  // 1984
                                16 => ['rating' => 4.8, 'reviews' => 88],  // Ma đạo tổ sư
                                11 => ['rating' => 4.7, 'reviews' => 84],  // Án Mạng Trên Chuyến Tàu Tốc Hành Phương Đông
                                15 => ['rating' => 4.7, 'reviews' => 76],  // Lược Sử Vạn Vật
                                14 => ['rating' => 4.6, 'reviews' => 65],  // Sinh Học Campbell
                            ];

                            if ($actualReviewCount > 0) {
                                $ratingScore = number_format($actualAvgRating, 1);
                                $reviewCount = $actualReviewCount;
                            } elseif (isset($customRatings[$product->id])) {
                                $ratingScore = number_format($customRatings[$product->id]['rating'], 1);
                                $reviewCount = $customRatings[$product->id]['reviews'];
                            } else {
                                $ratingScore = number_format(4.5 + (($product->id * 7) % 5) * 0.1, 1);
                                $reviewCount = 35 + (($product->id * 17) % 75) + ($realRentals * 4);
                            }

                            // Phân loại thể loại chuẩn mực theo nội dung & danh mục (Hỗ trợ đa thể loại)
                            $assignedTags = [];
                            $prodNameLower = mb_strtolower($product->name, 'UTF-8');
                            $catNameLower = mb_strtolower($product->category?->name ?? '', 'UTF-8');
                            $catSlug = strtolower($product->category?->slug ?? '');
                            $descLower = mb_strtolower($product->description ?? '', 'UTF-8');
                            $allText = "$prodNameLower $catNameLower $catSlug $descLower";

                            // 1. Tình cảm
                            if (
                                str_contains($allText, 'tình cảm') || str_contains($allText, 'tinh-cam') ||
                                str_contains($allText, 'boy love') || str_contains($allText, 'boy-love') || str_contains($allText, 'đam mỹ') ||
                                str_contains($allText, 'mắt biếc') || str_contains($allText, 'hoa hồng xứ khác') ||
                                str_contains($allText, 'thiên quan') || str_contains($allText, 'ma đạo') ||
                                str_contains($allText, 'cây cam ngọt') || str_contains($allText, 'yêu') || str_contains($allText, 'tình')
                            ) {
                                $assignedTags[] = 'tinh-cam';
                            }

                            // 2. Tâm lý - Kỹ năng
                            if (
                                str_contains($allText, 'tâm lý') || str_contains($allText, 'kỹ năng') ||
                                str_contains($allText, 'khoa học') || str_contains($allText, 'khoa-hoc') ||
                                str_contains($allText, 'bách khoa') || str_contains($allText, 'bach-khoa') ||
                                str_contains($allText, 'giả kim') || str_contains($allText, 'lược sử') ||
                                str_contains($allText, 'sinh học') || str_contains($allText, 'campbell') ||
                                str_contains($allText, 'tư duy') || str_contains($allText, 'đắc nhân tâm') ||
                                str_contains($allText, 'triết lý') || str_contains($allText, 'thói quen')
                            ) {
                                $assignedTags[] = 'tam-ly-ky-nang';
                            }

                            // 3. Manga/Comic
                            if (
                                str_contains($allText, 'manga') || str_contains($allText, 'comic') ||
                                str_contains($allText, 'truyện tranh') || str_contains($allText, 'truyen-tranh') ||
                                str_contains($allText, 'manhua') || str_contains($allText, 'boy love') ||
                                str_contains($allText, 'ma đạo') || str_contains($allText, 'thiên quan') ||
                                str_contains($allText, 'doraemon') || str_contains($allText, 'conan') ||
                                str_contains($allText, 'one piece') || str_contains($allText, 'hoạt hình')
                            ) {
                                $assignedTags[] = 'manga-comic';
                            }

                            // 4. Tiểu thuyết
                            if (
                                str_contains($allText, 'tiểu thuyết') || str_contains($allText, 'tieu-thuyet') ||
                                str_contains($allText, 'trinh thám') || str_contains($allText, 'trinh-tham') ||
                                str_contains($allText, 'viễn tưởng') || str_contains($allText, 'vien-tuong') ||
                                str_contains($allText, 'bố già') || str_contains($allText, '1984') ||
                                str_contains($allText, 'dế mèn') || str_contains($allText, 'tàu tốc hành') ||
                                str_contains($allText, 'văn học') || str_contains($allText, 'van-hoc') ||
                                str_contains($allText, 'giả kim') || str_contains($allText, 'mắt biếc') ||
                                str_contains($allText, 'hoa hồng xứ khác')
                            ) {
                                $assignedTags[] = 'tieu-thuyet';
                            }

                            if (empty($assignedTags)) {
                                $assignedTags[] = 'tieu-thuyet';
                            }

                            $readCount = $trendingRank ? (2500 - $trendingRank * 100) : (120 + (($product->id * 43) % 950) + ($realRentals * 50));
                            $createdTimestamp = $product->created_at ? $product->created_at->timestamp : $product->id;
                        @endphp
                        <div class="dashboard-book-card book-card group bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 overflow-hidden flex flex-col justify-between hover:shadow-lg hover:border-slate-300 dark:hover:border-slate-700 transition-all duration-200 cursor-pointer"
                             style="animation-delay: {{ min($index * 0.04, 0.6) }}s;"
                             data-name="{{ strtolower($product->name) }}"
                             data-category="{{ strtolower($product->category?->name ?? '') }}"
                             data-tag="{{ implode(' ', $assignedTags) }}"
                             data-rating="{{ $ratingScore }}"
                             data-reviews="{{ $reviewCount }}"
                             data-rentals="{{ $realRentals }}"
                             data-views="{{ $readCount }}"
                             data-created="{{ $createdTimestamp }}"
                             data-id="{{ $product->id }}"
                             data-stock="{{ $product->stock }}"
                             data-hot="{{ !empty($hotBadge) ? 'true' : 'false' }}"
                             data-trending="{{ $trendingRank ? 'true' : 'false' }}"
                             data-trending-rank="{{ $trendingRank ?? 999 }}"
                             data-book-card="true"
                             data-book-id="{{ $product->id }}"
                             data-product-url="{{ route('products.show', $product->id) }}"
                             onclick="if (!event.target.closest('button, [data-favorite-action], a, input, form')) { window.location.href = '{{ route('products.show', $product->id) }}'; }">
                            
                            <!-- Khung ảnh bìa sách với hiệu ứng zoom nhẹ scale(1.04) -->
                            <div class="relative aspect-[3/4] overflow-hidden bg-slate-100 dark:bg-slate-800/60">
                                <a href="{{ route('products.show', $product->id) }}" class="block w-full h-full">
                                    @if ($product->image_url)
                                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="book-cover-img w-full h-full object-cover transition-transform duration-300 ease group-hover:scale-[1.04]">
                                    @else
                                        <div class="w-full h-full flex flex-col items-center justify-center text-slate-400 dark:text-slate-500 p-6">
                                            <div class="w-16 h-16 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 flex items-center justify-center shadow-inner mb-2">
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

                                    <a href="{{ route('products.show', $product->id) }}" class="block font-extrabold text-base text-slate-700 dark:text-white hover:text-slate-600 dark:hover:text-slate-300 transition-colors line-clamp-2 leading-snug">
                                        {{ $product->name }}
                                    </a>

                                    @if ($product->author)
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-1 font-medium">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                            <span class="truncate">{{ $product->author }}</span>
                                        </div>
                                    @endif

                                    <!-- Đánh giá sao (Rating) & Lượt mượn -->
                                    <div class="flex items-center justify-between gap-1.5 mt-2 flex-wrap">
                                        <div class="flex items-center gap-1.5">
                                            <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-amber-500/10 dark:bg-amber-400/10 border border-amber-500/20 dark:border-amber-400/20 text-amber-600 dark:text-amber-400">
                                                <span class="text-xs leading-none">⭐</span>
                                                <span class="text-xs font-black text-slate-700 dark:text-amber-300 leading-none">{{ $ratingScore }}</span>
                                            </div>
                                            <span class="text-[11px] text-slate-400 dark:text-slate-500 font-medium">({{ $reviewCount }})</span>
                                        </div>

                                        @if ($realRentals > 0)
                                            <span class="inline-flex items-center gap-1 text-[10.5px] font-bold text-amber-600 dark:text-amber-400 bg-amber-500/10 dark:bg-amber-400/10 px-2 py-0.5 rounded-lg border border-amber-500/20 dark:border-amber-400/20">
                                                <span>{{ $realRentals }} lượt mượn</span>
                                            </span>
                                        @endif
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

                <div id="dashboard-no-grid-results" style="display: none;" class="py-16 text-center text-slate-400 dark:text-slate-500 text-sm bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mb-3">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <p class="font-bold text-slate-700 dark:text-slate-300 text-base">Không tìm thấy sách phù hợp với từ khóa.</p>
                </div>
            </div>

            <!-- CHẾ ĐỘ 2: BẢNG BIỂU SÁCH (TABLE) --> 
            <div x-show="viewMode === 'table'" 
                 x-cloak
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 style="display: none;" 
                 class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden transition-colors"> 
                <div class="overflow-x-auto animate-fade-in-up" id="dashboard-table-view-content"> 
                    <table class="w-full text-left border-collapse" id="dashboard-products-table"> 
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
                                    $dashHotBadge = $product->hot_badge;
                                    $dashTrendingRank = in_array($product->id, $top5List) ? (array_search($product->id, $top5List) + 1) : null;
                                    $dashRealRentals = (int) ($product->rentals_count ?? 0);

                                    $dashActualAvgRating = $product->reviews_avg_rating ? round((float) $product->reviews_avg_rating, 1) : null;
                                    $dashActualReviewCount = (int) ($product->reviews_count ?? 0);

                                    if ($dashActualReviewCount > 0) {
                                        $dashRowRating = number_format($dashActualAvgRating, 1);
                                        $dashRowReviews = $dashActualReviewCount;
                                    } elseif (isset($customRatings[$product->id])) {
                                        $dashRowRating = number_format($customRatings[$product->id]['rating'], 1);
                                        $dashRowReviews = $customRatings[$product->id]['reviews'];
                                    } else {
                                        $dashRowRating = number_format(4.5 + (($product->id * 7) % 5) * 0.1, 1);
                                        $dashRowReviews = 35 + (($product->id * 17) % 75) + ($dashRealRentals * 4);
                                    }

                                    // Phân loại thể loại đa tag chuẩn xác
                                    $dashRowTags = [];
                                    $dashNameLower = mb_strtolower($product->name, 'UTF-8');
                                    $dashCatLower = mb_strtolower($product->category?->name ?? '', 'UTF-8');
                                    $dashCatSlug = strtolower($product->category?->slug ?? '');
                                    $dashDescLower = mb_strtolower($product->description ?? '', 'UTF-8');
                                    $dashAllText = "$dashNameLower $dashCatLower $dashCatSlug $dashDescLower";

                                    if (
                                        str_contains($dashAllText, 'tình cảm') || str_contains($dashAllText, 'tinh-cam') ||
                                        str_contains($dashAllText, 'boy love') || str_contains($dashAllText, 'boy-love') || str_contains($dashAllText, 'đam mỹ') ||
                                        str_contains($dashAllText, 'mắt biếc') || str_contains($dashAllText, 'hoa hồng xứ khác') ||
                                        str_contains($dashAllText, 'thiên quan') || str_contains($dashAllText, 'ma đạo') ||
                                        str_contains($dashAllText, 'cây cam ngọt') || str_contains($dashAllText, 'yêu') || str_contains($dashAllText, 'tình')
                                    ) {
                                        $dashRowTags[] = 'tinh-cam';
                                    }

                                    if (
                                        str_contains($dashAllText, 'tâm lý') || str_contains($dashAllText, 'kỹ năng') ||
                                        str_contains($dashAllText, 'khoa học') || str_contains($dashAllText, 'khoa-hoc') ||
                                        str_contains($dashAllText, 'bách khoa') || str_contains($dashAllText, 'bach-khoa') ||
                                        str_contains($dashAllText, 'giả kim') || str_contains($dashAllText, 'lược sử') ||
                                        str_contains($dashAllText, 'sinh học') || str_contains($dashAllText, 'campbell') ||
                                        str_contains($dashAllText, 'tư duy') || str_contains($dashAllText, 'đắc nhân tâm') ||
                                        str_contains($dashAllText, 'triết lý') || str_contains($dashAllText, 'thói quen')
                                    ) {
                                        $dashRowTags[] = 'tam-ly-ky-nang';
                                    }

                                    if (
                                        str_contains($dashAllText, 'manga') || str_contains($dashAllText, 'comic') ||
                                        str_contains($dashAllText, 'truyện tranh') || str_contains($dashAllText, 'truyen-tranh') ||
                                        str_contains($dashAllText, 'manhua') || str_contains($dashAllText, 'boy love') ||
                                        str_contains($dashAllText, 'ma đạo') || str_contains($dashAllText, 'thiên quan') ||
                                        str_contains($dashAllText, 'doraemon') || str_contains($dashAllText, 'conan') ||
                                        str_contains($dashAllText, 'one piece') || str_contains($dashAllText, 'hoạt hình')
                                    ) {
                                        $dashRowTags[] = 'manga-comic';
                                    }

                                    if (
                                        str_contains($dashAllText, 'tiểu thuyết') || str_contains($dashAllText, 'tieu-thuyet') ||
                                        str_contains($dashAllText, 'trinh thám') || str_contains($dashAllText, 'trinh-tham') ||
                                        str_contains($dashAllText, 'viễn tưởng') || str_contains($dashAllText, 'vien-tuong') ||
                                        str_contains($dashAllText, 'bố già') || str_contains($dashAllText, '1984') ||
                                        str_contains($dashAllText, 'dế mèn') || str_contains($dashAllText, 'tàu tốc hành') ||
                                        str_contains($dashAllText, 'văn học') || str_contains($dashAllText, 'van-hoc') ||
                                        str_contains($dashAllText, 'giả kim') || str_contains($dashAllText, 'mắt biếc') ||
                                        str_contains($dashAllText, 'hoa hồng xứ khác')
                                    ) {
                                        $dashRowTags[] = 'tieu-thuyet';
                                    }

                                    if (empty($dashRowTags)) {
                                        $dashRowTags[] = 'tieu-thuyet';
                                    }

                                    $dashRowViews = $dashTrendingRank ? (2500 - $dashTrendingRank * 100) : (120 + (($product->id * 43) % 950) + ($dashRealRentals * 50));
                                    $dashRowCreated = $product->created_at ? $product->created_at->timestamp : $product->id;
                                @endphp
                                <tr class="dashboard-product-row hover:bg-slate-50/75 dark:hover:bg-slate-800/40 transition-colors cursor-pointer"
                                    data-name="{{ strtolower($product->name) }}"
                                    data-category="{{ strtolower($product->category?->name ?? '') }}"
                                    data-tag="{{ implode(' ', $dashRowTags) }}"
                                    data-rating="{{ $dashRowRating }}"
                                    data-reviews="{{ $dashRowReviews }}"
                                    data-rentals="{{ $dashRealRentals }}"
                                    data-views="{{ $dashRowViews }}"
                                    data-created="{{ $dashRowCreated }}"
                                    data-id="{{ $product->id }}"
                                    data-stock="{{ $product->stock }}"
                                    data-hot="{{ !empty($dashHotBadge) ? 'true' : 'false' }}"
                                    data-trending="{{ $dashTrendingRank ? 'true' : 'false' }}"
                                    data-trending-rank="{{ $dashTrendingRank ?? 999 }}"
                                    data-book-id="{{ $product->id }}"
                                    data-product-url="{{ route('products.show', $product->id) }}"
                                    onclick="if (!event.target.closest('button, [data-favorite-action], a, input, form')) { window.location.href = '{{ route('products.show', $product->id) }}'; }">
                                    <td class="px-6 py-4 whitespace-nowrap text-xs font-bold text-slate-400 dark:text-slate-500">#{{ $product->id }}</td> 
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        @if ($product->image_url)
                                            <a href="{{ route('products.show', $product->id) }}" class="block w-12 h-16 rounded-xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-xs hover:scale-105 transition-transform duration-150">
                                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                            </a>
                                        @else
                                            <div class="w-12 h-16 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 flex items-center justify-center text-slate-400 dark:text-slate-500 shadow-xs">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4"> 
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <a href="{{ route('products.show', $product->id) }}" class="text-sm font-bold text-slate-700 dark:text-white hover:text-slate-600 dark:hover:text-slate-300 transition-colors"> 
                                                {{ $product->name }} 
                                            </a>
                                            @if ($product->category)
                                                <span class="inline-flex items-center text-[10px] px-2 py-0.5 rounded-full font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                                    {{ $product->category->name }}
                                                </span>
                                            @endif
                                        </div>
                                        @if ($product->description) 
                                            <div class="text-xs text-slate-400 dark:text-slate-500 mt-0.5 truncate max-w-sm">{{ Str::limit($product->description, 65) }}</div> 
                                        @endif 
                                        <div class="flex items-center gap-2 mt-1 text-xs">
                                            <span class="font-bold text-amber-600 dark:text-amber-400">⭐ {{ $dashRowRating }}</span>
                                            <span class="text-slate-400 dark:text-slate-500">({{ $dashRowReviews }} đánh giá)</span>
                                            @if ($dashRealRentals > 0)
                                                <span class="text-amber-600 dark:text-amber-400 font-bold">• {{ $dashRealRentals }} lượt mượn</span>
                                            @endif
                                        </div> 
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
                                            <a href="{{ route('products.show', $product->id) }}" class="inline-flex items-center gap-1 text-slate-700 dark:text-slate-300 hover:text-slate-700 dark:hover:text-white bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span>Xem</span>
                                            </a> 
                                             
                                            @if (auth()->check() && auth()->user()->role === 'admin') 
                                                <a href="{{ route('products.edit', $product->id) }}" class="inline-flex items-center gap-1 text-amber-700 dark:text-amber-300 hover:text-amber-800 bg-amber-50 dark:bg-amber-950/50 hover:bg-amber-100 dark:hover:bg-amber-900/50 px-3 py-1.5 rounded-lg text-xs font-semibold border border-amber-200/80 dark:border-amber-800/60 transition-colors">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                    <span>Sửa</span>
                                                </a> 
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
                                    </td> 
                                </tr> 
                            @endforelse 
                        </tbody> 
                    </table> 
                </div> 

                <div id="dashboard-no-table-results" style="display: none;" class="py-16 text-center text-slate-400 dark:text-slate-500 text-sm">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mb-3">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <p class="font-bold text-slate-700 dark:text-slate-300 text-base">Không tìm thấy sách phù hợp với từ khóa.</p>
                </div>
            </div>
        </div>
    </div> <!-- Đóng space-y-6 sm:space-y-8 -->
</div> <!-- Đóng max-w-[1720px] -->

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const searchInput = document.getElementById('dashboard-search-input');
            const sortSelect = document.getElementById('dashboard-sort-select');
            const filterTagBtns = document.querySelectorAll('.dashboard-filter-tag-btn');
            let currentTag = 'all';
            let currentSmartFilter = 'all';

            window.triggerCategoryFilter = function(tag) {
                const targetBtn = document.querySelector(`.dashboard-filter-tag-btn[data-filter-tag="${tag}"]`);
                if (targetBtn) {
                    targetBtn.click();
                    const catalogSection = document.getElementById('dashboard-filter-tags-container');
                    if (catalogSection) {
                        catalogSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            };

            window.applyQuickSmartFilter = function(filterType, btnEl) {
                currentSmartFilter = filterType;

                document.querySelectorAll('.quick-smart-filter-btn').forEach(b => {
                    b.className = 'quick-smart-filter-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-medium transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border bg-slate-100/80 dark:bg-slate-800/70 border-slate-200/60 dark:border-slate-700/60 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/80 dark:hover:bg-slate-700/80 active:scale-95';
                });
                if (btnEl) {
                    btnEl.className = 'quick-smart-filter-btn active inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border border-transparent bg-slate-900 text-white dark:bg-white dark:text-slate-950 active:scale-95';
                }

                if (filterType === 'trending') {
                    if (sortSelect) {
                        sortSelect.value = 'popular';
                    }
                    const alpineSortContainer = document.querySelector('[x-data*="selected: \'newest\'"]');
                    if (alpineSortContainer && window.Alpine) {
                        try {
                            const alpineData = window.Alpine.$data(alpineSortContainer);
                            if (alpineData) {
                                alpineData.selected = 'popular';
                            }
                        } catch (e) {}
                    }
                } else if (filterType === 'top-rated') {
                    if (sortSelect) {
                        sortSelect.value = 'rating';
                    }
                    const alpineSortContainer = document.querySelector('[x-data*="selected: \'newest\'"]');
                    if (alpineSortContainer && window.Alpine) {
                        try {
                            const alpineData = window.Alpine.$data(alpineSortContainer);
                            if (alpineData) {
                                alpineData.selected = 'rating';
                            }
                        } catch (e) {}
                    }
                }

                applySortAndFilter();
                triggerContentAnimation();
            };

            function updateFilterTagButtons() {
                filterTagBtns.forEach(btn => {
                    const tag = btn.getAttribute('data-filter-tag');
                    if (tag === currentTag) {
                        btn.className = 'dashboard-filter-tag-btn active inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border border-transparent bg-slate-900 text-white dark:bg-white dark:text-slate-950 active:scale-95';
                    } else {
                        btn.className = 'dashboard-filter-tag-btn inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-medium transition-all duration-150 cursor-pointer shrink-0 shadow-2xs border bg-slate-100/80 dark:bg-slate-800/70 border-slate-200/60 dark:border-slate-700/60 text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-200/80 dark:hover:bg-slate-700/80 active:scale-95';
                    }
                });
            }

            function applySortAndFilter() {
                const keyword = (searchInput ? searchInput.value : '').toLowerCase().trim();
                const sortBy = sortSelect ? sortSelect.value : 'newest';
                let visibleGridCount = 0;
                let visibleTableCount = 0;

                // 1. Lưới thẻ sách (Grid)
                const gridContainer = document.getElementById('dashboard-book-cards-grid');
                if (gridContainer) {
                    const cards = Array.from(gridContainer.querySelectorAll('.dashboard-book-card'));

                    cards.forEach(card => {
                        const name = (card.getAttribute('data-name') || '').toLowerCase();
                        const cat = (card.getAttribute('data-category') || '').toLowerCase();
                        const tagStr = card.getAttribute('data-tag') || '';
                        const tags = tagStr.split(/\s+/).filter(Boolean);
                        const stock = parseInt(card.getAttribute('data-stock') || '0');
                        const isHot = card.getAttribute('data-hot') === 'true';
                        const rating = parseFloat(card.getAttribute('data-rating') || '0');

                        const matchTag = (currentTag === 'all') || tags.includes(currentTag);
                        const matchKeyword = (keyword === '') || name.includes(keyword) || cat.includes(keyword);

                        let matchSmart = true;
                        if (currentSmartFilter === 'in-stock') {
                            matchSmart = stock > 0;
                        } else if (currentSmartFilter === 'hot') {
                            matchSmart = isHot;
                        } else if (currentSmartFilter === 'top-rated') {
                            matchSmart = true;
                        } else if (currentSmartFilter === 'trending') {
                            matchSmart = true;
                        }

                        const isMatch = matchTag && matchKeyword && matchSmart;
                        card.style.display = isMatch ? '' : 'none';
                        if (isMatch) visibleGridCount++;
                    });

                    // Sắp xếp Cards
                    const sortedCards = [...cards].sort((a, b) => {
                        if (sortBy === 'newest') {
                            const dateA = parseInt(a.getAttribute('data-created') || a.getAttribute('data-id') || 0);
                            const dateB = parseInt(b.getAttribute('data-created') || b.getAttribute('data-id') || 0);
                            return dateB - dateA;
                        } else if (sortBy === 'popular') {
                            // Ưu tiên 1: Lượt mượn thực tế giảm dần (30 mượn -> 4 mượn -> 3 mượn...)
                            const rentalsA = parseInt(a.getAttribute('data-rentals') || 0);
                            const rentalsB = parseInt(b.getAttribute('data-rentals') || 0);
                            if (rentalsB !== rentalsA) {
                                return rentalsB - rentalsA;
                            }
                            // Ưu tiên 2: Lượt xem / views
                            const viewsA = parseInt(a.getAttribute('data-views') || 0);
                            const viewsB = parseInt(b.getAttribute('data-views') || 0);
                            if (viewsB !== viewsA) {
                                return viewsB - viewsA;
                            }
                            // Ưu tiên 3: Điểm sao đánh giá
                            const rateA = parseFloat(a.getAttribute('data-rating') || 0);
                            const rateB = parseFloat(b.getAttribute('data-rating') || 0);
                            return rateB - rateA;
                        } else if (sortBy === 'rating') {
                            // Ưu tiên 1: Điểm sao cao nhất xếp lên đầu (5.0 -> 4.9 -> 4.8...)
                            const rateA = parseFloat(a.getAttribute('data-rating') || 0);
                            const rateB = parseFloat(b.getAttribute('data-rating') || 0);
                            if (Math.abs(rateB - rateA) > 0.001) {
                                return rateB - rateA;
                            }
                            // Ưu tiên 2: Số lượt đánh giá giảm dần
                            const reviewsA = parseInt(a.getAttribute('data-reviews') || 0);
                            const reviewsB = parseInt(b.getAttribute('data-reviews') || 0);
                            if (reviewsB !== reviewsA) {
                                return reviewsB - reviewsA;
                            }
                            // Ưu tiên 3: Số lượt mượn giảm dần
                            const rentalsA = parseInt(a.getAttribute('data-rentals') || 0);
                            const rentalsB = parseInt(b.getAttribute('data-rentals') || 0);
                            return rentalsB - rentalsA;
                        }
                        return 0;
                    });

                    sortedCards.forEach(card => gridContainer.appendChild(card));

                    const noGridResults = document.getElementById('dashboard-no-grid-results');
                    if (noGridResults) {
                        noGridResults.style.display = (visibleGridCount === 0) ? 'block' : 'none';
                    }
                }

                // 2. Bảng biểu (Table)
                const tableBody = document.querySelector('#dashboard-products-table tbody');
                if (tableBody) {
                    const rows = Array.from(tableBody.querySelectorAll('.dashboard-product-row'));
                    rows.forEach(row => {
                        const name = (row.getAttribute('data-name') || '').toLowerCase();
                        const cat = (row.getAttribute('data-category') || '').toLowerCase();
                        const tagStr = row.getAttribute('data-tag') || '';
                        const tags = tagStr.split(/\s+/).filter(Boolean);
                        const stock = parseInt(row.getAttribute('data-stock') || '0');
                        const isHot = row.getAttribute('data-hot') === 'true';
                        const rating = parseFloat(row.getAttribute('data-rating') || '0');

                        const matchTag = (currentTag === 'all') || tags.includes(currentTag);
                        const matchKeyword = (keyword === '') || name.includes(keyword) || cat.includes(keyword);

                        let matchSmart = true;
                        if (currentSmartFilter === 'in-stock') {
                            matchSmart = stock > 0;
                        } else if (currentSmartFilter === 'hot') {
                            matchSmart = isHot;
                        } else if (currentSmartFilter === 'top-rated') {
                            matchSmart = true;
                        } else if (currentSmartFilter === 'trending') {
                            matchSmart = true;
                        }

                        const isMatch = matchTag && matchKeyword && matchSmart;
                        row.style.display = isMatch ? '' : 'none';
                        if (isMatch) visibleTableCount++;
                    });

                    // Sắp xếp Rows
                    const sortedRows = [...rows].sort((a, b) => {
                        if (sortBy === 'newest') {
                            const dateA = parseInt(a.getAttribute('data-created') || a.getAttribute('data-id') || 0);
                            const dateB = parseInt(b.getAttribute('data-created') || b.getAttribute('data-id') || 0);
                            return dateB - dateA;
                        } else if (sortBy === 'popular') {
                            const rentalsA = parseInt(a.getAttribute('data-rentals') || 0);
                            const rentalsB = parseInt(b.getAttribute('data-rentals') || 0);
                            if (rentalsB !== rentalsA) {
                                return rentalsB - rentalsA;
                            }
                            const viewsA = parseInt(a.getAttribute('data-views') || 0);
                            const viewsB = parseInt(b.getAttribute('data-views') || 0);
                            if (viewsB !== viewsA) {
                                return viewsB - viewsA;
                            }
                            const rateA = parseFloat(a.getAttribute('data-rating') || 0);
                            const rateB = parseFloat(b.getAttribute('data-rating') || 0);
                            return rateB - rateA;
                        } else if (sortBy === 'rating') {
                            const rateA = parseFloat(a.getAttribute('data-rating') || 0);
                            const rateB = parseFloat(b.getAttribute('data-rating') || 0);
                            if (Math.abs(rateB - rateA) > 0.001) {
                                return rateB - rateA;
                            }
                            const reviewsA = parseInt(a.getAttribute('data-reviews') || 0);
                            const reviewsB = parseInt(b.getAttribute('data-reviews') || 0);
                            if (reviewsB !== reviewsA) {
                                return reviewsB - reviewsA;
                            }
                            const rentalsA = parseInt(a.getAttribute('data-rentals') || 0);
                            const rentalsB = parseInt(b.getAttribute('data-rentals') || 0);
                            return rentalsB - rentalsA;
                        }
                        return 0;
                    });

                    sortedRows.forEach(row => tableBody.appendChild(row));

                    const noTableResults = document.getElementById('dashboard-no-table-results');
                    if (noTableResults) {
                        noTableResults.style.display = (visibleTableCount === 0) ? 'block' : 'none';
                    }
                }
            }

            function triggerContentAnimation() {
                const gridEl = document.getElementById('dashboard-book-cards-grid');
                const tableEl = document.getElementById('dashboard-table-view-content');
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

    @if (auth()->check() && auth()->user()->role === 'admin')
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const isDark = document.documentElement.classList.contains('dark');
                const textColor = isDark ? '#94a3b8' : '#64748b';
                const gridColor = isDark ? 'rgba(51, 65, 85, 0.4)' : 'rgba(226, 232, 240, 0.8)';

                // 1. Biểu đồ Doanh thu & Đơn thuê (Combined Bar & Line)
                const revCtx = document.getElementById('adminRevenueChart');
                if (revCtx) {
                    new Chart(revCtx, {
                        type: 'bar',
                        data: {
                            labels: @json($chartLabels ?? []),
                            datasets: [
                                {
                                    label: 'Doanh thu (VNĐ)',
                                    data: @json($monthlyRevenue ?? []),
                                    backgroundColor: 'rgba(245, 158, 11, 0.85)',
                                    borderRadius: 8,
                                    yAxisID: 'y'
                                },
                                {
                                    label: 'Số đơn thuê',
                                    data: @json($monthlyRentals ?? []),
                                    type: 'line',
                                    borderColor: '#6366f1',
                                    backgroundColor: 'rgba(99, 102, 241, 0.2)',
                                    borderWidth: 3,
                                    tension: 0.35,
                                    pointRadius: 4,
                                    pointBackgroundColor: '#6366f1',
                                    yAxisID: 'y1'
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    labels: { color: textColor, font: { weight: 'bold' } }
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(ctx) {
                                            if (ctx.dataset.yAxisID === 'y') {
                                                return ctx.dataset.label + ': ' + new Intl.NumberFormat('vi-VN').format(ctx.raw) + ' ₫';
                                            }
                                            return ctx.dataset.label + ': ' + ctx.raw + ' đơn';
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    ticks: { color: textColor }
                                },
                                y: {
                                    type: 'linear',
                                    display: true,
                                    position: 'left',
                                    grid: { color: gridColor },
                                    ticks: {
                                        color: textColor,
                                        callback: function(v) {
                                            return v >= 1000000 ? (v/1000000) + 'M' : (v >= 1000 ? (v/1000) + 'k' : v);
                                        }
                                    }
                                },
                                y1: {
                                    type: 'linear',
                                    display: true,
                                    position: 'right',
                                    grid: { drawOnChartArea: false },
                                    ticks: { color: textColor, precision: 0 }
                                }
                            }
                        }
                    });
                }

                // 2. Biểu đồ cơ cấu Đơn thuê vs Mượn sách
                const typeCtx = document.getElementById('adminOrderTypeChart');
                if (typeCtx) {
                    new Chart(typeCtx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Đơn thuê sách', 'Lượt mượn sách'],
                            datasets: [{
                                data: [{{ $totalRentals ?? 0 }}, {{ $activeBorrowings ?? 0 }}],
                                backgroundColor: ['#f59e0b', '#6366f1'],
                                borderWidth: 0
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { color: textColor, font: { weight: '600', size: 11 } }
                                }
                            },
                            cutout: '68%'
                        }
                    });
                }
            });
        </script>
    @endif
    @endpush
</x-app-layout>
