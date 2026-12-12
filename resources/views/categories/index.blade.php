@extends('layouts.app')

@section('title', 'Quản lý Danh mục - THƯ VIỆN GENZ')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6" x-data="{
    addModalOpen: false,
    editModalOpen: false,
    deleteModalOpen: false,
    deleteTarget: {
        id: null,
        name: '',
        booksCount: 0,
        actionUrl: ''
    },
    reorderStatus: 'idle',
    dragSrcEl: null,
    newCategory: {
        name: '',
        slug: '',
        description: '',
        isCustomSlug: false
    },
    currentEdit: {
        id: '',
        name: '',
        slug: '',
        description: '',
        isCustomSlug: true,
        actionUrl: ''
    },
    generateSlug(text) {
        if (!text) return '';
        return text
            .toString()
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/[đĐ]/g, 'd')
            .replace(/[^a-z0-9\s-]/g, '')
            .trim()
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
    },
    onAddNameChange() {
        if (!this.newCategory.isCustomSlug) {
            this.newCategory.slug = this.generateSlug(this.newCategory.name);
        }
    },
    onEditNameChange() {
        if (!this.currentEdit.isCustomSlug) {
            this.currentEdit.slug = this.generateSlug(this.currentEdit.name);
        }
    },
    openAdd() {
        this.newCategory = {
            name: '',
            slug: '',
            description: '',
            isCustomSlug: false
        };
        this.addModalOpen = true;
    },
    openEdit(item, url) {
        this.currentEdit = {
            id: item.id,
            name: item.name,
            slug: item.slug || '',
            description: item.description || '',
            isCustomSlug: true,
            actionUrl: url
        };
        this.editModalOpen = true;
    },
    openDelete(item, url) {
        this.deleteTarget = {
            id: item.id,
            name: item.name,
            booksCount: item.products_count || 0,
            actionUrl: url
        };
        this.deleteModalOpen = true;
    },
    handleDragStart(e) {
        this.dragSrcEl = e.currentTarget;
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', e.currentTarget.getAttribute('data-id'));
        setTimeout(() => {
            if (this.dragSrcEl) {
                this.dragSrcEl.classList.add('opacity-40', 'bg-slate-100', 'dark:bg-slate-800');
            }
        }, 0);
    },
    handleDragOver(e) {
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';
        return false;
    },
    handleDragEnter(e) {
        const row = e.currentTarget;
        if (row !== this.dragSrcEl) {
            row.classList.add('border-t-2', 'border-slate-500', 'bg-slate-100/50', 'dark:bg-slate-800/50');
        }
    },
    handleDragLeave(e) {
        const row = e.currentTarget;
        row.classList.remove('border-t-2', 'border-slate-500', 'bg-slate-100/50', 'dark:bg-slate-800/50');
    },
    handleDrop(e) {
        e.stopPropagation();
        e.preventDefault();
        const targetRow = e.currentTarget;
        targetRow.classList.remove('border-t-2', 'border-slate-500', 'bg-slate-100/50', 'dark:bg-slate-800/50');

        if (this.dragSrcEl && this.dragSrcEl !== targetRow) {
            const tbody = targetRow.parentNode;
            const rows = Array.from(tbody.querySelectorAll('.category-row'));
            const srcIndex = rows.indexOf(this.dragSrcEl);
            const targetIndex = rows.indexOf(targetRow);

            if (srcIndex < targetIndex) {
                tbody.insertBefore(this.dragSrcEl, targetRow.nextSibling);
            } else {
                tbody.insertBefore(this.dragSrcEl, targetRow);
            }

            this.updateOrderAndPersist();
        }
        return false;
    },
    handleDragEnd(e) {
        if (this.dragSrcEl) {
            this.dragSrcEl.classList.remove('opacity-40', 'bg-slate-100', 'dark:bg-slate-800');
            this.dragSrcEl = null;
        }
        document.querySelectorAll('.category-row').forEach(row => {
            row.classList.remove('border-t-2', 'border-slate-500', 'bg-slate-100/50', 'dark:bg-slate-800/50', 'opacity-40', 'bg-slate-100', 'dark:bg-slate-800');
        });
    },
    async updateOrderAndPersist() {
        const tbody = document.getElementById('categories-tbody');
        if (!tbody) return;

        const rows = Array.from(tbody.querySelectorAll('.category-row'));
        const ids = [];

        rows.forEach((row, index) => {
            const id = row.getAttribute('data-id');
            if (id) ids.push(parseInt(id, 10));

            const sttEl = row.querySelector('.row-stt');
            if (sttEl) {
                sttEl.textContent = (index + 1).toString();
            }
        });

        this.reorderStatus = 'saving';

        try {
            const response = await fetch('{{ route('categories.reorder') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ order: ids })
            });

            const data = await response.json();
            if (data.success) {
                this.reorderStatus = 'success';
                setTimeout(() => {
                    if (this.reorderStatus === 'success') {
                        this.reorderStatus = 'idle';
                    }
                }, 2500);
            } else {
                this.reorderStatus = 'error';
            }
        } catch (err) {
            this.reorderStatus = 'error';
        }
    }
}"
x-init="$watch('addModalOpen', val => { document.body.classList.toggle('overflow-hidden', val || editModalOpen || deleteModalOpen); }); $watch('editModalOpen', val => { document.body.classList.toggle('overflow-hidden', val || addModalOpen || deleteModalOpen); }); $watch('deleteModalOpen', val => { document.body.classList.toggle('overflow-hidden', val || addModalOpen || editModalOpen); });">
    
    <!-- Breadcrumb Navigation -->
    <nav class="flex items-center gap-2 text-xs font-medium text-slate-400 dark:text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('dashboard') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors flex items-center gap-1">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span>Trang chủ</span>
        </a>
        <span>/</span>
        <span class="text-slate-700 dark:text-slate-200 font-semibold">Quản lý Danh mục</span>
    </nav>

    <!-- Page Header & Action CTA -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-2 border-b border-slate-200/60 dark:border-slate-800">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-700 dark:text-white tracking-tight">Quản lý Danh mục sách</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-700/60">Admin</span>
            </div>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Phân loại kho sách theo từng thể loại, chuyên ngành để độc giả dễ dàng tìm kiếm và mượn sách.</p>
        </div>

        <div>
            <button @click="openAdd()" class="inline-flex items-center gap-2 px-5 py-2.5 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white border border-transparent rounded-xl font-bold text-xs uppercase tracking-wider focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 dark:focus:ring-offset-slate-900 shadow-md shadow-slate-900/10 hover:scale-[1.02] transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Thêm danh mục</span>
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

    @if ($errors->any())
        <div class="flex items-start gap-3 p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200/80 dark:border-rose-800 rounded-2xl text-rose-800 dark:text-rose-300 text-sm shadow-xs animate-fade-in">
            <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 mt-0.5">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <div>
                <div class="font-bold mb-1">Đã xảy ra lỗi:</div>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <!-- Category Grid / Table -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/50 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <h2 class="font-bold text-slate-800 dark:text-slate-100 text-base flex items-center gap-2">
                    <svg class="w-5 h-5 text-slate-700 dark:text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Tất cả thể loại & danh mục</span>
                </h2>
                <span class="text-xs text-slate-400 dark:text-slate-500 font-medium">({{ $categories->count() }} danh mục)</span>
            </div>

            <!-- Trạng thái lưu thứ tự & Hướng dẫn kéo thả -->
            <div class="flex items-center gap-2">
                <div x-show="reorderStatus === 'saving'" style="display: none;" class="flex items-center gap-1.5 px-3 py-1 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 rounded-full text-xs font-semibold text-amber-700 dark:text-amber-300 animate-pulse">
                    <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span>Đang lưu thứ tự...</span>
                </div>

                <div x-show="reorderStatus === 'success'" style="display: none;" class="flex items-center gap-1.5 px-3 py-1 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 rounded-full text-xs font-semibold text-emerald-700 dark:text-emerald-300 animate-fade-in">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Đã lưu vị trí mới!</span>
                </div>

                <div x-show="reorderStatus === 'error'" style="display: none;" class="flex items-center gap-1.5 px-3 py-1 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 rounded-full text-xs font-semibold text-rose-700 dark:text-rose-300 animate-fade-in">
                    <span>Lỗi khi lưu vị trí, vui lòng thử lại!</span>
                </div>

                <span class="text-xs text-slate-400 dark:text-slate-500 hidden sm:inline-flex items-center gap-1.5 bg-slate-100/80 dark:bg-slate-800/80 px-2.5 py-1 rounded-lg">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="currentColor" viewBox="0 0 20 20"><path d="M7 4a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0zM7 16a2 2 0 11-4 0 2 2 0 014 0zM17 4a2 2 0 11-4 0 2 2 0 014 0zM17 10a2 2 0 11-4 0 2 2 0 014 0zM17 16a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    Nhấn giữ & kéo hàng để đổi thứ tự
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50/80 dark:bg-slate-800/80 text-xs uppercase font-bold text-slate-500 dark:text-slate-400 border-b border-slate-200/80 dark:border-slate-800 tracking-wider">
                    <tr>
                        <th scope="col" class="w-12 px-3 py-4 text-center">
                            <span class="sr-only">Thứ tự kéo thả</span>
                        </th>
                        <th scope="col" class="w-16 px-4 py-4 text-center">STT</th>
                        <th scope="col" class="px-6 py-4">Tên danh mục</th>
                        <th scope="col" class="px-6 py-4">Đường dẫn (Slug)</th>
                        <th scope="col" class="px-6 py-4">Mô tả</th>
                        <th scope="col" class="px-6 py-4 text-center">Số lượng sách</th>
                        <th scope="col" class="px-6 py-4 text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody id="categories-tbody" class="divide-y divide-slate-100 dark:divide-slate-800 font-medium">
                    @forelse ($categories as $index => $cat)
                        <tr class="category-row hover:bg-slate-50/70 dark:hover:bg-slate-800/50 transition-colors duration-150 cursor-grab active:cursor-grabbing group"
                            draggable="true"
                            data-id="{{ $cat->id }}"
                            @dragstart="handleDragStart($event)"
                            @dragover="handleDragOver($event)"
                            @dragenter="handleDragEnter($event)"
                            @dragleave="handleDragLeave($event)"
                            @drop="handleDrop($event)"
                            @dragend="handleDragEnd($event)">
                            
                            <!-- Icon 6 chấm ⋮⋮ kéo thả -->
                            <td class="w-12 px-3 py-4 text-center text-slate-300 dark:text-slate-600 group-hover:text-slate-700 dark:group-hover:text-white transition-colors" title="Nhấn giữ và kéo để đổi thứ tự">
                                <div class="p-1 rounded-md inline-flex items-center justify-center hover:bg-slate-100 dark:hover:bg-slate-800">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M7 4a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0zM7 16a2 2 0 11-4 0 2 2 0 014 0zM17 4a2 2 0 11-4 0 2 2 0 014 0zM17 10a2 2 0 11-4 0 2 2 0 014 0zM17 16a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                    </svg>
                                </div>
                            </td>

                            <!-- Cột STT -->
                            <td class="w-16 px-4 py-4 text-center">
                                <span class="row-stt font-mono text-xs font-bold text-slate-500 dark:text-slate-400 bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-md">{{ $index + 1 }}</span>
                            </td>

                            <!-- Tên danh mục -->
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-700 dark:text-white flex items-center gap-2">
                                    <div class="w-2.5 h-2.5 rounded-full bg-indigo-500"></div>
                                    <span>{{ $cat->name }}</span>
                                </div>
                            </td>

                            <!-- Đường dẫn (Slug) -->
                            <td class="px-6 py-4 text-slate-500 dark:text-slate-400 font-mono text-xs">
                                <span class="bg-slate-100 dark:bg-slate-800 px-2.5 py-1 rounded-md text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">{{ $cat->slug }}</span>
                            </td>

                            <!-- Mô tả -->
                            <td class="px-6 py-4 text-slate-600 dark:text-slate-400 max-w-sm">
                                {{ $cat->description ?: 'Chưa có mô tả chi tiết.' }}
                            </td>

                            <!-- Số lượng sách trong thể loại -->
                            <td class="px-6 py-4 text-center">
                                @if ($cat->products_count > 0)
                                    <a href="{{ route('products.index', ['category' => $cat->slug]) }}" 
                                       class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800 hover:bg-blue-100 dark:hover:bg-blue-900/60 transition"
                                       title="Xem các sách thuộc thể loại này">
                                        <svg class="w-3.5 h-3.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                        <span>{{ $cat->products_count }} cuốn</span>
                                    </a>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium text-slate-400 dark:text-slate-500 bg-slate-100 dark:bg-slate-800">
                                        0 cuốn
                                    </span>
                                @endif
                            </td>

                            <!-- Thao tác (không kéo thả khi tương tác với nút) -->
                            <td class="px-6 py-4 text-center" draggable="false" @mousedown.stop>
                                <div class="flex items-center justify-center gap-2">
                                    <button @click="openEdit({{ json_encode($cat) }}, '{{ route('categories.update', $cat) }}')" class="p-1.5 text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-lg transition cursor-pointer" title="Chỉnh sửa danh mục">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </button>

                                    <button type="button" 
                                            @click="openDelete({{ json_encode($cat) }}, '{{ route('categories.destroy', $cat) }}')" 
                                            class="p-1.5 text-slate-400 dark:text-slate-500 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 rounded-lg transition cursor-pointer" 
                                            title="Xóa danh mục">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-slate-400 dark:text-slate-500">
                                <div class="flex flex-col items-center justify-center">
                                    <svg class="w-12 h-12 text-slate-300 dark:text-slate-600 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                    <p class="font-semibold text-slate-600 dark:text-slate-300">Chưa có danh mục sách nào</p>
                                    <button @click="openAdd()" class="mt-3 inline-flex items-center gap-1.5 px-4 py-2 bg-slate-900 text-white rounded-xl text-xs font-bold hover:bg-black transition cursor-pointer">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        <span>Tạo danh mục đầu tiên</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Thêm Danh Mục Mới -->
    <template x-teleport="body">
        <div x-show="addModalOpen" 
             x-cloak
             style="display: none;" 
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             aria-labelledby="add-category-modal-title"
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
                <form action="{{ route('categories.store') }}" method="POST">
                    @csrf
                    <div class="bg-slate-900 dark:bg-slate-800 px-6 py-4 flex items-center justify-between text-white border-b border-slate-800 dark:border-slate-700">
                        <h3 class="font-bold text-lg flex items-center gap-2">
                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Thêm Danh Mục Mới</span>
                        </h3>
                        <button type="button" @click="addModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">
                                Tên danh mục <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   name="name" 
                                   x-model="newCategory.name" 
                                   @input="onAddNameChange()" 
                                   required 
                                   placeholder="Ví dụ: Trinh thám, Kinh tế, Lập trình..." 
                                   class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                                    Đường dẫn (Slug) <span class="text-rose-500">*</span>
                                </label>
                                <button type="button" 
                                        @click="newCategory.slug = generateSlug(newCategory.name); newCategory.isCustomSlug = false;" 
                                        class="text-[11px] font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-1 cursor-pointer transition"
                                        title="Tự động tạo lại Slug theo tên danh mục">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>Tạo lại theo tên</span>
                                </button>
                            </div>
                            <input type="text" 
                                   name="slug" 
                                   x-model="newCategory.slug" 
                                   @input="newCategory.isCustomSlug = true" 
                                   required 
                                   placeholder="trinh-tham" 
                                   class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white font-mono text-xs placeholder-slate-400 dark:placeholder-slate-500 focus:border-slate-500 focus:ring-slate-500/20">
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">Tự động sinh URL-friendly slug khi nhập tên. Bạn cũng có thể tùy chỉnh theo ý muốn.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Mô tả ngắn</label>
                            <textarea name="description" 
                                      x-model="newCategory.description" 
                                      rows="3" 
                                      placeholder="Mô tả tóm tắt về thể loại sách này..." 
                                      class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20"></textarea>
                        </div>
                    </div>

                    <div class="bg-slate-50 dark:bg-slate-800/50 px-6 py-3 border-t border-slate-200/80 dark:border-slate-700/60 flex items-center justify-end gap-3">
                        <button type="button" @click="addModalOpen = false" class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">Hủy bỏ</button>
                        <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white rounded-xl text-xs font-bold shadow-sm transition cursor-pointer">Lưu danh mục</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <!-- Modal Sửa Danh Mục -->
    <template x-teleport="body">
        <div x-show="editModalOpen" 
             x-cloak
             style="display: none;" 
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             aria-labelledby="edit-category-modal-title"
             role="dialog"
             aria-modal="true"
             @keydown.escape.window="editModalOpen = false">
            
            <!-- Backdrop -->
            <div x-show="editModalOpen" 
                 x-transition:enter="transition-opacity ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="editModalOpen = false" 
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

            <!-- Modal Dialog Panel -->
            <div x-show="editModalOpen"
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="relative z-10 w-full max-w-lg max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-2xl text-left shadow-2xl border border-slate-200 dark:border-slate-800">
                <form :action="currentEdit.actionUrl" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="bg-slate-900 dark:bg-slate-800 px-6 py-4 flex items-center justify-between text-white border-b border-slate-800 dark:border-slate-700">
                        <h3 class="font-bold text-lg flex items-center gap-2">
                            <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Chỉnh sửa Danh Mục</span>
                        </h3>
                        <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-white transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">
                                Tên danh mục <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" 
                                   name="name" 
                                   x-model="currentEdit.name" 
                                   @input="onEditNameChange()"
                                   required 
                                   class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                                    Đường dẫn (Slug) <span class="text-rose-500">*</span>
                                </label>
                                <button type="button" 
                                        @click="currentEdit.slug = generateSlug(currentEdit.name); currentEdit.isCustomSlug = false;" 
                                        class="text-[11px] font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-1 cursor-pointer transition"
                                        title="Tạo lại Slug theo tên danh mục">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    <span>Tạo lại theo tên</span>
                                </button>
                            </div>
                            <input type="text" 
                                   name="slug" 
                                   x-model="currentEdit.slug" 
                                   @input="currentEdit.isCustomSlug = true"
                                   required 
                                   placeholder="slug-danh-muc" 
                                   class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white font-mono text-xs placeholder-slate-400 dark:placeholder-slate-500 focus:border-slate-500 focus:ring-slate-500/20">
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">Đường dẫn URL của danh mục dùng để phân loại và lọc sách.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1">Mô tả ngắn</label>
                            <textarea name="description" 
                                      rows="3" 
                                      x-model="currentEdit.description" 
                                      class="w-full rounded-xl border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:border-slate-500 focus:ring-slate-500/20"></textarea>
                        </div>
                    </div>

                    <div class="bg-slate-50 dark:bg-slate-800/50 px-6 py-3 border-t border-slate-200/80 dark:border-slate-700/60 flex items-center justify-end gap-3">
                        <button type="button" @click="editModalOpen = false" class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">Hủy bỏ</button>
                        <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white rounded-xl text-xs font-bold shadow-sm transition cursor-pointer">Cập nhật</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    <!-- Modal Xác Nhận Xóa Danh Mục -->
    <template x-teleport="body">
        <div x-show="deleteModalOpen" 
             x-cloak
             style="display: none;" 
             class="fixed inset-0 z-50 flex items-center justify-center p-4"
             aria-labelledby="delete-category-modal-title"
             role="dialog"
             aria-modal="true"
             @keydown.escape.window="deleteModalOpen = false">
            
            <!-- Backdrop -->
            <div x-show="deleteModalOpen" 
                 x-transition:enter="transition-opacity ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="deleteModalOpen = false" 
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

            <!-- Modal Panel -->
            <div x-show="deleteModalOpen"
                 x-transition:enter="transition ease-out duration-300 transform"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-200 transform"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="relative z-10 w-full max-w-md bg-white dark:bg-slate-900 rounded-2xl text-left shadow-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4">
                
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-700 dark:text-white">Xác nhận xóa danh mục</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Hành động này không thể hoàn tác.</p>
                    </div>
                </div>

                <div class="bg-slate-50 dark:bg-slate-800/60 rounded-xl p-3.5 border border-slate-200/80 dark:border-slate-700/80 text-xs text-slate-700 dark:text-slate-300 space-y-2">
                    <p>Bạn có chắc chắn muốn xóa danh mục <span class="font-bold text-slate-700 dark:text-white" x-text="deleteTarget.name"></span>?</p>
                    <template x-if="deleteTarget.booksCount > 0">
                        <div class="flex items-center gap-2 text-amber-600 dark:text-amber-400 font-medium bg-amber-50 dark:bg-amber-950/40 p-2 rounded-lg border border-amber-200/60 dark:border-amber-800/60">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Danh mục này hiện có <strong x-text="deleteTarget.booksCount"></strong> cuốn sách. Các sách sẽ được chuyển về trạng thái 'Chưa phân loại'.</span>
                        </div>
                    </template>
                </div>

                <form :action="deleteTarget.actionUrl" method="POST" class="flex items-center justify-end gap-3 pt-2">
                    @csrf
                    @method('DELETE')
                    <button type="button" @click="deleteModalOpen = false" class="px-4 py-2 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 rounded-xl text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">Hủy</button>
                    <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-sm transition cursor-pointer">Xóa danh mục</button>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection
