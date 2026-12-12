<section class="space-y-6">
    <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-100 dark:border-slate-800">
        <div>
            <div class="flex items-center gap-2">
                <span class="text-xl">📱</span>
                <h2 class="text-lg font-black text-slate-700 dark:text-white">
                    Quản lý Thiết bị & Phiên Đăng Nhập
                </h2>
            </div>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                Tài khoản cho phép đăng nhập và duy trì hoạt động trên nhiều thiết bị cùng lúc (Multi-device login). Bạn có thể kiểm soát và đăng xuất từ xa bất cứ khi nào.
            </p>
        </div>

        @if (isset($activeSessions) && $activeSessions->where('is_current', false)->count() > 0)
            <form method="POST" action="{{ route('profile.sessions.destroy-others') }}">
                @csrf
                <button type="submit" 
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-100 dark:hover:bg-rose-900/60 border border-rose-200/80 dark:border-rose-900/60 transition cursor-pointer shadow-2xs">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span>Đăng xuất các thiết bị khác</span>
                </button>
            </form>
        @endif
    </header>

    @if (session('status') === 'session-revoked')
        <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs font-bold text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span>Đã đăng xuất phiên thiết bị thành công.</span>
        </div>
    @elseif (session('status') === 'other-sessions-revoked')
        <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs font-bold text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span>Đã đăng xuất khỏi tất cả các thiết bị khác thành công.</span>
        </div>
    @elseif (session('status') === 'device-token-revoked')
        <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs font-bold text-emerald-700 dark:text-emerald-300 flex items-center gap-2">
            <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span>Đã thu hồi token thiết bị API thành công.</span>
        </div>
    @endif

    <!-- KHỐI 1: PHIÊN ĐĂNG NHẬP TRÌNH DUYỆT (WEB SESSIONS) -->
    <div class="space-y-3">
        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 flex items-center justify-between">
            <span>Phiên đăng nhập Web (Trình duyệt)</span>
            <span class="text-[11px] font-mono px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                {{ isset($activeSessions) ? $activeSessions->count() : 1 }} thiết bị
            </span>
        </h3>

        <div class="divide-y divide-slate-100 dark:divide-slate-800/80 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 overflow-hidden">
            @if (isset($activeSessions) && $activeSessions->count() > 0)
                @foreach ($activeSessions as $session)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-white/60 dark:hover:bg-slate-800/80 transition-colors">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 text-base shadow-2xs {{ $session->is_current ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30' : 'bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300' }}">
                                @if (str_contains(strtolower($session->device_name), 'iphone') || str_contains(strtolower($session->device_name), 'android'))
                                    📱
                                @elseif (str_contains(strtolower($session->device_name), 'ipad') || str_contains(strtolower($session->device_name), 'tablet'))
                                    📟
                                @else
                                    💻
                                @endif
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-extrabold text-slate-700 dark:text-white">
                                        {{ $session->device_name }}
                                    </span>
                                    @if ($session->is_current)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30 text-[10px] font-black uppercase">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                            Thiết bị hiện tại
                                        </span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1 text-xs text-slate-500 dark:text-slate-400">
                                    <span class="font-mono text-[11px]">IP: {{ $session->ip_address ?? 'Không xác định' }}</span>
                                    <span>•</span>
                                    <span>Hoạt động: {{ $session->last_activity_human }}</span>
                                </div>
                            </div>
                        </div>

                        @if (! $session->is_current)
                            <form method="POST" action="{{ route('profile.sessions.destroy', $session->id) }}" class="self-end sm:self-auto shrink-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-rose-300 dark:hover:border-rose-800 text-xs font-bold text-slate-600 dark:text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 bg-white dark:bg-slate-800 transition cursor-pointer">
                                    Đăng xuất thiết bị này
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            @else
                <div class="p-4 text-xs text-slate-500 dark:text-slate-400 text-center">
                    Đang duy trì phiên trên thiết bị hiện tại.
                </div>
            @endif
        </div>
    </div>

    <!-- KHỐI 2: KẾT NỐI QUA THIẾT BỊ API / MOBILE APP (REFRESH TOKEN PER DEVICE) -->
    @if (isset($activeDeviceTokens) && $activeDeviceTokens->count() > 0)
        <div class="space-y-3 pt-2">
            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500 flex items-center justify-between">
                <span>Thiết bị kết nối API / Ứng dụng Di động (Device Tokens)</span>
                <span class="text-[11px] font-mono px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                    {{ $activeDeviceTokens->count() }} kết nối
                </span>
            </h3>

            <div class="divide-y divide-slate-100 dark:divide-slate-800/80 rounded-2xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/40 overflow-hidden">
                @foreach ($activeDeviceTokens as $token)
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-white/60 dark:hover:bg-slate-800/80 transition-colors">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 rounded-xl bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/30 flex items-center justify-center shrink-0 text-base shadow-2xs">
                                🔑
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-extrabold text-slate-700 dark:text-white">
                                        {{ $token->device_name }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/60 dark:border-indigo-800/60">
                                        {{ strtoupper($token->device_type) }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1 text-xs text-slate-500 dark:text-slate-400">
                                    <span class="font-mono text-[11px]">IP: {{ $token->ip_address ?? 'Không xác định' }}</span>
                                    <span>•</span>
                                    <span>Sử dụng lần cuối: {{ $token->last_used_at?->diffForHumans() ?? 'Vừa xong' }}</span>
                                    <span>•</span>
                                    <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Refresh Token hiệu lực tới {{ $token->refresh_token_expires_at?->format('d/m/Y') }}</span>
                                </div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('profile.device-tokens.destroy', $token->id) }}" class="self-end sm:self-auto shrink-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-xl border border-rose-200 dark:border-rose-800 text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition cursor-pointer">
                                Thu hồi kết nối
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</section>
