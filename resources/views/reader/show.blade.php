<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $product->name }} — Trình đọc sách điện tử | THƯ VIỆN GENZ</title>

    <!-- Google Fonts: Instrument Sans, Merriweather, Lora -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:ital,wght@0,400..700;1,400..700&family=Lora:ital,wght@0,400..700;1,400..700&family=Merriweather:ital,wght@0,300;0,400;0,700;1,300;1,400&display=swap" rel="stylesheet">

    <!-- Styles & Scripts qua Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Phục hồi tức thì màu nền & Ombre chéo từ localStorage chống chớp màn hình khi F5 -->
    <script>
        (function() {
            try {
                var theme = localStorage.getItem('genz_reader_theme');
                if (!theme) {
                    var raw = localStorage.getItem('genz_reader_settings') || localStorage.getItem('ebook_reader_{{ $product->id }}');
                    if (raw) {
                        var parsed = JSON.parse(raw);
                        if (['light', 'sepia', 'dark'].indexOf(parsed.theme) !== -1) theme = parsed.theme;
                    }
                }
                if (!theme || ['light', 'sepia', 'dark'].indexOf(theme) === -1) theme = 'light';
                window.__GENZ_INITIAL_THEME__ = theme;
                if (theme === 'dark') {
                    document.documentElement.classList.add('dark');
                    document.documentElement.style.backgroundColor = '#181920';
                } else if (theme === 'sepia') {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.style.backgroundColor = '#fbf0d9';
                } else {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.style.backgroundColor = '#ffffff';
                }
            } catch(e) {}
        })();
    </script>

    <style>
        [x-cloak] { display: none !important; }

        /* Phông chữ Serif chuẩn mực cho đọc sách */
        .font-book-serif, .font-book-serif p, .font-book-serif h1, .font-book-serif h2, .font-book-serif blockquote {
            font-family: 'Merriweather', 'Lora', Georgia, Cambria, 'Times New Roman', serif !important;
        }
        /* Phông chữ Sans-serif hiện đại, gọn gàng */
        .font-book-sans, .font-book-sans p, .font-book-sans h1, .font-book-sans h2, .font-book-sans blockquote {
            font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, sans-serif !important;
        }

        /* Đồng bộ kích thước chữ cho các đoạn văn */
        .reading-paragraphs p {
            font-size: inherit !important;
        }

        /* Chữ cái đầu đoạn to nghệ thuật (Drop Cap) */
        .drop-cap::first-letter {
            float: left;
            font-size: 3.5rem;
            line-height: 0.85;
            padding-top: 0.15rem;
            padding-right: 0.5rem;
            padding-bottom: 0.1rem;
            font-weight: 800;
            color: currentColor;
            opacity: 0.95;
        }

        /* Thanh cuộn mảnh thanh lịch */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.4);
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(148, 163, 184, 0.6);
        }

        /* Hiệu ứng chuyển động lật trang mượt mà */
        .page-flip-transition {
            transition: opacity 0.25s ease, transform 0.25s ease;
        }

        /* Animation chạy trang đọc sách từ dưới lên mượt mà */
        @keyframes pageFadeInUp {
            0% {
                opacity: 0;
                transform: translateY(45px);
            }
            100% {
                opacity: 1;
                transform: none;
            }
        }

        .page-transition-content {
            animation: pageFadeInUp 0.48s cubic-bezier(0.16, 1, 0.3, 1) both;
            will-change: transform, opacity;
        }

        @media (prefers-reduced-motion: reduce) {
            .page-transition-content {
                animation: none !important;
                transform: none !important;
                opacity: 1 !important;
            }
        }
    </style>
</head>

<body class="min-h-screen select-text antialiased transition-colors duration-300 relative"
      x-data="ebookReader({
          productId: {{ $product->id }},
          bookTitle: @json($product->name, JSON_UNESCAPED_UNICODE),
          author: @json($product->author ?? 'Tác giả thư viện', JSON_UNESCAPED_UNICODE),
          hasAccess: @json($hasAccess),
          isExpired: @json($isExpired),
          rentalExpiresAt: @json($rentalExpiresAt, JSON_UNESCAPED_UNICODE),
          chapters: @json($chapters, JSON_UNESCAPED_UNICODE)
      })"
      :class="themeClasses[theme]"
      @keydown.window="handleKeyDown($event)">

    <!-- Đồng bộ ngay lập tức màu nền Ombre chéo cho body chống chớp giật khi tải trang -->
    <script>
        (function() {
            try {
                var theme = window.__GENZ_INITIAL_THEME__ || localStorage.getItem('genz_reader_theme') || 'light';
                var body = document.body;
                if (theme === 'dark') {
                    body.style.backgroundColor = '#181920';
                    body.style.color = '#e2e8f0';
                    body.classList.add('dark', 'bg-[#181920]', 'from-black', 'via-slate-900', 'to-[#181920]', 'text-[#e2e8f0]');
                } else if (theme === 'sepia') {
                    body.style.backgroundColor = '#fbf0d9';
                    body.style.color = '#5f4b32';
                    body.classList.add('bg-[#fbf0d9]', 'from-[#e8dec7]', 'via-[#f4ecd8]', 'to-[#fbf0d9]', 'text-[#5f4b32]');
                } else {
                    body.style.backgroundColor = '#ffffff';
                    body.style.color = '#1e293b';
                    body.classList.add('bg-white', 'from-gray-100/90', 'via-slate-50', 'to-white', 'text-slate-800');
                }
            } catch(e) {}
        })();
    </script>

    <!-- Ambient Top-Left Diagonal Ombre Layer (Lớp phủ gradient chéo xuất phát từ góc trên bên trái màn hình bg-gradient-to-br tỏa xuống) -->
    <div id="reader-ambient-overlay"
         class="pointer-events-none fixed inset-0 z-0 bg-gradient-to-br transition-all duration-500"
         :class="overlayThemeClasses[theme]"
         aria-hidden="true"></div>

    <!-- 1. FLOATING TOP TOOLBAR (Cố định ở trên - z-50) -->
    <header class="fixed top-0 inset-x-0 z-50 backdrop-blur-md transition-all duration-300 border-b select-none"
            @click.stop
            :class="[
                headerThemeClasses[theme],
                showToolbar ? 'translate-y-0 opacity-100 shadow-sm' : '-translate-y-full opacity-0 pointer-events-none'
            ]">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-3">
            <!-- Nút Quay lại chi tiết sách & Tiêu đề -->
            <div class="flex items-center gap-2 sm:gap-4 min-w-0">
                <a href="{{ route('books.show', $product->id) }}"
                   class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-xl border text-xs sm:text-sm font-bold transition-all shrink-0 cursor-pointer shadow-2xs hover:shadow"
                   :class="buttonThemeClasses[theme]"
                   title="Quay lại trang chi tiết cuốn sách này">
                    <svg class="w-4 h-4 shrink-0 -translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span class="hidden xs:inline">Chi tiết sách</span>
                </a>

                <div class="h-5 w-px opacity-30 bg-current hidden sm:block"></div>

                <!-- Tiêu đề Sách & Tên chương hiện tại -->
                <div class="min-w-0 flex flex-col justify-center">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="font-extrabold text-xs sm:text-sm truncate" x-text="bookTitle"></span>
                        <!-- Huy hiệu trạng thái quyền truy cập -->
                        @if($hasAccess)
                            @if($accessType === 'admin')
                                <span class="hidden md:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-purple-500/15 text-purple-600 dark:text-purple-300 border border-purple-500/30 shrink-0">Admin Quyền Đọc</span>
                            @elseif($accessType === 'vip')
                                <span class="hidden md:inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-amber-500/15 text-amber-600 dark:text-amber-300 border border-amber-500/30 shrink-0">VIP Unlimited</span>
                            @else
                                <span class="hidden md:inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 border border-emerald-500/30 shrink-0">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    <span>Hạn: {{ $rentalExpiresAt ?? 'Đang mượn' }}</span>
                                </span>
                            @endif
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/30 shrink-0">
                                <span>{{ $isExpired ? 'Hết hạn thuê' : 'Chưa mượn' }}</span>
                            </span>
                        @endif
                    </div>
                    <span class="text-[11px] sm:text-xs opacity-70 truncate font-medium" x-text="currentChapterTitle"></span>
                </div>
            </div>

            <!-- Cụm công cụ bên phải (TOC, Theme, Font, Bookmark, Fullscreen) -->
            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0 reading-controls relative z-50"
                 x-data="{
                     showSettings: false,
                     showToc: false,
                     theme: localStorage.getItem('genz_reader_theme') || 'light'
                 }"
                 @reader-theme-changed.window="theme = $event.detail.theme">
                <!-- Nút Mục lục thông minh (TOC) -->
                <button type="button"
                        @click.stop="showToc = true; tocOpen = true; if (window.ebookReaderInstance) { window.ebookReaderInstance.tocOpen = true; window.ebookReaderInstance.showToc = true; }"
                        class="p-2 sm:px-3 sm:py-1.5 rounded-xl border text-xs sm:text-sm font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs hover:shadow"
                        :class="buttonThemeClasses[theme]"
                        title="Mở mục lục các chương">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                    </svg>
                    <span class="hidden md:inline">Mục lục</span>
                </button>

                <!-- Menu Tùy chỉnh hiển thị (Appearance / Theme / Font Popover) -->
                <div class="relative" @click.outside="showSettings = false">
                    <button type="button"
                            @click.stop="showSettings = !showSettings"
                            class="p-2 sm:px-3 sm:py-1.5 rounded-xl border text-xs sm:text-sm font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs hover:shadow"
                            :class="buttonThemeClasses[theme]"
                            title="Tùy chỉnh màu nền, cỡ chữ và phông chữ">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                        <span class="hidden md:inline">Cỡ chữ & Giao diện</span>
                    </button>

                    <!-- Popup Tùy chọn giao diện đọc (z-[60]) -->
                    <div x-show="showSettings"
                         x-cloak
                         @click.stop
                         @keydown.escape.window="showSettings = false"
                         x-transition:enter="transition ease-out duration-150 transform"
                         x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100 transform"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
                         class="absolute right-0 mt-2.5 w-72 sm:w-80 rounded-2xl shadow-2xl border p-4 z-[60] space-y-4"
                         :class="popoverThemeClasses[theme]">
                        
                        <!-- 1. Chế độ màu nền đọc sách (3 Theme Modes: Trắng, Sepia, Dark) -->
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider opacity-70 block mb-2">Màu nền đọc sách</span>
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button"
                                        @click.stop="setTheme('light')"
                                        class="px-2 py-2.5 rounded-xl border flex flex-col items-center gap-1 transition-all cursor-pointer text-xs font-bold shadow-2xs"
                                        :class="theme === 'light' ? 'ring-2 ring-indigo-500 border-indigo-500 shadow-md font-black scale-[1.02]' : 'border-slate-300 dark:border-slate-700 opacity-75 hover:opacity-100'"
                                        style="background: linear-gradient(135deg, #f1f5f9, #ffffff 70%); color: #1e293b;"
                                        title="Chế độ Trắng: Ombre chéo từ xám nhạt góc trên xuống trắng tinh khôi">
                                    <span class="w-4 h-4 rounded-full border border-slate-300 bg-gradient-to-br from-gray-200 via-white to-white shadow-2xs"></span>
                                    <span>Trắng</span>
                                    <span class="text-[9px] font-medium opacity-60">Xám ↘ Trắng</span>
                                </button>
                                <button type="button"
                                        @click.stop="setTheme('sepia')"
                                        class="px-2 py-2.5 rounded-xl border flex flex-col items-center gap-1 transition-all cursor-pointer text-xs font-bold shadow-2xs"
                                        :class="theme === 'sepia' ? 'ring-2 ring-amber-600 border-amber-600 shadow-md font-black scale-[1.02]' : 'border-[#d4c3a3] opacity-75 hover:opacity-100'"
                                        style="background: linear-gradient(135deg, #e8dec7, #fbf0d9 70%); color: #5f4b32;"
                                        title="Chế độ Sepia: Ombre chéo từ vàng kem đậm góc trên xuống be sáng ấm áp">
                                    <span class="w-4 h-4 rounded-full border border-[#d4c3a3] bg-gradient-to-br from-[#e8dec7] via-[#f4ecd8] to-[#fbf0d9] shadow-2xs"></span>
                                    <span>Màu be</span>
                                    <span class="text-[9px] font-medium opacity-60">Vàng kem ↘ Be</span>
                                </button>
                                <button type="button"
                                        @click.stop="setTheme('dark')"
                                        class="px-2 py-2.5 rounded-xl border flex flex-col items-center gap-1 transition-all cursor-pointer text-xs font-bold shadow-2xs"
                                        :class="theme === 'dark' ? 'ring-2 ring-slate-400 border-slate-400 shadow-md font-black scale-[1.02]' : 'border-slate-700 opacity-75 hover:opacity-100'"
                                        style="background: linear-gradient(135deg, #000000, #181920 70%); color: #f1f5f9;"
                                        title="Chế độ Dark Gray: Ombre chéo từ đen tuyền góc trên xuống xám chì sâu thẳm">
                                    <span class="w-4 h-4 rounded-full border border-slate-700 bg-gradient-to-br from-black via-slate-900 to-[#181920] shadow-2xs"></span>
                                    <span>Dark Gray</span>
                                    <span class="text-[9px] font-medium opacity-60">Đen ↘ Xám chì</span>
                                </button>
                            </div>
                        </div>

                        <!-- 2. Kích thước chữ (Font Size A- / A+) -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold uppercase tracking-wider opacity-70">Cỡ chữ</span>
                                <span class="text-xs font-bold px-2 py-0.5 rounded-md border" :class="buttonThemeClasses[theme]" x-text="fontSize + ' px'"></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        @click.stop="decreaseFontSize()"
                                        :disabled="fontSize <= 14"
                                        class="flex-1 py-2 rounded-xl border text-sm font-bold flex items-center justify-center gap-1 transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed shadow-2xs"
                                        :class="buttonThemeClasses[theme]">
                                    <span class="text-xs font-bold">A-</span>
                                    <span class="text-xs">Nhỏ hơn</span>
                                </button>
                                <button type="button"
                                        @click.stop="increaseFontSize()"
                                        :disabled="fontSize >= 28"
                                        class="flex-1 py-2 rounded-xl border text-sm font-bold flex items-center justify-center gap-1 transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed shadow-2xs"
                                        :class="buttonThemeClasses[theme]">
                                    <span class="text-base font-extrabold">A+</span>
                                    <span class="text-xs">Lớn hơn</span>
                                </button>
                            </div>
                        </div>

                        <!-- 3. Phông chữ (Serif vs Sans-serif) -->
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider opacity-70 block mb-2">Kiểu phông chữ</span>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button"
                                        @click.stop="setFontFamily('serif')"
                                        class="py-2 px-3 rounded-xl border text-xs font-bold font-book-serif transition-all cursor-pointer flex items-center justify-center gap-1.5 shadow-2xs"
                                        :class="fontFamily === 'serif' ? 'ring-2 ring-indigo-500 border-indigo-500 shadow-xs' : buttonThemeClasses[theme]">
                                    <span>Serif (Có chân)</span>
                                </button>
                                <button type="button"
                                        @click.stop="setFontFamily('sans')"
                                        class="py-2 px-3 rounded-xl border text-xs font-bold font-book-sans transition-all cursor-pointer flex items-center justify-center gap-1.5 shadow-2xs"
                                        :class="fontFamily === 'sans' ? 'ring-2 ring-indigo-500 border-indigo-500 shadow-xs' : buttonThemeClasses[theme]">
                                    <span>Sans (Hiện đại)</span>
                                </button>
                            </div>
                        </div>

                        <!-- 4. Chế độ hiển thị (Cuộn dọc vs Lật trang) -->
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider opacity-70 block mb-2">Chế độ hiển thị</span>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button"
                                        @click.stop="setReadingMode('scroll')"
                                        class="py-2 px-3 rounded-xl border text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5 shadow-2xs"
                                        :class="readingMode === 'scroll' ? 'ring-2 ring-indigo-500 border-indigo-500 shadow-xs' : buttonThemeClasses[theme]">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                                    <span>Cuộn dọc</span>
                                </button>
                                <button type="button"
                                        @click.stop="setReadingMode('paginated')"
                                        class="py-2 px-3 rounded-xl border text-xs font-bold transition-all cursor-pointer flex items-center justify-center gap-1.5 shadow-2xs"
                                        :class="readingMode === 'paginated' ? 'ring-2 ring-indigo-500 border-indigo-500 shadow-xs' : buttonThemeClasses[theme]">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    <span>Lật trang</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Nút Bookmark (Đánh dấu trang) -->
                <button type="button"
                        @click.stop="toggleBookmark()"
                        class="p-2 sm:px-3 sm:py-1.5 rounded-xl border text-xs sm:text-sm font-bold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs hover:shadow"
                        :class="isCurrentPageBookmarked ? 'bg-amber-500 text-white border-amber-500 shadow-xs' : buttonThemeClasses[theme]"
                        :title="isCurrentPageBookmarked ? 'Đã đánh dấu chương này (Bấm để gỡ)' : 'Đánh dấu vị trí trang này'">
                    <svg class="w-4 h-4 shrink-0 transition-transform active:scale-125" :class="{ 'fill-current': isCurrentPageBookmarked }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/>
                    </svg>
                    <span class="hidden lg:inline" x-text="isCurrentPageBookmarked ? 'Đã ghim' : 'Ghim trang'"></span>
                </button>

                <!-- Nút Toàn màn hình (Full Screen) -->
                <button type="button"
                        @click.stop="toggleFullScreen()"
                        class="p-2 rounded-xl border transition-all cursor-pointer shrink-0 shadow-2xs hover:shadow"
                        :class="buttonThemeClasses[theme]"
                        :title="isFullScreen ? 'Thu nhỏ cửa sổ' : 'Bật chế độ Toàn màn hình tập trung đọc'">
                    <svg x-show="!isFullScreen" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                    </svg>
                    <svg x-show="isFullScreen" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 9L4 4m0 0v4m0-4h4m6 0l5 5m0-5h-4m4 0v4m-5 6l5 5m0 0v-4m0 4h-4m-6 0l-5-5m0 0v4m0-4h4"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <!-- 2. SLIDE-OVER SIDEBAR: MỤC LỤC THÔNG MINH & BOOKMARKS (z-[70]) -->
    <div x-show="tocOpen || showToc"
         x-cloak
         class="fixed inset-0 z-[70] overflow-hidden"
         aria-labelledby="slide-over-title"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="tocOpen = false; showToc = false">
        <!-- Backdrop mờ -->
        <div x-show="tocOpen || showToc"
             x-transition:enter="ease-in-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in-out duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity"
             @click.stop="tocOpen = false; showToc = false"></div>

        <div class="fixed inset-y-0 left-0 max-w-full flex pr-10 pointer-events-none">
            <div x-show="tocOpen || showToc"
                 x-transition:enter="transform transition ease-in-out duration-300"
                 x-transition:enter-start="-translate-x-full"
                 x-transition:enter-end="translate-x-0"
                 x-transition:leave="transform transition ease-in-out duration-300"
                 x-transition:leave-start="translate-x-0"
                 x-transition:leave-end="-translate-x-full"
                 class="pointer-events-auto w-screen max-w-sm sm:max-w-md border-r shadow-2xl flex flex-col"
                 :class="popoverThemeClasses[theme]">
                
                <!-- Header Drawer -->
                <div class="p-5 border-b flex items-center justify-between gap-3 shrink-0" :class="borderThemeClasses[theme]">
                    <div class="flex items-center gap-3 min-w-0">
                        @if($product->image_url)
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-10 h-14 object-cover rounded-lg shadow-xs shrink-0">
                        @else
                            <div class="w-10 h-14 rounded-lg bg-gradient-to-br from-indigo-600 to-slate-900 flex items-center justify-center text-white text-xs font-black shrink-0">📖</div>
                        @endif
                        <div class="min-w-0">
                            <h3 class="font-extrabold text-sm truncate" x-text="bookTitle"></h3>
                            <p class="text-xs opacity-70 truncate mt-0.5" x-text="author"></p>
                        </div>
                    </div>
                    <button type="button"
                            @click.stop="tocOpen = false; showToc = false"
                            class="p-2 rounded-xl border transition-all cursor-pointer shadow-2xs hover:shadow"
                            :class="buttonThemeClasses[theme]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Tabs: Mục lục chương vs Trang đã đánh dấu -->
                <div class="p-3 border-b flex items-center gap-2 shrink-0" :class="borderThemeClasses[theme]">
                    <button type="button"
                            @click.stop="tocTab = 'chapters'"
                            class="flex-1 py-1.5 px-3 rounded-xl text-xs font-bold transition-all cursor-pointer"
                            :class="tocTab === 'chapters' ? 'bg-indigo-600 text-white shadow-xs' : buttonThemeClasses[theme]">
                        Mục lục chương (<span x-text="chapters.length"></span>)
                    </button>
                    <button type="button"
                            @click.stop="tocTab = 'bookmarks'"
                            class="flex-1 py-1.5 px-3 rounded-xl text-xs font-bold transition-all cursor-pointer"
                            :class="tocTab === 'bookmarks' ? 'bg-amber-500 text-white shadow-xs' : buttonThemeClasses[theme]">
                        Đã đánh dấu (<span x-text="bookmarks.length"></span>)
                    </button>
                </div>

                <!-- Danh sách Chapters -->
                <div class="flex-1 overflow-y-auto p-3 space-y-2" x-show="tocTab === 'chapters'">
                    <template x-for="(chapter, idx) in chapters" :key="chapter.id">
                        <button type="button"
                                @click.stop="jumpToChapter(chapter.id)"
                                class="w-full text-left p-3.5 rounded-2xl border transition-all cursor-pointer flex items-start gap-3 group"
                                :class="currentChapterId === chapter.id ? 'ring-2 ring-indigo-500 border-indigo-500 bg-indigo-500/10 font-bold' : buttonThemeClasses[theme]">
                            <span class="w-7 h-7 rounded-lg text-xs font-black flex items-center justify-center shrink-0"
                                  :class="currentChapterId === chapter.id ? 'bg-indigo-600 text-white' : 'border opacity-70'"
                                  x-text="idx + 1"></span>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] uppercase tracking-wider opacity-60 font-semibold" x-text="chapter.number"></span>
                                    <span class="text-[10px] opacity-60" x-text="chapter.read_time"></span>
                                </div>
                                <h4 class="text-xs sm:text-sm mt-0.5 truncate" :class="currentChapterId === chapter.id ? 'font-black' : 'font-semibold'" x-text="chapter.title"></h4>
                            </div>
                        </button>
                    </template>
                </div>

                <!-- Danh sách Bookmarks -->
                <div class="flex-1 overflow-y-auto p-3 space-y-2" x-show="tocTab === 'bookmarks'" x-cloak>
                    <template x-if="bookmarks.length === 0">
                        <div class="text-center py-12 px-4 opacity-60">
                            <svg class="w-10 h-10 mx-auto mb-2 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
                            <p class="text-xs font-semibold">Chưa có trang nào được đánh dấu.</p>
                            <p class="text-[11px] mt-1">Bấm nút "Ghim trang" trên thanh công cụ để lưu vị trí đọc.</p>
                        </div>
                    </template>

                    <template x-for="(bm, bIdx) in bookmarks" :key="bIdx">
                        <div class="p-3 rounded-2xl border flex items-center justify-between gap-3 group"
                             :class="buttonThemeClasses[theme]">
                            <button type="button"
                                    @click.stop="jumpToBookmark(bm)"
                                    class="text-left flex-1 min-w-0 cursor-pointer">
                                <span class="text-xs font-bold block truncate" x-text="bm.title"></span>
                                <span class="text-[10px] opacity-60 block mt-0.5" x-text="bm.createdAt"></span>
                            </button>
                            <button type="button"
                                    @click.stop="removeBookmark(bIdx)"
                                    class="p-1.5 rounded-lg opacity-40 hover:opacity-100 hover:text-rose-500 transition-colors cursor-pointer"
                                    title="Xóa đánh dấu này">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </template>
                </div>

                <!-- Footer Drawer: Tiến độ đọc tổng thể -->
                <div class="p-4 border-t shrink-0 flex items-center justify-between text-xs opacity-75" :class="borderThemeClasses[theme]">
                    <span>Tiến độ đọc: <strong x-text="readingProgressPercent + '%'"></strong></span>
                    <button type="button" @click.stop="resetProgress()" class="hover:underline cursor-pointer font-bold">Đặt lại tiến độ</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. KHUNG HIỂN THỊ NỘI DUNG SÁCH (MAIN READING STAGE - z-10) -->
    <main class="page-transition-content min-h-screen pt-20 pb-28 px-4 sm:px-8 transition-all duration-300 relative z-10"
          :class="{
              'font-book-serif': fontFamily === 'serif',
              'font-book-sans': fontFamily === 'sans',
              'filter blur-sm select-none': !hasAccess
          }"
          @click="toggleToolbarVisibility($event)"
          @scroll.window="handleWindowScroll()">

        <div class="max-w-3xl mx-auto space-y-12 sm:space-y-16">

            <!-- Title Header mở đầu sách -->
            <div class="text-center pt-4 sm:pt-8 pb-8 border-b transition-colors"
                 :class="borderThemeClasses[theme]">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-widest border mb-4 shadow-2xs"
                      :class="buttonThemeClasses[theme]">
                    {{ $product->category?->name ?? 'Ấn phẩm Thư viện' }}
                </span>
                <h1 class="text-2xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight"
                    x-text="bookTitle"></h1>
                <p class="text-sm sm:text-base opacity-75 font-medium mt-3">
                    Tác giả: <span class="font-bold underline decoration-dotted" x-text="author"></span>
                </p>
            </div>

            <!-- CHẾ ĐỘ CUỘN DỌC (Scroll Mode) -->
            <div x-show="readingMode === 'scroll'" class="space-y-16 sm:space-y-24">
                @foreach ($chapters as $cIdx => $chapter)
                    <section id="chapter-section-{{ $chapter['id'] }}" class="chapter-content space-y-6 sm:space-y-8 scroll-mt-24">
                        <!-- Tiêu đề chương -->
                        <div class="space-y-2 pt-4">
                            <span class="text-xs sm:text-sm font-black uppercase tracking-widest opacity-60 block">{{ $chapter['number'] }}</span>
                            <h2 class="text-xl sm:text-3xl font-extrabold tracking-tight leading-snug">{{ $chapter['title'] }}</h2>
                            <div class="flex items-center gap-3 text-xs opacity-60 pt-1">
                                <span>{{ $chapter['read_time'] }}</span>
                                <span>•</span>
                                <span>{{ $chapter['word_count'] }} từ</span>
                            </div>
                        </div>

                        <!-- Trích dẫn tâm đắc (Quote block) -->
                        @if (!empty($chapter['quote']))
                            <blockquote class="my-6 p-4 sm:p-5 rounded-2xl border-l-4 italic text-sm sm:text-base opacity-90 shadow-2xs transition-colors"
                                        :class="quoteThemeClasses[theme]">
                                <span class="text-lg">“</span><span>{{ $chapter['quote'] }}</span><span class="text-lg">”</span>
                            </blockquote>
                        @endif

                        <!-- Nội dung các đoạn văn bản (Paragraphs) -->
                        <div class="space-y-5 sm:space-y-6 leading-relaxed reading-paragraphs"
                             :style="'font-size: ' + fontSize + 'px; line-height: 1.85;'">
                            @foreach ($chapter['paragraphs'] as $pIdx => $para)
                                <p class="text-justify text-pretty indent-6 sm:indent-8 {{ $pIdx === 0 ? 'drop-cap' : '' }}">{!! nl2br(e($para)) !!}</p>
                            @endforeach
                        </div>

                        <!-- Phân cách chương nghệ thuật -->
                        <div class="py-8 flex items-center justify-center gap-3 opacity-30 select-none">
                            <span class="h-px w-12 bg-current"></span>
                            <span class="text-sm">✦ ✦ ✦</span>
                            <span class="h-px w-12 bg-current"></span>
                        </div>
                    </section>
                @endforeach
            </div>

            <!-- CHẾ ĐỘ LẬT TRANG NGANG (Paginated Mode) -->
            <div x-show="readingMode === 'paginated'" x-cloak class="page-flip-transition min-h-[500px] flex flex-col justify-between">
                <div class="space-y-6 reading-paragraphs" :style="'font-size: ' + fontSize + 'px; line-height: 1.85;'">
                    <!-- Tiêu đề chương trang hiện tại -->
                    <div class="border-b pb-4 mb-6 transition-colors" :class="borderThemeClasses[theme]">
                        <span class="text-xs uppercase tracking-widest font-black opacity-60 block" x-text="currentPaginatedChapter.number"></span>
                        <h2 class="text-xl sm:text-2xl font-black mt-1" x-text="currentPaginatedChapter.title"></h2>
                    </div>

                    <!-- Trích dẫn (chỉ hiện ở trang 1 của chương nếu có) -->
                    <template x-if="currentPage === 1 && currentPaginatedChapter.quote">
                        <blockquote class="my-6 p-4 sm:p-5 rounded-2xl border-l-4 italic text-sm sm:text-base opacity-90 shadow-2xs transition-colors"
                                    :class="quoteThemeClasses[theme]">
                            <span class="text-lg">“</span><span x-text="currentPaginatedChapter.quote"></span><span class="text-lg">”</span>
                        </blockquote>
                    </template>

                    <!-- Nội dung trang đơn -->
                    <template x-for="(para, pIdx) in currentPaginatedParagraphs" :key="pIdx">
                        <p class="text-justify text-pretty indent-6 sm:indent-8 leading-relaxed"
                           :class="{ 'drop-cap': currentPage === 1 && pIdx === 0 }"
                           x-text="para"></p>
                    </template>
                </div>

                <!-- Bộ điều khiển lật trang (Next / Prev) -->
                <div class="pt-12 flex items-center justify-between gap-4 border-t mt-12 select-none transition-colors" :class="borderThemeClasses[theme]">
                    <button type="button"
                            @click.stop="prevPage()"
                            :disabled="isFirstPage"
                            class="px-5 py-2.5 rounded-2xl border font-bold text-xs sm:text-sm flex items-center gap-2 transition-all cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed shadow-2xs"
                            :class="buttonThemeClasses[theme]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                        <span>Trang trước</span>
                    </button>

                    <div class="text-xs font-bold opacity-75">
                        Trang <span x-text="currentPage"></span> / <span x-text="totalPages"></span>
                    </div>

                    <button type="button"
                            @click.stop="nextPage()"
                            :disabled="isLastPage"
                            class="px-5 py-2.5 rounded-2xl border font-bold text-xs sm:text-sm flex items-center gap-2 transition-all cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed shadow-2xs"
                            :class="buttonThemeClasses[theme]">
                        <span>Trang sau</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>

            <!-- Lời kết & Đánh giá cuốn sách -->
            <div class="pt-12 text-center border-t space-y-4" :class="borderThemeClasses[theme]">
                <p class="text-xs uppercase tracking-widest font-black opacity-50">Cảm ơn bạn đã đọc tại Thư viện GenZ</p>
                <div class="flex flex-wrap items-center justify-center gap-3">
                    <!-- NÚT BẬT MODAL ĐÁNH GIÁ & CẢM NHẬN -->
                    <button type="button"
                            @click.stop="reviewModalOpen = true"
                            class="px-5 py-2.5 rounded-xl border text-xs sm:text-sm font-bold transition-all shadow-xs cursor-pointer inline-flex items-center gap-2 hover:scale-[1.02] active:scale-[0.98]"
                            :class="buttonThemeClasses[theme]">
                        <span>Viết đánh giá & Cảm nhận</span>
                    </button>

                    <button type="button"
                            @click.stop="window.scrollTo({ top: 0, behavior: 'smooth' })"
                            class="px-5 py-2.5 rounded-xl border text-xs sm:text-sm font-bold transition-all shadow-xs cursor-pointer"
                            :class="buttonThemeClasses[theme]">
                        ↑ Cuộn về đầu trang
                    </button>
                </div>
            </div>

        </div>
    </main>

    <!-- 4. FLOATING BOTTOM BAR & THANH TIẾN TRÌNH ĐỌC (Reading Progress - z-50) -->
    <footer class="fixed bottom-0 inset-x-0 z-50 backdrop-blur-md transition-all duration-300 border-t select-none"
            @click.stop
            :class="[
                footerThemeClasses[theme],
                showToolbar ? 'translate-y-0 opacity-100 shadow-lg' : 'translate-y-full opacity-0 pointer-events-none'
            ]">
        <!-- Progress bar cực mảnh ở viền trên của bottom bar -->
        <div class="w-full bg-slate-500/20 h-1 relative overflow-hidden">
            <div class="h-full bg-gradient-to-r from-indigo-500 via-amber-500 to-emerald-500 transition-all duration-150 ease-out"
                 :style="'width: ' + readingProgressPercent + '%;'"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-12 sm:h-14 flex items-center justify-between text-xs font-semibold">
            <!-- Nút Chương trước -->
            <button type="button"
                    @click.stop="prevChapter()"
                    :disabled="currentChapterIndex === 0"
                    class="px-3 py-1.5 rounded-lg border flex items-center gap-1.5 transition-all cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed shadow-2xs"
                    :class="buttonThemeClasses[theme]">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                <span class="hidden sm:inline">Chương trước</span>
            </button>

            <!-- Chỉ số Tiến độ % và Chương -->
            <div class="flex items-center gap-2 sm:gap-4">
                <span class="opacity-70 hidden sm:inline" x-text="'Chương ' + (currentChapterIndex + 1) + '/' + chapters.length"></span>
                <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-extrabold shadow-2xs"
                      :class="buttonThemeClasses[theme]"
                      x-text="'Đã đọc: ' + readingProgressPercent + '%'"></span>
            </div>

            <!-- Nút Chương tiếp theo -->
            <button type="button"
                    @click.stop="nextChapter()"
                    :disabled="currentChapterIndex >= chapters.length - 1"
                    class="px-3 py-1.5 rounded-lg border flex items-center gap-1.5 transition-all cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed shadow-2xs"
                    :class="buttonThemeClasses[theme]">
                <span class="hidden sm:inline">Chương sau</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>
    </footer>

    <!-- 5. MÀN HÌNH MỜ KIỂM SOÁT QUYỀN TRUY CẬP (ACCESS CONTROL BLUR OVERLAY - z-40) -->
    @if(!$hasAccess)
        <div class="fixed inset-0 z-40 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-md select-none animate-fade-in"
             role="dialog"
             aria-modal="true">
            <div class="max-w-md w-full bg-white dark:bg-slate-900 rounded-3xl p-6 sm:p-8 border border-slate-200 dark:border-slate-800 shadow-2xl text-center space-y-5 animate-scale-up">
                <!-- Icon Khóa / Hết hạn / Chờ duyệt -->
                <div class="mx-auto w-16 h-16 rounded-3xl flex items-center justify-center shadow-lg {{ ($isExpired || ($isPending ?? false)) ? 'bg-amber-500/15 text-amber-500 shadow-amber-500/20' : 'bg-indigo-500/15 text-indigo-500 shadow-indigo-500/20' }}">
                    @if($isExpired)
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    @elseif($isPending ?? false)
                        <svg class="w-8 h-8 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    @else
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    @endif
                </div>

                <!-- Tiêu đề & Thông điệp -->
                <div class="space-y-2">
                    <h3 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-white">
                        @if($isExpired)
                            Thời hạn thuê sách đã hết
                        @elseif($isPending ?? false)
                            Đơn yêu cầu đang chờ xét duyệt
                        @else
                            Yêu cầu mượn hoặc thuê sách
                        @endif
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                        @if($isExpired)
                            Đơn thuê cuốn sách <strong>"{{ $product->name }}"</strong> của bạn đã kết thúc hiệu lực vào ngày <strong class="text-rose-500">{{ $rentalExpiresAt }}</strong>. Bạn cần gia hạn để tiếp tục đọc trực tuyến.
                        @elseif($isPending ?? false)
                            Yêu cầu thuê/mượn cuốn sách <strong>"{{ $product->name }}"</strong> của bạn đã được gửi và đang chờ Quản trị viên đối soát thanh toán và xét duyệt. Bạn sẽ được mở khóa đọc ngay khi đơn được duyệt.
                        @else
                            Bạn cần có tài khoản Độc giả và đơn mượn hoặc thuê sách còn hiệu lực để mở khóa và đọc online trọn vẹn cuốn sách <strong>"{{ $product->name }}"</strong>.
                        @endif
                    </p>
                </div>

                <!-- Các nút hành động chính -->
                <div class="space-y-2.5 pt-2">
                    @auth
                        <!-- Nút Gia hạn ngay / Thuê sách ngay -->
                        <a href="{{ route('products.show', $product->id) }}#rent-section"
                           class="w-full inline-flex items-center justify-center gap-2 py-3.5 px-6 rounded-2xl bg-gradient-to-r from-amber-500 to-amber-600 hover:from-amber-600 hover:to-amber-700 text-white font-black text-sm shadow-lg shadow-amber-500/25 hover:shadow-xl transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <span>{{ $isExpired ? 'Gia hạn sách ngay' : 'Thuê / Mượn sách ngay' }}</span>
                        </a>

                        <!-- Nút Gói VIP đọc thả ga -->
                        <a href="{{ route('profile.edit') }}#vip-subscription"
                           class="w-full inline-flex items-center justify-center gap-2 py-3 px-6 rounded-2xl bg-indigo-50 dark:bg-slate-800 hover:bg-indigo-100 dark:hover:bg-slate-700 text-indigo-700 dark:text-indigo-300 font-bold text-xs border border-indigo-200/80 dark:border-slate-700 transition-all cursor-pointer">
                            <span>Mở khóa tất cả sách với Gói VIP</span>
                        </a>
                    @else
                        <!-- Nếu là Khách chưa đăng nhập -->
                        <a href="{{ route('login', ['redirect' => route('products.read', $product->id)]) }}"
                           class="w-full inline-flex items-center justify-center gap-2 py-3.5 px-6 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-sm shadow-lg shadow-indigo-600/25 transition-all cursor-pointer">
                            <span>Đăng nhập tài khoản Độc giả</span>
                        </a>
                    @endauth

                    <!-- Nút Quay lại chi tiết sách -->
                    <a href="{{ route('books.show', $product->id) }}"
                       class="w-full inline-flex items-center justify-center py-2.5 px-4 rounded-xl text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white transition-colors cursor-pointer">
                        ← Quay lại trang chi tiết sách
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- 6. MODAL: VIẾT ĐÁNH GIÁ & CẢM NHẬN (z-[80]) -->
    <div x-show="reviewModalOpen"
         x-cloak
         class="fixed inset-0 z-[80] overflow-y-auto"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="reviewModalOpen = false">
        
        <!-- Backdrop mờ -->
        <div x-show="reviewModalOpen"
             x-transition:enter="ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity"
             @click.stop="reviewModalOpen = false"></div>

        <!-- Hộp thoại Modal -->
        <div class="min-h-full flex items-center justify-center p-4">
            <div x-show="reviewModalOpen"
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 scale-95 translate-y-4"
                 x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                 x-transition:leave-end="opacity-0 scale-95 translate-y-4"
                 @click.stop
                 class="relative w-full max-w-lg rounded-3xl border shadow-2xl p-6 sm:p-8 space-y-5"
                 :class="popoverThemeClasses[theme]">
                 
                <!-- Header Modal -->
                <div class="flex items-center justify-between border-b pb-4" :class="borderThemeClasses[theme]">
                    <div class="flex items-center gap-3">
                        <div>
                            <h3 class="text-base sm:text-lg font-black">Viết đánh giá & Cảm nhận</h3>
                            <p class="text-xs opacity-70 truncate max-w-xs sm:max-w-sm mt-0.5" x-text="bookTitle"></p>
                        </div>
                    </div>
                    <button type="button"
                            @click.stop="reviewModalOpen = false"
                            class="p-2 rounded-xl border transition-all cursor-pointer shadow-2xs hover:shadow"
                            :class="buttonThemeClasses[theme]">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Form Đánh giá -->
                @auth
                    <form @submit.prevent="submitReview()" class="space-y-4">
                        <!-- Chọn số sao (1-5 sao) -->
                        <div>
                            <label class="text-xs font-bold uppercase tracking-wider opacity-70 block mb-2">Đánh giá của bạn</label>
                            <div class="flex items-center gap-2">
                                <template x-for="star in [1, 2, 3, 4, 5]" :key="star">
                                    <button type="button"
                                            @click.stop="rating = star"
                                            class="p-1 text-2xl transition-transform hover:scale-125 focus:outline-none cursor-pointer"
                                            :class="star <= rating ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600'">
                                        ★
                                    </button>
                                </template>
                                <span class="text-xs font-bold ml-2 opacity-80" x-text="rating + ' / 5 sao'"></span>
                            </div>
                        </div>

                        <!-- Nội dung nhận xét -->
                        <div>
                            <label class="text-xs font-bold uppercase tracking-wider opacity-70 block mb-2">Cảm nhận sau khi đọc</label>
                            <textarea x-model="comment"
                                      rows="4"
                                      placeholder="Chia sẻ cảm nghĩ, bài học tâm đắc hoặc đánh giá cuốn sách này..."
                                      required
                                      class="w-full rounded-2xl border p-3.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 transition-all bg-transparent"
                                      :class="borderThemeClasses[theme]"></textarea>
                        </div>

                        <!-- Nút gửi -->
                        <div class="flex items-center justify-end gap-3 pt-2">
                            <button type="button"
                                    @click.stop="reviewModalOpen = false"
                                    class="px-4 py-2.5 rounded-xl border text-xs font-bold transition-all cursor-pointer"
                                    :class="buttonThemeClasses[theme]">
                                Hủy bỏ
                            </button>
                            <button type="submit"
                                    :disabled="isSubmittingReview"
                                    class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition-all shadow-md cursor-pointer disabled:opacity-50">
                                <span x-show="!isSubmittingReview">Gửi đánh giá ngay</span>
                                <span x-show="isSubmittingReview" x-cloak>Đang gửi...</span>
                            </button>
                        </div>
                    </form>
                @else
                    <!-- Thông báo đăng nhập nếu là khách -->
                    <div class="text-center py-6 space-y-4">
                        <p class="text-sm opacity-80">Bạn cần đăng nhập tài khoản Độc giả để gửi đánh giá và cảm nhận về cuốn sách này.</p>
                        <div class="flex items-center justify-center gap-3">
                            <a href="{{ route('login', ['redirect' => route('products.read', $product->id)]) }}"
                               class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-md transition-all cursor-pointer">
                                Đăng nhập ngay
                            </a>
                            <button type="button"
                                    @click.stop="reviewModalOpen = false"
                                    class="px-4 py-2.5 rounded-xl border text-xs font-bold transition-all cursor-pointer"
                                    :class="buttonThemeClasses[theme]">
                                Đóng lại
                            </button>
                        </div>
                    </div>
                @endauth
            </div>
        </div>
    </div>

    <!-- 7. TOAST NOTIFICATION THÔNG BÁO TỰ ĐỘNG (z-[90]) -->
    <div x-show="toastMessage"
         x-cloak
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="fixed bottom-16 sm:bottom-20 left-1/2 -translate-x-1/2 z-[90] pointer-events-none">
        <div class="px-4 py-2.5 rounded-2xl bg-slate-900/90 dark:bg-slate-800/95 text-white text-xs font-bold shadow-2xl backdrop-blur-md border border-white/10 flex items-center gap-2">
            <span class="text-amber-400">✦</span>
            <span x-text="toastMessage"></span>
        </div>
    </div>
</body>
</html>
