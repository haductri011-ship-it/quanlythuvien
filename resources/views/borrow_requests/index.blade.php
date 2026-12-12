@extends('layouts.app')

@section('title', 'Yêu cầu mượn sách - THƯ VIỆN')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6" x-data="{
    detailModalOpen: false,
    addModalOpen: false,
    currentDetail: {
        id: '',
        reader_name: '',
        book_title: '',
        request_date: '',
        status: '',
        note: ''
    },
    openDetail(item) {
        this.currentDetail = item;
        this.detailModalOpen = true;
    }
}"
x-init="$watch('detailModalOpen', val => { document.body.classList.toggle('overflow-hidden', val || addModalOpen); if (!val && !addModalOpen && window.cleanupAllModalsAndBackdrops) window.cleanupAllModalsAndBackdrops(); }); $watch('addModalOpen', val => { document.body.classList.toggle('overflow-hidden', val || detailModalOpen); if (!val && !detailModalOpen && window.cleanupAllModalsAndBackdrops) window.cleanupAllModalsAndBackdrops(); });">
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center gap-2 text-xs font-medium text-slate-400 dark:text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('dashboard') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors flex items-center gap-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span>Trang chủ</span>
        </a>
        <span>/</span>
        <span class="text-slate-700 dark:text-slate-200 font-semibold">Yêu cầu mượn</span>
    </nav>

    <!-- Page Header & Action CTA -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-2 border-b border-slate-200/60 dark:border-slate-800">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-700 dark:text-white tracking-tight">Quản lý Yêu cầu mượn sách</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Kiểm tra thông tin độc giả và phê duyệt hoặc từ chối các yêu cầu mượn sách thư viện.</p>
        </div>

        <div>
            <button @click="addModalOpen = true" class="inline-flex items-center gap-2 px-5 py-2.5 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white border border-transparent rounded-xl font-bold text-xs uppercase tracking-wider focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900 shadow-md shadow-slate-900/10 hover:scale-[1.02] transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tạo yêu cầu mượn</span>
            </button>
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

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('borrow-requests.index') }}" class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between hover:shadow-md transition {{ empty($status) ? 'ring-2 ring-slate-900 dark:ring-slate-400' : '' }}">
            <div>
                <div class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Tất cả yêu cầu</div>
                <div class="text-3xl font-extrabold text-slate-700 dark:text-white mt-1">{{ $stats['total'] }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            </div>
        </a>

        <a href="{{ route('borrow-requests.index', ['status' => 'Chờ duyệt']) }}" class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between hover:shadow-md transition {{ $status === 'Chờ duyệt' ? 'ring-2 ring-amber-500' : '' }}">
            <div>
                <div class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Chờ duyệt</div>
                <div class="text-3xl font-extrabold text-amber-600 dark:text-amber-400 mt-1">{{ $stats['pending'] }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </a>

        <a href="{{ route('borrow-requests.index', ['status' => 'Đã duyệt']) }}" class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between hover:shadow-md transition {{ $status === 'Đã duyệt' ? 'ring-2 ring-emerald-500' : '' }}">
            <div>
                <div class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Đã duyệt</div>
                <div class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ $stats['approved'] }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </a>

        <a href="{{ route('borrow-requests.index', ['status' => 'Từ chối']) }}" class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between hover:shadow-md transition {{ $status === 'Từ chối' ? 'ring-2 ring-rose-500' : '' }}">
            <div>
                <div class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Từ chối</div>
                <div class="text-3xl font-extrabold text-rose-600 dark:text-rose-400 mt-1">{{ $stats['rejected'] }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </a>
    </div>

    <!-- Filter Pills -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1">
        <a href="{{ route('borrow-requests.index') }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ empty($status) ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900 shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800' }}">
            Tất cả ({{ $stats['total'] }})
        </a>
        <a href="{{ route('borrow-requests.index', ['status' => 'Chờ duyệt']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $status === 'Chờ duyệt' ? 'bg-amber-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800' }}">
            Chờ duyệt ({{ $stats['pending'] }})
        </a>
        <a href="{{ route('borrow-requests.index', ['status' => 'Đã duyệt']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $status === 'Đã duyệt' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800' }}">
            Đã duyệt ({{ $stats['approved'] }})
        </a>
        <a href="{{ route('borrow-requests.index', ['status' => 'Từ chối']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $status === 'Từ chối' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800' }}">
            Từ chối ({{ $stats['rejected'] }})
        </a>
    </div>

    <!-- Main Table Card (Matches image specification) -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/50 flex items-center justify-between">
            <h2 class="font-bold text-slate-800 dark:text-slate-100 text-base flex items-center gap-2">
                <svg class="w-5 h-5 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                <span>Danh sách Yêu cầu mượn</span>
            </h2>
            <span class="text-xs text-slate-400 dark:text-slate-500 font-medium">Hiển thị {{ $borrowRequests->count() }} yêu cầu</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50/80 dark:bg-slate-800/80 text-xs uppercase font-bold text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800 tracking-wider">
                    <tr>
                        <th scope="col" class="px-6 py-4">Độc giả</th>
                        <th scope="col" class="px-6 py-4">Sách</th>
                        <th scope="col" class="px-6 py-4">Ngày yêu cầu</th>
                        <th scope="col" class="px-6 py-4">Trạng thái</th>
                        <th scope="col" class="px-6 py-4 text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-medium">
                    @forelse ($borrowRequests as $item)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50 transition-colors duration-150">
                            <!-- Độc giả -->
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-slate-900 dark:bg-slate-700 text-white font-bold flex items-center justify-center text-xs shadow-xs shrink-0">
                                        {{ strtoupper(mb_substr($item->reader_name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-700 dark:text-white">{{ $item->reader_name }}</div>
                                        @if($item->note)
                                             <div class="text-xs text-slate-400 dark:text-slate-500 truncate max-w-xs">{{ $item->note }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <!-- Sách -->
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                                    <svg class="w-4 h-4 text-slate-700 dark:text-slate-300 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    <span>{{ $item->book_title }}</span>
                                </div>
                            </td>

                            <!-- Ngày yêu cầu -->
                            <td class="px-6 py-4 text-slate-600 dark:text-slate-400 font-mono text-xs">
                                {{ \Carbon\Carbon::parse($item->request_date)->format('d/m/Y') }}
                            </td>

                            <!-- Trạng thái -->
                            <td class="px-6 py-4">
                                @if ($item->status === 'Chờ duyệt')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 ring-1 ring-amber-500/20 dark:ring-amber-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        {{ $item->status }}
                                    </span>
                                @elseif ($item->status === 'Đã duyệt')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 ring-1 ring-emerald-500/20 dark:ring-emerald-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        {{ $item->status }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 ring-1 ring-rose-500/20 dark:ring-rose-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        {{ $item->status }}
                                    </span>
                                @endif
                            </td>

                            <!-- Thao tác (Matches exact logic in image: Chờ duyệt -> Duyệt / Từ chối, Đã duyệt -> Xem) -->
                            <td class="px-6 py-4 text-center">
                                @if ($item->status === 'Chờ duyệt')
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- Nút Duyệt -->
                                        <form action="{{ route('borrow-requests.approve', $item) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-xs transition hover:scale-105" title="Duyệt yêu cầu mượn">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                <span>Duyệt</span>
                                            </button>
                                        </form>

                                        <!-- Nút Từ chối -->
                                        <form action="{{ route('borrow-requests.reject', $item) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 dark:hover:bg-rose-900/60 text-rose-700 dark:text-rose-300 text-xs font-bold rounded-lg border border-rose-200 dark:border-rose-900/60 transition hover:scale-105" title="Từ chối yêu cầu">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                <span>Từ chối</span>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <div class="flex items-center justify-center gap-2">
                                        <!-- Nút Xem -->
                                        <button @click="openDetail({
                                            id: '{{ $item->id }}',
                                            reader_name: '{{ addslashes($item->reader_name) }}',
                                            book_title: '{{ addslashes($item->book_title) }}',
                                            request_date: '{{ \Carbon\Carbon::parse($item->request_date)->format('d/m/Y') }}',
                                            status: '{{ $item->status }}',
                                            note: '{{ addslashes($item->note ?? 'Không có ghi chú thêm.') }}'
                                        })" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 hover:text-slate-700 dark:hover:text-white text-xs font-bold rounded-lg border border-slate-200 dark:border-slate-700 transition cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Xem</span>
                                        </button>

                                        <!-- Nút Xóa -->
                                        <form action="{{ route('borrow-requests.destroy', $item) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa yêu cầu mượn này?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg transition" title="Xóa yêu cầu">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <p class="font-semibold text-slate-600 dark:text-slate-300">Không có yêu cầu mượn sách nào</p>
                                    <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Khi độc giả gửi yêu cầu mượn, thông tin sẽ xuất hiện tại đây.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($borrowRequests->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                {{ $borrowRequests->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Xem Chi Tiết -->
    <template x-teleport="body">
        <div x-show="detailModalOpen" 
             x-cloak
             style="display: none;" 
             class="fixed inset-0 z-50 flex items-center justify-center p-4" 
             aria-labelledby="modal-title" 
             role="dialog" 
             aria-modal="true"
             @keydown.escape.window="detailModalOpen = false">
            
            <div x-show="detailModalOpen" 
                 @click="detailModalOpen = false" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0" 
                 x-transition:enter-end="opacity-100" 
                 x-transition:leave="ease-in duration-200" 
                 x-transition:leave-start="opacity-100" 
                 x-transition:leave-end="opacity-0" 
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>

            <div x-show="detailModalOpen" 
                 x-transition:enter="transition ease-out duration-300 transform" 
                 x-transition:enter-start="opacity-0 scale-95" 
                 x-transition:enter-end="opacity-100 scale-100" 
                 x-transition:leave="transition ease-in duration-200 transform" 
                 x-transition:leave-start="opacity-100 scale-100" 
                 x-transition:leave-end="opacity-0 scale-95" 
                 class="relative z-10 w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-2xl text-left shadow-2xl border border-slate-200 dark:border-slate-800">
                <div class="bg-slate-900 dark:bg-slate-800 px-6 py-4 flex items-center justify-between text-white border-b border-slate-800 dark:border-slate-700 sticky top-0 z-20">
                    <h3 class="font-bold text-lg flex items-center gap-2" id="modal-title">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Chi tiết Yêu cầu mượn sách</span>
                    </h3>
                    <button @click="detailModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <div class="bg-slate-50 dark:bg-slate-800/60 p-4 rounded-xl border border-slate-200/80 dark:border-slate-700/60 space-y-3">
                        <div class="flex justify-between items-center pb-2 border-b border-slate-200/60 dark:border-slate-700/60">
                            <span class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Độc giả</span>
                            <span class="font-bold text-slate-700 dark:text-white" x-text="currentDetail.reader_name"></span>
                        </div>
                        <div class="flex justify-between items-center pb-2 border-b border-slate-200/60 dark:border-slate-700/60">
                            <span class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Tên sách mượn</span>
                            <span class="font-bold text-slate-700 dark:text-white" x-text="currentDetail.book_title"></span>
                        </div>
                        <div class="flex justify-between items-center pb-2 border-b border-slate-200/60 dark:border-slate-700/60">
                            <span class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Ngày gửi yêu cầu</span>
                            <span class="font-mono text-slate-700 dark:text-slate-300 font-semibold" x-text="currentDetail.request_date"></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Trạng thái hiện tại</span>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200" x-text="currentDetail.status"></span>
                        </div>
                    </div>

                    <div>
                        <span class="text-xs font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider block mb-1">Ghi chú từ độc giả:</span>
                        <p class="text-sm text-slate-700 dark:text-slate-300 bg-slate-50 dark:bg-slate-800/60 p-3 rounded-xl border border-slate-200/60 dark:border-slate-700/60 min-h-[60px]" x-text="currentDetail.note"></p>
                    </div>
                </div>

                <div class="bg-slate-50 dark:bg-slate-800/50 px-6 py-3 border-t border-slate-200/80 dark:border-slate-700/60 flex justify-end sticky bottom-0">
                    <button type="button" @click="detailModalOpen = false" class="px-4 py-2 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white rounded-xl text-xs font-bold transition cursor-pointer">
                        Đóng
                    </button>
                </div>
            </div>
        </div>
    </template>

    <!-- Modal Thêm Yêu Cầu Mượn -->
    <template x-teleport="body">
        <div x-show="addModalOpen" 
             x-cloak
             style="display: none;" 
             class="fixed inset-0 z-50 flex items-center justify-center p-4" 
             aria-labelledby="modal-add-title" 
             role="dialog" 
             aria-modal="true"
             @keydown.escape.window="addModalOpen = false">
            
            <div x-show="addModalOpen" 
                 @click="addModalOpen = false" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0" 
                 x-transition:enter-end="opacity-100" 
                 x-transition:leave="ease-in duration-200" 
                 x-transition:leave-start="opacity-100" 
                 x-transition:leave-end="opacity-0" 
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs transition-opacity"></div>

            <div x-show="addModalOpen" 
                 x-transition:enter="transition ease-out duration-300 transform" 
                 x-transition:enter-start="opacity-0 scale-95" 
                 x-transition:enter-end="opacity-100 scale-100" 
                 x-transition:leave="transition ease-in duration-200 transform" 
                 x-transition:leave-start="opacity-100 scale-100" 
                 x-transition:leave-end="opacity-0 scale-95" 
                 class="relative z-10 w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-2xl text-left shadow-2xl border border-slate-200 dark:border-slate-800">
                <form action="{{ route('borrow-requests.store') }}" method="POST">
                    @csrf
                    <div class="bg-slate-900 dark:bg-slate-800 px-6 py-4 flex items-center justify-between text-white border-b border-slate-800 dark:border-slate-700 sticky top-0 z-20">
                        <h3 class="font-bold text-lg flex items-center gap-2" id="modal-add-title">
                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Tạo Yêu Cầu Mượn Mới</span>
                        </h3>
                        <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Tên độc giả <span class="text-rose-500">*</span></label>
                            <input type="text" name="reader_name" required placeholder="Nhập tên độc giả..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Tên sách muốn mượn <span class="text-rose-500">*</span></label>
                            <input type="text" name="book_title" required placeholder="Ví dụ: Dế Mèn..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Ngày yêu cầu <span class="text-rose-500">*</span></label>
                            <input type="date" name="request_date" required value="{{ date('Y-m-d') }}" class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Ghi chú (Tùy chọn)</label>
                            <textarea name="note" rows="3" placeholder="Nhập ghi chú mượn sách..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20"></textarea>
                        </div>
                    </div>

                    <div class="bg-slate-50 dark:bg-slate-800/50 px-6 py-3 border-t border-slate-200/80 dark:border-slate-700/60 flex items-center justify-end gap-3 sticky bottom-0">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                            Hủy bỏ
                        </button>
                        <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white rounded-xl text-xs font-bold shadow-sm transition cursor-pointer">
                            Lưu yêu cầu
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection
