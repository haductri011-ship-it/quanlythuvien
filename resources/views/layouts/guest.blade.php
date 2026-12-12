<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }} - THƯ VIỆN GENZ</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

        <!-- Tự động phát hiện và áp dụng Dark Mode theo hệ thống -->
        <script>
            // Ngăn trình duyệt tự ý khôi phục vị trí cuộn cũ khi tải lại trang (reload)
            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }
            window.scrollTo(0, 0);
            if (document.documentElement) document.documentElement.scrollTop = 0;
            if (document.body) document.body.scrollTop = 0;

            (function() {
                const scrollToTop = function() {
                    window.scrollTo(0, 0);
                    if (document.documentElement) document.documentElement.scrollTop = 0;
                    if (document.body) document.body.scrollTop = 0;
                };

                window.addEventListener('beforeunload', scrollToTop);
                window.addEventListener('pageshow', scrollToTop);
                document.addEventListener('DOMContentLoaded', scrollToTop);
                window.addEventListener('load', function() {
                    scrollToTop();
                    setTimeout(scrollToTop, 20);
                });
            })();

            (function() {
                const storedTheme = localStorage.getItem('theme');
                const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                if (storedTheme === 'dark' || (!storedTheme && systemDark) || (storedTheme === 'system' && systemDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }

                // Phát hiện và kích hoạt hiệu ứng Zoom-In & Fade-In sau khi Đăng xuất
                try {
                    if (sessionStorage.getItem('just_logged_out') === '1') {
                        sessionStorage.removeItem('just_logged_out');
                        document.documentElement.classList.add('guest-page-zoom-in');
                    }
                } catch (e) {}

                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
                    const currentTheme = localStorage.getItem('theme');
                    if (!currentTheme || currentTheme === 'system') {
                        if (e.matches) {
                            document.documentElement.classList.add('dark');
                        } else {
                            document.documentElement.classList.remove('dark');
                        }
                    }
                });

                // Ghi nhớ trang trước đó khi bước vào luồng Auth (nếu đến từ trang nội bộ không phải Auth)
                try {
                    const ref = document.referrer;
                    if (ref && ref.startsWith(window.location.origin)) {
                        const path = new URL(ref).pathname;
                        if (!path.includes('/login') && !path.includes('/register') && !path.includes('/forgot-password') && !path.includes('/reset-password')) {
                            sessionStorage.setItem('auth_origin_url', ref);
                        }
                    }
                } catch (e) {}

                // Hàm quay lại trang trước đó linh hoạt
                window.handleAuthBack = function(e) {
                    if (e && e.preventDefault) e.preventDefault();

                    // 1. Nếu có query param redirect trên URL (ví dụ từ Mượn sách, Thuê sách, Xem chi tiết)
                    try {
                        const urlParams = new URLSearchParams(window.location.search);
                        const redirectParam = urlParams.get('redirect');
                        if (redirectParam && !redirectParam.includes('/login') && !redirectParam.includes('/register')) {
                            window.location.href = redirectParam;
                            return;
                        }
                    } catch (e) {}

                    // 2. Nếu document.referrer hợp lệ và khác trang auth
                    try {
                        const ref = document.referrer;
                        if (ref && ref.startsWith(window.location.origin)) {
                            const refPath = (new URL(ref).pathname.replace(/\/+$/, '') || '/').toLowerCase();
                            if (!refPath.includes('/login') && !refPath.includes('/register')) {
                                if (refPath === '/' || refPath === '/dashboard' || refPath === '/index.php') {
                                    window.location.href = '{{ route('dashboard') }}';
                                    return;
                                }
                                if (window.history.length > 1) {
                                    window.history.back();
                                    return;
                                }
                                window.location.href = ref;
                                return;
                            }
                        }
                    } catch (e) {}

                    // 3. Nếu form submit lỗi làm đổi referrer thành /login, dùng URL gốc đã lưu trong sessionStorage
                    try {
                        const savedOrigin = sessionStorage.getItem('auth_origin_url');
                        if (savedOrigin && savedOrigin.startsWith(window.location.origin)) {
                            const originPath = new URL(savedOrigin).pathname;
                            if (!originPath.includes('/login') && !originPath.includes('/register')) {
                                sessionStorage.removeItem('auth_origin_url');
                                window.location.href = savedOrigin;
                                return;
                            }
                        }
                    } catch (e) {}

                    // 4. Nếu có lịch sử duyệt web
                    if (window.history.length > 1) {
                        window.history.back();
                        return;
                    }

                    // 5. Dự phòng mặc định: quay về trang chủ
                    window.location.href = '{{ route('dashboard') }}';
                };
            })();
        </script>

        <!-- Animation chạy trang Đăng nhập / Đăng ký từ dưới lên mượt mà -->
        <style>
            @keyframes authPageSlideUp {
                0% {
                    opacity: 0;
                    transform: translateY(60px);
                }
                100% {
                    opacity: 1;
                    transform: none;
                }
            }

            @keyframes authCardEntrance {
                0% {
                    opacity: 0;
                    transform: translateY(28px) scale(0.98);
                }
                100% {
                    opacity: 1;
                    transform: none;
                }
            }

            .auth-page-slide-up {
                animation: authPageSlideUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) both;
                will-change: transform, opacity;
            }

            .auth-card-slide-up {
                animation: authCardEntrance 0.58s cubic-bezier(0.16, 1, 0.3, 1) 0.05s both;
                will-change: transform, opacity;
            }

            @media (prefers-reduced-motion: reduce) {
                .auth-page-slide-up,
                .auth-card-slide-up {
                    animation: none !important;
                    transform: none !important;
                    opacity: 1 !important;
                }
            }
        </style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full font-sans text-slate-800 dark:text-slate-100 antialiased transition-colors duration-200 overflow-x-hidden lg:overflow-hidden bg-[#F8FAFC] dark:bg-slate-950"
          x-data="{
              darkMode: document.documentElement.classList.contains('dark'),
              toggleTheme() {
                  if (window.toggleThemeMode) {
                      window.toggleThemeMode((newDarkState) => {
                          this.darkMode = newDarkState;
                      });
                  } else {
                      this.darkMode = !this.darkMode;
                      if (this.darkMode) {
                          document.documentElement.classList.add('dark');
                          localStorage.setItem('theme', 'dark');
                      } else {
                          document.documentElement.classList.remove('dark');
                          localStorage.setItem('theme', 'light');
                      }
                  }
              }
          }"
          x-init="window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => { if (!localStorage.getItem('theme')) darkMode = e.matches; })">
        
        @php
            try {
                $showcaseBooks = \App\Models\Product::whereNotNull('image')
                    ->whereIn('name', ['Mắt Biếc', 'Lược Sử Loài Người (Sapiens)', 'Cây Cam Ngọt Của Tôi', 'Nhà Giả Kim'])
                    ->get();
            } catch (\Throwable $e) {
                $showcaseBooks = collect();
            }

            $defaultBooks = [
                [
                    'name' => 'Mắt Biếc',
                    'author' => 'Nguyễn Nhật Ánh',
                    'image_url' => asset('storage/products/wpMbKEFVRgXDUsrddNwpVceoWAdfh1fZIPEBdklc.webp'),
                    'badge' => 'Hot Tuần',
                    'rating' => '4.9',
                    'readers' => '1.4k lượt đọc',
                    'badge_color' => 'bg-amber-500/15 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300 border-amber-500/30',
                ],
                [
                    'name' => 'Lược Sử Loài Người (Sapiens)',
                    'author' => 'Yuval Noah Harari',
                    'image_url' => asset('storage/products/vDfj8x5oQ7lDXeUh5AWqgghQretX2okASkF4FJCm.webp'),
                    'badge' => 'Hot Tháng',
                    'rating' => '5.0',
                    'readers' => '2.8k lượt đọc',
                    'badge_color' => 'bg-indigo-500/15 text-indigo-800 dark:bg-indigo-500/20 dark:text-indigo-300 border-indigo-500/30',
                ],
                [
                    'name' => 'Cây Cam Ngọt Của Tôi',
                    'author' => 'José Mauro',
                    'image_url' => asset('storage/products/zIkCHwgLV80CY9mGFNUlPglD0cxyvJc0Rg4DSXRH.webp'),
                    'badge' => 'Bán Chạy',
                    'rating' => '4.8',
                    'readers' => '1.9k lượt đọc',
                    'badge_color' => 'bg-emerald-500/15 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300 border-emerald-500/30',
                ],
                [
                    'name' => 'Nhà Giả Kim',
                    'author' => 'Paulo Coelho',
                    'image_url' => asset('storage/products/v1wUABmObEhwfeoG79KCi0b94LjMLrnTDUcX57QJ.webp'),
                    'badge' => 'Đề Xuất',
                    'rating' => '4.9',
                    'readers' => '3.2k lượt đọc',
                    'badge_color' => 'bg-rose-500/15 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300 border-rose-500/30',
                ],
            ];

            $finalShowcase = [];
            foreach ($defaultBooks as $def) {
                $found = $showcaseBooks->firstWhere('name', $def['name']);
                if ($found) {
                    $def['image_url'] = $found->image_url ?? $def['image_url'];
                    $def['author'] = $found->author ?: $def['author'];
                }
                $finalShowcase[] = $def;
            }
        @endphp

        <!-- BỐ CỤC CHIA ĐÔI MÀN HÌNH (SPLIT-SCREEN LAYOUT) - Hiệu ứng trượt từ dưới lên (Slide-Up) -->
        <div class="auth-page-slide-up min-h-screen lg:h-screen w-screen overflow-x-hidden lg:overflow-hidden flex flex-col lg:flex-row relative selection:bg-amber-500 selection:text-slate-950">
            
            <!-- ============================================================ -->
            <!-- CỘT BÊN TRÁI: BRANDING & SÁCH NỔI BẬT (Đồng bộ Light & Dark Mode) -->
            <!-- ============================================================ -->
            <div class="hidden lg:flex lg:w-[54%] xl:w-[56%] h-full relative overflow-hidden flex-col justify-between p-8 xl:p-12 bg-gradient-to-br from-slate-50 via-amber-50/40 to-slate-100 dark:from-slate-950 dark:via-slate-900 dark:to-amber-950/40 text-slate-800 dark:text-white select-none border-r border-slate-200/90 dark:border-slate-800/80 shrink-0 transition-colors duration-200">
                
                <!-- MẢNG PHÁT SÁNG MỜ (BLUR GRADIENT GLOW) TÔNG CAM / XANH Ở CÁC GÓC PHÍA SAU -->
                <!-- 1. Góc trên - bên trái: Mảng phát sáng mờ tông Cam Hổ Phách -->
                <div class="absolute -top-36 -left-36 w-[500px] h-[500px] bg-gradient-to-br from-amber-500/20 via-orange-500/15 to-transparent dark:from-amber-500/25 dark:via-orange-500/20 rounded-full blur-[100px] pointer-events-none animate-pulse" style="animation-duration: 8s;"></div>
                
                <!-- 2. Góc dưới - bên trái: Mảng phát sáng mờ tông Xanh Cyan / Lam -->
                <div class="absolute -bottom-36 -left-36 w-[520px] h-[520px] bg-gradient-to-tr from-cyan-500/20 via-blue-600/15 to-transparent dark:from-cyan-500/25 dark:via-blue-600/20 rounded-full blur-[100px] pointer-events-none animate-pulse" style="animation-duration: 11s;"></div>
                
                <!-- 3. Góc dưới - bên phải: Mảng phát sáng mờ tông Xanh Indigo / Tím điện tử -->
                <div class="absolute -bottom-36 -right-36 w-[450px] h-[450px] bg-gradient-to-tl from-indigo-500/20 via-sky-500/15 to-transparent dark:from-indigo-600/25 dark:via-sky-500/15 rounded-full blur-[100px] pointer-events-none animate-pulse" style="animation-duration: 9s;"></div>
                
                <!-- 4. Tâm giữa: Ánh sáng hòa sắc Cam & Xanh -->
                <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] bg-gradient-to-tr from-amber-500/10 via-cyan-500/5 to-indigo-500/10 rounded-full blur-[120px] pointer-events-none"></div>

                <!-- Họa tiết dot grid mờ sang trọng -->
                <div class="absolute inset-0 bg-[radial-gradient(#94a3b8_1px,transparent_1px)] dark:bg-[radial-gradient(#475569_1px,transparent_1px)] opacity-40 dark:opacity-25 pointer-events-none"></div>

                <!-- 1. Header Nhận Diện Thương Hiệu bên trái (Đồng bộ chuẩn 100% với giao diện bên trong web) -->
                <div class="relative z-10 flex items-center justify-between">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group shrink-0 text-slate-800 dark:text-white transition-colors duration-200">
                        <x-library-logo class="h-8 sm:h-9 w-auto text-slate-800 dark:text-white group-hover:scale-105 transition-all duration-200 shrink-0" />
                        <div class="flex flex-col border-l-2 border-slate-300 dark:border-slate-700 pl-2.5 shrink-0 text-left">
                            <span class="font-extrabold text-sm sm:text-base tracking-tight text-slate-800 dark:text-white uppercase leading-none">THƯ VIỆN GENZ</span>
                            <span class="text-[9px] sm:text-[10px] font-bold text-slate-500 dark:text-slate-400 tracking-wider uppercase mt-1">THƯ VIỆN TRỰC TUYẾN</span>
                        </div>
                    </a>
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/10 dark:bg-emerald-500/15 border border-emerald-500/20 dark:border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs font-semibold backdrop-blur-md">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-ping"></span>
                        <span>Đang mở cửa trực tuyến</span>
                    </div>
                </div>

                <!-- 2. Khu vực Slogan & Showcase Sách Hot (Trung tâm) -->
                <div class="relative z-10 my-auto py-4">
                    <!-- Slogan lớn ấn tượng -->
                    <div class="mb-5 xl:mb-7">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-gradient-to-r from-amber-500/15 to-orange-500/15 dark:from-amber-500/20 dark:to-orange-500/20 border border-amber-500/25 dark:border-amber-500/30 text-amber-800 dark:text-amber-300 text-xs font-bold mb-3">
                            <span>Khám Phá Không Gian Đọc Thế Hệ Mới</span>
                        </div>
                        <h2 class="text-3xl xl:text-4xl 2xl:text-5xl font-black tracking-tight leading-[1.15] text-slate-900 dark:text-white">
                            Mở Ra Thế Giới Tri Thức,<br>
                            <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-600 via-orange-600 to-amber-700 dark:from-amber-400 dark:via-orange-400 dark:to-amber-200">
                                Đọc & Mượn Sách Không Giới Hạn.
                            </span>
                        </h2>
                        <p class="text-xs xl:text-sm text-slate-600 dark:text-slate-400 mt-2.5 max-w-xl leading-relaxed">
                            Mượn sách tức thì với chi phí siêu tiết kiệm, đọc trực tuyến mọi lúc mọi nơi và cùng hàng vạn độc giả GenZ nâng cấp tủ sách cá nhân.
                        </p>
                    </div>

                    <!-- Showcase Sách Hot (Mắt Biếc, Sapiens, Cây Cam Ngọt, Nhà Giả Kim) -->
                    <div>
                        <div class="flex items-center justify-between mb-2.5">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Đang Được Mượn Nhiều Nhất</span>
                            </div>
                            <span class="text-[11px] text-amber-600 dark:text-amber-400 font-semibold">Tự động cập nhật</span>
                        </div>

                        <div class="grid grid-cols-2 gap-3 xl:gap-3.5">
                            @foreach ($finalShowcase as $item)
                                <div class="p-3 xl:p-3.5 rounded-2xl bg-white/85 hover:bg-white dark:bg-slate-900/75 dark:hover:bg-slate-800/85 border border-slate-200/90 dark:border-slate-800 hover:border-amber-500/40 backdrop-blur-md transition-all duration-300 flex items-center gap-3 group cursor-default shadow-md shadow-slate-200/50 dark:shadow-lg dark:shadow-black/40">
                                    <!-- Ảnh bìa sách thực tế -->
                                    <div class="w-12 h-17 xl:w-14 xl:h-20 rounded-xl overflow-hidden shrink-0 shadow-sm border border-slate-200 dark:border-slate-700/60 bg-slate-100 dark:bg-slate-800 relative group-hover:scale-105 transition-transform duration-300">
                                        @if (!empty($item['image_url']))
                                            <img src="{{ $item['image_url'] }}" 
                                                 alt="{{ $item['name'] }}" 
                                                 class="w-full h-full object-cover"
                                                 loading="lazy"
                                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'w-full h-full flex items-center justify-center bg-slate-100 dark:bg-slate-800 text-xs text-amber-500 font-bold\'>📖</div>'">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-amber-500 to-orange-600 text-white font-black text-sm">
                                                📖
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Thông tin sách -->
                                    <div class="min-w-0 flex-1">
                                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold border {{ $item['badge_color'] }} mb-1">
                                            {{ $item['badge'] }}
                                        </span>
                                        <h4 class="text-xs xl:text-sm font-bold text-slate-800 dark:text-white truncate group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors">
                                            {{ $item['name'] }}
                                        </h4>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">
                                            {{ $item['author'] }}
                                        </p>
                                        <div class="flex items-center gap-2 mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                            <span class="text-amber-600 dark:text-amber-400 font-bold flex items-center gap-0.5">
                                                ⭐ {{ $item['rating'] }}
                                            </span>
                                            <span class="text-slate-300 dark:text-slate-600">•</span>
                                            <span>{{ $item['readers'] }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- 3. Bottom Trust Bar bên trái -->
                <div class="relative z-10 pt-3 border-t border-slate-200/90 dark:border-slate-800/80 flex items-center justify-start text-xs text-slate-600 dark:text-slate-400">
                    <div class="flex items-center gap-4 xl:gap-6 font-medium">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            10.000+ Đầu sách số
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            Đọc online 24/7
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            Tích lũy quà VIP
                        </span>
                    </div>
                </div>
            </div>

            <!-- ============================================================ -->
            <!-- CỘT BÊN PHẢI: KHUNG ĐĂNG NHẬP / ĐĂNG KÝ (Chiếm 44-46% màn hình) -->
            <!-- ============================================================ -->
            <div class="w-full lg:w-[46%] xl:w-[44%] h-full flex flex-col justify-between p-3 sm:px-6 sm:py-3.5 xl:px-8 xl:py-4 relative bg-slate-50 dark:bg-slate-950 overflow-y-auto lg:overflow-y-auto [scrollbar-width:none] [-ms-overflow-style:none] [&::-webkit-scrollbar]:hidden shrink-0">
                
                <!-- MẢNG PHÁT SÁNG MỜ (BLUR GRADIENT GLOW) TÔNG XANH / CAM Ở CÁC GÓC PHÍA SAU CỘT PHẢI -->
                <!-- 1. Góc trên - bên phải: Mảng phát sáng mờ tông Xanh Indigo / Cyan / Lam hiện đại -->
                <div class="absolute -top-32 -right-32 w-96 h-96 bg-gradient-to-bl from-indigo-500/25 via-cyan-500/20 to-transparent rounded-full blur-[90px] pointer-events-none animate-pulse" style="animation-duration: 10s;"></div>

                <!-- 2. Góc dưới - bên phải: Mảng phát sáng mờ tông Cam Hổ Phách rực rỡ ấm áp -->
                <div class="absolute -bottom-32 -right-32 w-96 h-96 bg-gradient-to-tl from-amber-500/25 via-orange-500/20 to-transparent rounded-full blur-[90px] pointer-events-none animate-pulse" style="animation-duration: 8s;"></div>

                <!-- 3. Góc dưới - bên trái (cột phải): Mảng phát sáng mờ tông Xanh Cyan phảng phất -->
                <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-gradient-to-tr from-cyan-500/15 via-blue-500/10 to-transparent rounded-full blur-[80px] pointer-events-none"></div>

                <!-- Họa tiết mờ sang trọng bên cột phải -->
                <div class="absolute inset-0 bg-[radial-gradient(#94a3b8_1px,transparent_1px)] dark:bg-[radial-gradient(#334155_1px,transparent_1px)] [background-size:24px_24px] opacity-30 pointer-events-none"></div>

                <!-- 1. Thanh điều khiển góc trên bên phải -->
                <div class="w-full flex items-center justify-between z-20 shrink-0 mb-2 sm:mb-2.5">
                    <button type="button" 
                            onclick="handleAuthBack(event)" 
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-white/80 dark:bg-slate-900/80 hover:bg-white dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-800 shadow-2xs hover:shadow-xs transition-all backdrop-blur-md group cursor-pointer"
                            title="Quay lại trang trước đó">
                        <svg class="w-3.5 h-3.5 transition-transform group-hover:-translate-x-1 text-slate-400 dark:text-slate-500 group-hover:text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span>Quay lại</span>
                    </button>

                    <button type="button" 
                            @click="toggleTheme()" 
                            class="p-1.5 sm:px-2.5 sm:py-1.5 rounded-xl text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white bg-white/80 dark:bg-slate-900/80 hover:bg-white dark:hover:bg-slate-800 border border-slate-200/80 dark:border-slate-800 shadow-2xs hover:shadow-xs transition-all backdrop-blur-md flex items-center gap-1.5 cursor-pointer"
                            title="Đổi chế độ Sáng / Tối">
                        <svg x-show="darkMode" class="w-3.5 h-3.5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        <svg x-show="!darkMode" class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                        </svg>
                        <span class="text-xs font-semibold hidden sm:inline" x-text="darkMode ? 'Ban đêm' : 'Ban ngày'"></span>
                    </button>
                </div>

                <!-- 2. Form Auth trung tâm (Đăng nhập / Đăng ký) -->
                <main class="w-full max-w-[430px] xl:max-w-[450px] mx-auto z-20 my-auto flex flex-col items-center shrink-0">
                    <!-- Logo chỉ hiện trên mobile / tablet khi cột trái bị ẩn -->
                    <div class="text-center mb-2.5 lg:hidden">
                        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2.5 group shrink-0 text-slate-700 dark:text-white transition-colors duration-200">
                            <x-library-logo class="h-8 sm:h-9 w-auto text-slate-700 dark:text-white group-hover:scale-105 transition-all duration-200 shrink-0" />
                            <div class="flex flex-col border-l-2 border-slate-300 dark:border-slate-700 pl-2.5 text-left shrink-0">
                                <span class="font-extrabold text-sm sm:text-base tracking-tight text-slate-700 dark:text-white uppercase leading-none">THƯ VIỆN GENZ</span>
                                <span class="text-[9px] sm:text-[10px] font-bold text-slate-500 dark:text-slate-400 tracking-wider uppercase mt-1">THƯ VIỆN TRỰC TUYẾN</span>
                            </div>
                        </a>
                    </div>

                    <!-- Khung Card Form sang trọng: Kính mờ + Viền phát sáng Ambient Glow (Hiệu ứng trượt nổi bật) -->
                    <div class="auth-card-slide-up w-full bg-white/90 dark:bg-slate-900/80 backdrop-blur-2xl border border-slate-200/90 dark:border-slate-700/70 ring-1 ring-amber-500/15 dark:ring-amber-400/20 shadow-[0_20px_50px_-10px_rgba(0,0,0,0.1),0_0_35px_rgba(245,158,11,0.08)] dark:shadow-[0_25px_60px_-15px_rgba(0,0,0,0.9),0_0_40px_rgba(245,158,11,0.15)] rounded-3xl p-4 sm:px-6 sm:py-5 relative overflow-hidden transition-all duration-300">
                        <!-- Dải ombre cam - vàng tinh tế phát sáng trên đỉnh card -->
                        <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-amber-400 via-orange-500 to-amber-400"></div>
                        <div class="absolute inset-x-10 top-0 h-[3px] bg-gradient-to-r from-transparent via-amber-400/70 to-transparent blur-[2px]"></div>

                        <!-- Quầng sáng ambient tinh tế ở góc thẻ -->
                        <div class="absolute -top-16 -right-16 w-36 h-36 bg-amber-500/10 dark:bg-amber-400/12 rounded-full blur-2xl pointer-events-none"></div>
                        <div class="absolute -bottom-16 -left-16 w-36 h-36 bg-orange-500/10 dark:bg-orange-600/10 rounded-full blur-2xl pointer-events-none"></div>

                        <div class="relative z-10">
                            {{ $slot }}
                        </div>
                    </div>
                </main>
            </div>
        </div>
    </body>
</html>