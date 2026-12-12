@extends('layouts.app')

@section('title', 'Quản lý Mượn - Trả sách - THƯ VIỆN')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6" x-data="{ 
    addModalOpen: false,
    borrowDate: '{{ date('Y-m-d') }}',
    calculateDueDate(dateStr) {
        if (!dateStr) return '';
        const parts = dateStr.split('-');
        if (parts.length !== 3) return '';
        const d = new Date(parts[0], parts[1] - 1, parts[2]);
        d.setDate(d.getDate() + 2);
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    },
    get dueDate() {
        return this.calculateDueDate(this.borrowDate);
    }
}"
x-init="$watch('addModalOpen', val => { document.body.classList.toggle('overflow-hidden', val); if (!val && window.cleanupAllModalsAndBackdrops) window.cleanupAllModalsAndBackdrops(); })">
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center gap-2 text-xs font-medium text-slate-400 dark:text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('dashboard') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors flex items-center gap-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span>Trang chủ</span>
        </a>
        <span>/</span>
        <span class="text-slate-700 dark:text-slate-200 font-semibold">Mượn - trả</span>
    </nav>

    <!-- Page Header & Action CTA -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-2 border-b border-slate-200/60 dark:border-slate-800">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-700 dark:text-white tracking-tight">Quản lý Mượn - Trả sách</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Theo dõi nhật ký mượn, gia hạn sách và xác nhận ngày trả sách của độc giả.</p>
        </div>

        <div>
            <button @click="addModalOpen = true" class="inline-flex items-center gap-2 px-5 py-2.5 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white border border-transparent rounded-xl font-bold text-xs uppercase tracking-wider focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900 shadow-md shadow-slate-900/10 hover:scale-[1.02] transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tạo phiếu mượn</span>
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
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <a href="{{ route('borrowings.index') }}" class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between hover:shadow-md transition {{ empty($status) ? 'ring-2 ring-slate-900 dark:ring-slate-400' : '' }}">
            <div>
                <div class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Tổng lượt mượn</div>
                <div class="text-3xl font-extrabold text-slate-700 dark:text-white mt-1">{{ $stats['total'] }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
            </div>
        </a>

        <a href="{{ route('borrowings.index', ['status' => 'Đang mượn']) }}" class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between hover:shadow-md transition {{ $status === 'Đang mượn' ? 'ring-2 ring-emerald-500' : '' }}">
            <div>
                <div class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Đang mượn sách</div>
                <div class="text-3xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ $stats['borrowing'] }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
            </div>
        </a>

        <a href="{{ route('borrowings.index', ['status' => 'Đã trả']) }}" class="bg-white dark:bg-slate-900 p-5 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center justify-between hover:shadow-md transition {{ $status === 'Đã trả' ? 'ring-2 ring-teal-500' : '' }}">
            <div>
                <div class="text-xs font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Đã hoàn trả</div>
                <div class="text-3xl font-extrabold text-teal-600 dark:text-teal-400 mt-1">{{ $stats['returned'] }}</div>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-teal-50 dark:bg-teal-950/60 text-teal-600 dark:text-teal-400 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </a>
    </div>

    <!-- Filter Pills -->
    <div class="flex items-center gap-2">
        <a href="{{ route('borrowings.index') }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ empty($status) ? 'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900 shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800' }}">
            Tất cả phiếu mượn ({{ $stats['total'] }})
        </a>
        <a href="{{ route('borrowings.index', ['status' => 'Đang mượn']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $status === 'Đang mượn' ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800' }}">
            Đang mượn ({{ $stats['borrowing'] }})
        </a>
        <a href="{{ route('borrowings.index', ['status' => 'Đã trả']) }}" class="px-4 py-2 rounded-xl text-xs font-bold transition {{ $status === 'Đã trả' ? 'bg-teal-600 text-white shadow-xs' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 border border-slate-200 dark:border-slate-800' }}">
            Đã trả ({{ $stats['returned'] }})
        </a>
    </div>

    <!-- Main Borrowings Table -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/50 flex items-center justify-between">
            <h2 class="font-bold text-slate-800 dark:text-slate-100 text-base flex items-center gap-2">
                <svg class="w-5 h-5 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                <span>Nhật ký Mượn - Trả sách</span>
            </h2>
            <span class="text-xs text-slate-400 dark:text-slate-500 font-medium">Hiển thị {{ $borrowings->count() }} lượt mượn</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50/80 dark:bg-slate-800/80 text-xs uppercase font-bold text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800 tracking-wider">
                    <tr>
                        <th scope="col" class="px-6 py-4">Độc giả</th>
                        <th scope="col" class="px-6 py-4">Tên sách</th>
                        <th scope="col" class="px-6 py-4">Ngày mượn</th>
                        <th scope="col" class="px-6 py-4">Hạn trả</th>
                        <th scope="col" class="px-6 py-4">Ngày trả</th>
                        <th scope="col" class="px-6 py-4">Trạng thái</th>
                        <th scope="col" class="px-6 py-4 text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 font-medium">
                    @forelse ($borrowings as $item)
                        <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/50 transition-colors duration-150">
                            <td class="px-6 py-4 font-bold text-slate-700 dark:text-white">
                                {{ $item->reader_name }}
                            </td>
                            <td class="px-6 py-4 font-bold text-slate-700 dark:text-white">
                                {{ $item->book_title }}
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-slate-600 dark:text-slate-400">
                                {{ \Carbon\Carbon::parse($item->borrow_date)->format('d/m/Y') }}
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-slate-600 dark:text-slate-400">
                                {{ \Carbon\Carbon::parse($item->due_date)->format('d/m/Y') }}
                            </td>
                            <td class="px-6 py-4 font-mono text-xs text-slate-600 dark:text-slate-400">
                                @if ($item->return_date)
                                    <span class="text-emerald-700 dark:text-emerald-400 font-bold">{{ \Carbon\Carbon::parse($item->return_date)->format('d/m/Y') }}</span>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500 italic">Chưa trả</span>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                @if ($item->status === 'Đang mượn')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border border-gray-200 dark:border-slate-700 bg-gray-100 dark:bg-slate-800 text-[#2D3748] dark:text-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 dark:bg-emerald-400 shadow-[0_0_6px_rgba(52,211,153,0.8)] animate-pulse"></span>
                                        {{ $item->status }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold border border-gray-200 dark:border-slate-700 bg-gray-100 dark:bg-slate-800 text-[#2D3748] dark:text-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-teal-500 dark:bg-teal-400 shadow-[0_0_6px_rgba(45,212,191,0.8)]"></span>
                                        {{ $item->status }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if ($item->status === 'Đang mượn')
                                        <form action="{{ route('borrowings.return', $item) }}" method="POST">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex items-center gap-1 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-xs transition" title="Xác nhận đã trả sách">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                <span>Xác nhận trả</span>
                                            </button>
                                        </form>
                                    @endif

                                    <form action="{{ route('borrowings.destroy', $item) }}" method="POST" onsubmit="return confirm('Bạn có chắc chắn muốn xóa bản ghi này?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1.5 text-slate-400 dark:text-slate-500 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg transition" title="Xóa bản ghi">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">
                                <p class="font-semibold text-slate-600 dark:text-slate-300">Chưa có thông tin mượn - trả sách</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($borrowings->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                {{ $borrowings->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tạo Phiếu Mượn -->
    <template x-teleport="body">
        <div x-show="addModalOpen" 
             x-cloak
             style="display: none;" 
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             aria-labelledby="borrowing-modal-title" 
             role="dialog" 
             aria-modal="true"
             @keydown.escape.window="addModalOpen = false">
        
        <!-- Backdrop -->
        <div x-show="addModalOpen" 
             x-transition:enter="transition-opacity ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="addModalOpen = false" 
             class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

        <!-- Modal Dialog Panel -->
        <div x-show="addModalOpen"
             x-transition:enter="transition ease-out duration-300 transform"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-200 transform"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="relative z-10 w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-2xl text-left shadow-2xl border border-slate-200 dark:border-slate-800">
            <form action="{{ route('borrowings.store') }}" method="POST">
                    @csrf
                    <div class="bg-slate-900 dark:bg-slate-800 px-6 py-4 flex items-center justify-between text-white border-b border-slate-800 dark:border-slate-700">
                        <h3 class="font-bold text-lg flex items-center gap-2">
                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Tạo Phiếu Mượn Sách Mới</span>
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
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Tên sách <span class="text-rose-500">*</span></label>
                            <input type="text" name="book_title" required placeholder="Nhập tên sách cho mượn..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20">
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Ngày mượn <span class="text-rose-500">*</span></label>
                                <input type="date" 
                                       name="borrow_date" 
                                       x-model="borrowDate" 
                                       value="{{ date('Y-m-d') }}" 
                                       required 
                                       class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1 flex items-center justify-between">
                                    <span>Hạn trả <span class="text-rose-500">*</span></span>
                                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">Cố định 2 ngày</span>
                                </label>
                                <input type="date" 
                                       name="due_date" 
                                       :value="dueDate" 
                                       value="{{ date('Y-m-d', strtotime('+2 days')) }}" 
                                       readonly 
                                       required 
                                       class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800/80 text-slate-600 dark:text-slate-300 placeholder-slate-400 dark:placeholder-slate-500 text-sm cursor-not-allowed select-none transition" 
                                       title="Hạn trả được cố định tự động là 2 ngày kể từ ngày mượn">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Ghi chú</label>
                            <textarea name="note" rows="3" placeholder="Nhập tình trạng sách khi giao..." class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20"></textarea>
                        </div>
                    </div>

                    <div class="bg-slate-50 dark:bg-slate-800/50 px-6 py-3 border-t border-slate-200/80 dark:border-slate-700/60 flex items-center justify-end gap-3">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">Hủy bỏ</button>
                        <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white rounded-xl text-xs font-bold shadow-sm transition cursor-pointer">Tạo phiếu</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection
