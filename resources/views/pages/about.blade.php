<x-app-layout>
    @section('title', 'Về chúng tôi - Thư viện GenZ BookHub')

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-extrabold text-2xl text-slate-700 dark:text-white tracking-tight">
                    Về GenZ BookHub
                </h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Hệ sinh thái đọc, thuê và mua sách trực tuyến thông minh dành cho thế hệ người đọc mới.
                </p>
            </div>
            <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm shadow-sm transition">
                <span>Khám phá kho sách</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-12">
        <!-- Hero Story Section -->
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-slate-900 text-white p-8 sm:p-12 border border-slate-800 shadow-2xl">
            <div class="absolute -right-20 -top-20 w-80 h-80 bg-indigo-500/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -left-20 -bottom-20 w-80 h-80 bg-amber-500/15 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10 max-w-3xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-black bg-indigo-500/20 text-indigo-300 border border-indigo-500/30 mb-4">
                    KHỞI NGUỒN SỨ MỆNH
                </span>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-black tracking-tight leading-tight">
                    Lan tỏa tri thức, tái định nghĩa <span class="text-transparent bg-clip-text bg-gradient-to-r from-amber-400 to-orange-400">văn hóa đọc thời đại số</span>
                </h1>
                <p class="mt-4 text-base sm:text-lg text-slate-300 leading-relaxed font-normal">
                    GenZ BookHub ra đời từ niềm tin giản dị nhưng mạnh mẽ: <strong>Đọc sách không bao giờ là thói quen lỗi thời</strong>. Chúng tôi kết hợp công nghệ hiện đại với sự trân trọng từng tác phẩm, đem đến giải pháp đọc và thuê sách trực tuyến 100% trên nền tảng web tiết kiệm, tiện lợi, xóa bỏ mọi rào cản để bạn tiếp cận với tri thức tinh hoa nhân loại.
                </p>
                <div class="mt-8 flex flex-wrap gap-4">
                    <a href="{{ route('products.index') }}" class="px-6 py-3 rounded-2xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-black text-sm shadow-lg shadow-amber-500/25 transition">
                        Bắt đầu đọc sách ngay
                    </a>
                    <a href="{{ route('faqs') }}" class="px-6 py-3 rounded-2xl bg-slate-800/80 hover:bg-slate-700/80 text-white border border-slate-700 font-bold text-sm transition">
                        Tìm hiểu quy trình thuê sách
                    </a>
                </div>
            </div>
        </div>

        <!-- Key Metrics Section -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
            <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs text-center">
                <div class="text-3xl sm:text-4xl font-black text-indigo-600 dark:text-indigo-400">10,000+</div>
                <div class="text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-400 mt-1">Đầu sách có sẵn</div>
            </div>
            <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs text-center">
                <div class="text-3xl sm:text-4xl font-black text-amber-500">25,000+</div>
                <div class="text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-400 mt-1">Bạn đọc tin dùng</div>
            </div>
            <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs text-center">
                <div class="text-3xl sm:text-4xl font-black text-emerald-500">99.8%</div>
                <div class="text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-400 mt-1">Đánh giá 5 sao</div>
            </div>
            <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs text-center">
                <div class="text-3xl sm:text-4xl font-black text-rose-500">24/7</div>
                <div class="text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-400 mt-1">Mở khóa & đọc online ngay lập tức</div>
            </div>
        </div>

        <!-- Value Pillars Grid -->
        <div>
            <div class="text-center max-w-2xl mx-auto mb-10">
                <h3 class="text-xs font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">GIÁ TRỊ CỐT LÕI</h3>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-700 dark:text-white mt-1">Vì sao chọn Thư viện GenZ BookHub?</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Pillar 1 -->
                <div class="p-7 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md transition">
                    <div class="w-14 h-14 rounded-2xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 flex items-center justify-center text-xl font-black mb-5 shadow-2xs">
                        01
                    </div>
                    <h3 class="text-lg font-bold text-slate-700 dark:text-white mb-2">Tiết kiệm chi phí tối đa</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                        Chỉ từ 2.000đ - 5.000đ/ngày, bạn có thể thưởng thức những tác phẩm best-seller giá trị hàng trăm nghìn đồng mà không cần lo lắng về việc chất đầy giá sách sau khi đọc xong.
                    </p>
                </div>

                <!-- Pillar 2 -->
                <div class="p-7 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md transition">
                    <div class="w-14 h-14 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 flex items-center justify-center text-xl font-black mb-5 shadow-2xs">
                        02
                    </div>
                    <h3 class="text-lg font-bold text-slate-700 dark:text-white mb-2">Gia hạn trực tuyến 1 chạm</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                        Cuốn sách quá lôi cuốn chưa kịp đọc hết? Tính năng gia hạn online linh hoạt cho phép bạn kéo dài thời hạn mượn chỉ với 1 cú click ngay tại trang cá nhân.
                    </p>
                </div>

                <!-- Pillar 3 -->
                <div class="p-7 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 shadow-xs hover:shadow-md transition">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 flex items-center justify-center text-xl font-black mb-5 shadow-2xs">
                        03
                    </div>
                    <h3 class="text-lg font-bold text-slate-700 dark:text-white mb-2">Đọc sách số Xanh & Bền vững</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                        Nền tảng đọc sách trực tuyến 100% trên web giúp bạn đọc tiếp cận kho tri thức tức thì mà không tiêu tốn giấy in, bảo vệ môi trường và chung tay xây dựng cộng đồng văn minh thời đại số.
                    </p>
                </div>
            </div>
        </div>

        <!-- Call to Action Banner -->
        <div class="p-8 sm:p-10 rounded-3xl bg-gradient-to-r from-indigo-600 to-purple-600 text-white flex flex-col md:flex-row items-center justify-between gap-6 shadow-xl">
            <div>
                <h3 class="text-2xl font-black">Sẵn sàng đắm chìm vào thế giới tri thức?</h3>
                <p class="text-sm text-indigo-100 mt-1 max-w-xl">
                    Tham gia cộng đồng hơn 25.000 độc giả trẻ của GenZ BookHub ngay hôm nay.
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('register') }}" class="px-6 py-3 rounded-2xl bg-white hover:bg-slate-100 text-indigo-900 font-extrabold text-sm shadow-md transition">
                    Đăng ký thẻ bạn đọc
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
