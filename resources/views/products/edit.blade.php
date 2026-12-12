@extends('layouts.app') 
 
@section('title', 'Chỉnh sửa: ' . $product->name . ' - THƯ VIỆN') 
 
@section('content') 
    <div class="max-w-3xl mx-auto px-4 sm:px-6 space-y-6"> 
        <!-- Breadcrumb Navigation --> 
        <nav class="flex items-center gap-2 text-xs font-medium text-slate-400" aria-label="Breadcrumb"> 
            <a href="{{ route('dashboard') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Trang chủ</span>
            </a> 
            <span>/</span> 
            <a href="{{ route('products.index') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors">Sách</a>
            <span>/</span>
            <span class="text-slate-700 dark:text-slate-300 font-semibold">Chỉnh sửa #{{ $product->id }}</span> 
        </nav> 

        <div class="bg-white dark:bg-slate-900 p-6 sm:p-8 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs transition-colors"> 
            <div class="flex items-center gap-3 pb-5 mb-6 border-b border-slate-100 dark:border-slate-800">
                <div class="w-10 h-10 rounded-2xl bg-amber-50 dark:bg-slate-800 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                </div>
                <div>
                    <h1 class="text-xl font-extrabold text-slate-700 dark:text-white tracking-tight">Chỉnh sửa thông tin sách #{{ $product->id }}</h1> 
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Cập nhật thông tin, giá bán và số lượng ấn phẩm</p>
                </div>
            </div>
     
            <form action="{{ route('products.update', $product->id) }}" method="POST" enctype="multipart/form-data" class="space-y-6"> 
                @csrf 
                @method('PUT') 
     
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div> 
                        <label for="name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Tên sách / Sản phẩm <span class="text-rose-500">*</span></label> 
                        <input type="text" name="name" id="name" value="{{ old('name', $product->name) }}" required class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 font-semibold"> 
                        @error('name') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                    </div> 

                    <div>
                        <label for="category_id" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Danh mục thể loại</label>
                        <select name="category_id" id="category_id" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400">
                            <option value="">-- Chưa phân loại --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $product->category_id) == $cat->id ? 'selected' : '' }}>
                                    {{ $cat->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror
                    </div>
                </div> 

                <!-- Ô Cập nhật Hình ảnh sản phẩm (Image Upload with Current & New Preview) -->
                <div x-data="{
                    newImageUrl: null,
                    fileChosen(event) {
                        const file = event.target.files[0];
                        if (file) {
                            this.newImageUrl = URL.createObjectURL(file);
                        }
                    },
                    clearNewImage() {
                        this.newImageUrl = null;
                        document.getElementById('image').value = '';
                    }
                }">
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Hình ảnh bìa sách / sản phẩm</label>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-5">
                        <!-- Hiện ảnh cũ nếu có hoặc ảnh preview mới -->
                        <div class="shrink-0 flex items-center gap-3">
                            <template x-if="newImageUrl">
                                <div class="relative w-24 h-32 rounded-xl overflow-hidden border-2 border-slate-900 dark:border-white shadow-md">
                                    <img :src="newImageUrl" class="w-full h-full object-cover">
                                    <span class="absolute bottom-0 inset-x-0 bg-slate-900/90 text-white text-[9px] font-bold text-center py-0.5">Ảnh mới</span>
                                    <button type="button" @click="clearNewImage()" class="absolute top-1 right-1 p-1 bg-rose-600 text-white rounded-full hover:bg-rose-700 shadow transition" title="Hủy ảnh mới">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!newImageUrl">
                                <div>
                                    @if ($product->image_url)
                                        <div class="relative w-24 h-32 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 shadow-sm">
                                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                            <span class="absolute bottom-0 inset-x-0 bg-slate-900/70 text-white text-[9px] font-bold text-center py-0.5">Ảnh hiện tại</span>
                                        </div>
                                    @else
                                        <div class="w-24 h-32 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex flex-col items-center justify-center text-slate-400 dark:text-slate-500">
                                            <svg class="w-8 h-8 mb-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            <span class="text-[10px] font-semibold">Chưa có ảnh</span>
                                        </div>
                                    @endif
                                </div>
                            </template>
                        </div>

                        <!-- Vùng bấm tải ảnh mới -->
                        <label for="image" class="flex-1 flex flex-col items-center justify-center border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-slate-500 dark:hover:border-slate-400 rounded-2xl p-5 cursor-pointer bg-slate-50/50 dark:bg-slate-800/50 hover:bg-slate-100/50 dark:hover:bg-slate-800/80 transition">
                            <div class="w-10 h-10 rounded-full bg-amber-50 dark:bg-slate-800 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-2">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300">Tải lên hình ảnh bìa mới</span>
                            <span class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">Chọn tệp để thay đổi ảnh bìa (hoặc để trống nếu giữ nguyên)</span>
                            <input type="file" name="image" id="image" accept="image/*" @change="fileChosen" class="hidden">
                        </label>
                    </div>
                    @error('image') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                </div>
     
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5"> 
                    <div> 
                        <label for="price" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Đơn giá bán (VNĐ) <span class="text-rose-500">*</span></label> 
                        <div class="relative">
                            <input type="number" name="price" id="price" value="{{ old('price', $product->price) }}" required min="0" step="1000" class="w-full pl-4 pr-12 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 font-semibold"> 
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-xs font-bold text-slate-400 dark:text-slate-500">₫</div>
                        </div>
                        @error('price') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                    </div> 

                    <div> 
                        <label for="rental_price_per_day" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Giá thuê/ngày (Tùy chọn)</label> 
                        <div class="relative">
                            <input type="number" name="rental_price_per_day" id="rental_price_per_day" value="{{ old('rental_price_per_day', $product->rental_price_per_day) }}" min="0" step="500" class="w-full pl-4 pr-12 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 font-semibold" placeholder="Tự tính: 5% giá bán"> 
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-xs font-bold text-slate-400 dark:text-slate-500">₫</div>
                        </div>
                        @error('rental_price_per_day') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                    </div> 

                    <div> 
                        <label for="stock" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Số lượng tồn kho</label> 
                        <input type="number" name="stock" id="stock" value="{{ old('stock', $product->stock) }}" min="0" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 font-semibold"> 
                        @error('stock') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                    </div> 
                </div> 
     
                <div> 
                    <label for="description" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Mô tả tóm tắt sách / sản phẩm</label> 
                    <textarea name="description" id="description" rows="4" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400">{{ old('description', $product->description) }}</textarea> 
                    @error('description') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                </div> 
     
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800"> 
                    <a href="{{ route('products.index') }}" class="px-5 py-2.5 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition">Quay lại</a> 
                    <button type="submit" class="px-6 py-2.5 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white text-sm font-bold rounded-xl shadow-md shadow-slate-900/10 transition">Cập nhật thay đổi</button> 
                </div> 
            </form> 
        </div> 
    </div> 
@endsection
