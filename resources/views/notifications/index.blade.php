<x-app-layout>
    @section('title', 'Thông báo của bạn - THƯ VIỆN')

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-extrabold text-2xl text-slate-700 dark:text-white tracking-tight flex items-center gap-2.5">
                    <span>Trung tâm Thông báo</span>
                    @if($unreadCount > 0)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-black bg-rose-500 text-white shadow-xs">
                            {{ $unreadCount }} chưa đọc
                        </span>
                    @endif
                </h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Cập nhật tiến độ mượn trả, duyệt phiếu mượn và thông tin quan trọng từ thư viện.
                </p>
            </div>

            @if($unreadCount > 0)
                <form action="{{ route('notifications.read-all') }}" method="POST">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 dark:bg-indigo-950/60 dark:hover:bg-indigo-900/60 dark:text-indigo-300 font-bold text-xs sm:text-sm border border-indigo-200/80 dark:border-indigo-800 transition shadow-2xs cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Đánh dấu tất cả đã đọc</span>
                    </button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if (session('success'))
            <div class="mb-6 p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-2xl text-emerald-800 dark:text-emerald-300 text-sm font-semibold flex items-center gap-3">
                <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
            @if($notifications->isEmpty())
                <div class="py-20 text-center px-4">
                    <div class="w-20 h-20 mx-auto rounded-3xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 flex items-center justify-center mb-4">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-800 dark:text-slate-200">Không có thông báo nào</h3>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1 max-w-sm mx-auto">
                        Mọi thông báo cập nhật về sách, đơn thuê và gói VIP sẽ xuất hiện tại đây khi phát sinh sự kiện mới.
                    </p>
                    <div class="mt-6">
                        <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-bold text-xs shadow-xs hover:bg-slate-800 dark:hover:bg-slate-100 transition">
                            <span>Khám phá kho sách ngay</span>
                        </a>
                    </div>
                </div>
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-800/80">
                    @foreach($notifications as $item)
                        <div class="p-4 sm:p-5 flex items-start gap-3.5 sm:gap-4 transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-850 {{ !$item->is_read ? 'bg-indigo-50/25 dark:bg-indigo-950/20' : '' }}">
                            <!-- Icon theo loại thông báo -->
                            <div class="w-11 h-11 rounded-2xl shrink-0 flex items-center justify-center text-lg shadow-2xs border
                                @if($item->type === 'rental') bg-amber-50 dark:bg-amber-950/50 border-amber-200/80 dark:border-amber-800/60 text-amber-600
                                @elseif($item->type === 'vip') bg-orange-50 dark:bg-orange-950/50 border-orange-200/80 dark:border-orange-800/60 text-orange-600
                                @elseif($item->type === 'borrow' || $item->type === 'return') bg-emerald-50 dark:bg-emerald-950/50 border-emerald-200/80 dark:border-emerald-800/60 text-emerald-600
                                @elseif($item->type === 'overdue') bg-rose-50 dark:bg-rose-950/50 border-rose-200/80 dark:border-rose-800/60 text-rose-600
                                @else bg-indigo-50 dark:bg-indigo-950/50 border-indigo-200/80 dark:border-indigo-800/60 text-indigo-600
                                @endif">
                                @if($item->type === 'rental') 📖
                                @elseif($item->type === 'vip') 👑
                                @elseif($item->type === 'borrow') ✅
                                @elseif($item->type === 'return') 📦
                                @elseif($item->type === 'overdue') ⏰
                                @else 🔔
                                @endif
                            </div>

                            <!-- Nội dung thông báo -->
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1 mb-1">
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-sm font-bold text-slate-700 dark:text-white">{{ $item->title }}</h4>
                                        @if(!$item->is_read)
                                            <span class="w-2 h-2 rounded-full bg-indigo-600 shrink-0"></span>
                                        @endif
                                    </div>
                                    <span class="text-xs text-slate-400 dark:text-slate-500 whitespace-nowrap">
                                        {{ $item->created_at ? $item->created_at->diffForHumans() : 'Vừa xong' }}
                                    </span>
                                </div>

                                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed mb-3">
                                    {{ $item->message }}
                                </p>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if($item->link)
                                        <a href="{{ $item->link }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 transition">
                                            <span>Xem chi tiết</span>
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        </a>
                                    @endif

                                    @if(!$item->is_read)
                                        <form action="{{ route('notifications.read', $item) }}" method="POST" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-medium text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                                Đánh dấu đã đọc
                                            </button>
                                        </form>
                                    @endif

                                    <form action="{{ route('notifications.destroy', $item) }}" method="POST" class="inline ml-auto" onsubmit="return confirm('Bạn có chắc muốn xóa thông báo này?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 transition" title="Xóa thông báo">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($notifications->hasPages())
                    <div class="p-4 border-t border-slate-100 dark:border-slate-800">
                        {{ $notifications->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
