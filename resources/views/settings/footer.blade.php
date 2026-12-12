@extends('layouts.app')

@section('title', 'Cài đặt Footer - THƯ VIỆN')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center gap-2 text-xs font-medium text-slate-400 dark:text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('dashboard') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors flex items-center gap-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span>Trang chủ</span>
        </a>
        <span>/</span>
        <span class="text-slate-400 dark:text-slate-500">Cài đặt</span>
        <span>/</span>
        <span class="text-slate-700 dark:text-slate-200 font-semibold">Cài đặt Footer</span>
    </nav>

    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-2 border-b border-slate-200/60 dark:border-slate-800">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-700 dark:text-white tracking-tight">Cài đặt Thông tin Footer</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Chỉnh sửa thông tin liên hệ, thời gian phục vụ và các nội dung hiển thị ở chân trang web.</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('products.index') }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold transition">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span>Xem trang ngoài</span>
            </a>
        </div>
    </div>

    <!-- Alert Messages -->
    @if (session('success'))
        <div class="flex items-center gap-3 p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-800 rounded-2xl text-emerald-800 dark:text-emerald-300 text-sm shadow-xs animate-fade-in">
            <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            </div>
            <div class="font-semibold">{{ session('success') }}</div>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200/80 dark:border-rose-800 rounded-2xl text-rose-800 dark:text-rose-300 text-sm shadow-xs">
            <div class="font-bold mb-1 flex items-center gap-2">
                <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>Có lỗi xảy ra, vui lòng kiểm tra lại:</span>
            </div>
            <ul class="list-disc list-inside text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Cài Đặt Footer -->
    <form action="{{ route('settings.footer.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Cột trái: Thông tin liên hệ -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Card 1: Thông tin liên lạc -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs p-6 space-y-5">
                    <div class="border-b border-slate-100 dark:border-slate-800 pb-3 flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-800 dark:text-slate-100 text-base">Thông tin liên lạc</h2>
                            <p class="text-xs text-slate-400 dark:text-slate-500">Hiển thị tại Cột 4 của Footer để độc giả và bạn đọc liên hệ.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Email -->
                        <div class="sm:col-span-2">
                            <label for="footer_email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Địa chỉ Email <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 pointer-events-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                                </span>
                                <input type="email" id="footer_email" name="footer_email" value="{{ old('footer_email', $settings['footer_email'] ?? '') }}" required placeholder="thuvien@example.com" class="w-full pl-9 rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20 shadow-xs">
                            </div>
                        </div>

                        <!-- Hotline / SĐT 1 -->
                        <div>
                            <label for="footer_phone" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Số điện thoại / Hotline chính <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 pointer-events-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                </span>
                                <input type="text" id="footer_phone" name="footer_phone" value="{{ old('footer_phone', $settings['footer_phone'] ?? '') }}" required placeholder="(024) 3825 2468" class="w-full pl-9 rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20 shadow-xs">
                            </div>
                        </div>

                        <!-- SĐT phụ -->
                        <div>
                            <label for="footer_phone_secondary" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Số điện thoại phụ / Di động
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400 pointer-events-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                </span>
                                <input type="text" id="footer_phone_secondary" name="footer_phone_secondary" value="{{ old('footer_phone_secondary', $settings['footer_phone_secondary'] ?? '') }}" placeholder="0912 345 678" class="w-full pl-9 rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20 shadow-xs">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Nội dung giới thiệu & Bản quyền -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs p-6 space-y-5">
                    <div class="border-b border-slate-100 dark:border-slate-800 pb-3 flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h2 class="font-bold text-slate-800 dark:text-slate-100 text-base">Nội dung giới thiệu & Bản quyền</h2>
                            <p class="text-xs text-slate-400 dark:text-slate-500">Hiển thị tại Cột 1 và thanh bản quyền dưới chân trang.</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label for="footer_description" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Đoạn giới thiệu ngắn về thư viện
                            </label>
                            <textarea id="footer_description" name="footer_description" rows="3" placeholder="Nhập đoạn mô tả ngắn về thư viện..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20 shadow-xs">{{ old('footer_description', $settings['footer_description'] ?? '') }}</textarea>
                        </div>

                        <div>
                            <label for="footer_copyright" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                                Dòng thông tin bản quyền (Copyright)
                            </label>
                            <input type="text" id="footer_copyright" name="footer_copyright" value="{{ old('footer_copyright', $settings['footer_copyright'] ?? '') }}" placeholder="THƯ VIỆN. Tất cả các quyền được bảo lưu." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20 shadow-xs">
                        </div>
                    </div>
                </div>

                <!-- Submit Button Bar -->
                <div class="flex items-center justify-end gap-3 pt-2">
                    <a href="{{ route('dashboard') }}" class="px-5 py-2.5 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        Quay lại
                    </a>
                    <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white rounded-xl text-xs font-bold uppercase tracking-wider shadow-md shadow-slate-900/10 hover:scale-[1.02] transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Lưu thay đổi Footer</span>
                    </button>
                </div>
            </div>

            <!-- Cột phải: Hướng dẫn & Xem trước thông tin -->
            <div class="space-y-6">
                <!-- Box xem trước thông tin hiện hành -->
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs p-5 space-y-4">
                    <h3 class="font-bold text-slate-800 dark:text-slate-100 text-sm flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Thông tin đang áp dụng</span>
                    </h3>

                    <div class="space-y-3 text-xs divide-y divide-slate-100 dark:divide-slate-800">
                        <div class="pt-2">
                            <span class="text-slate-400 dark:text-slate-500 font-medium block">Email:</span>
                            <span class="font-bold text-slate-700 dark:text-white break-all">{{ $settings['footer_email'] ?? 'Chưa cài đặt' }}</span>
                        </div>
                        <div class="pt-2">
                            <span class="text-slate-400 dark:text-slate-500 font-medium block">Hotline:</span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">{{ $settings['footer_phone'] ?? 'Chưa cài đặt' }}</span>
                            @if (!empty($settings['footer_phone_secondary']))
                                <span class="text-slate-500 dark:text-slate-400 block font-mono">{{ $settings['footer_phone_secondary'] }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Box hướng dẫn quản trị -->
                <div class="bg-slate-50 dark:bg-slate-900/60 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-5 space-y-3">
                    <h3 class="font-bold text-slate-700 dark:text-slate-200 text-sm flex items-center gap-2">
                        <svg class="w-4 h-4 text-slate-600 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Cơ chế lưu trữ Dynamic</span>
                    </h3>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Các thông tin trên được lưu trong bảng <code class="font-mono bg-slate-100 dark:bg-slate-800 px-1.5 py-0.5 rounded text-slate-700 dark:text-slate-300">settings</code> trong cơ sở dữ liệu và tự động nạp vào toàn bộ các trang qua Blade View Composer.
                    </p>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Ngay sau khi bấm <strong>Lưu thay đổi</strong>, nội dung ở chân trang web (Footer) của tất cả người dùng và khách vãng lai sẽ được cập nhật tức thì.
                    </p>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
