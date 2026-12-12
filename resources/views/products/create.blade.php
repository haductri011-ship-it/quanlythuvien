@extends('layouts.app') 
 
@section('title', 'Thêm sách mới - THƯ VIỆN') 
 
@section('content') 
    <div class="max-w-3xl mx-auto px-4 sm:px-6 space-y-6" 
         x-data="{
             tab: '{{ request()->query('mode') === 'json' || $errors->has('json_data') || $errors->has('json_file') ? 'json' : 'form' }}',
             jsonInput: `[
  {
    &quot;name&quot;: &quot;Đắc Nhân Tâm (Bản tiếng Việt)&quot;,
    &quot;author&quot;: &quot;Dale Carnegie&quot;,
    &quot;category&quot;: &quot;Kỹ năng sống&quot;,
    &quot;price&quot;: 120000,
    &quot;rental_price_per_day&quot;: 3600,
    &quot;stock&quot;: 15,
    &quot;description&quot;: &quot;Tác phẩm kinh điển về nghệ thuật ứng xử và thấu hiểu con người.&quot;,
    &quot;image_url&quot;: &quot;https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=500&quot;
  },
  {
    &quot;name&quot;: &quot;Nhà Giả Kim (The Alchemist)&quot;,
    &quot;author&quot;: &quot;Paulo Coelho&quot;,
    &quot;category&quot;: &quot;Văn học&quot;,
    &quot;price&quot;: 95000,
    &quot;rental_price_per_day&quot;: 2850,
    &quot;stock&quot;: 20,
    &quot;description&quot;: &quot;Hành trình đi tìm kho báu và sứ mệnh cuộc đời của Santiago.&quot;,
    &quot;image_url&quot;: &quot;https://images.unsplash.com/photo-1512820790803-83ca734da794?w=500&quot;
  }
]`,
             parsedBooks: [],
             parseError: '',
             copied: false,
             showAiBox: false,
             rawAiText: '',
             aiLoading: false,
             aiError: '',
             init() {
                 this.parseJson();
             },
             parseJson() {
                 if (!this.jsonInput || !this.jsonInput.trim()) {
                     this.parsedBooks = [];
                     this.parseError = '';
                     return;
                 }
                 try {
                     const data = JSON.parse(this.jsonInput);
                     let items = [];
                     if (data.products && Array.isArray(data.products)) items = data.products;
                     else if (data.data && Array.isArray(data.data)) items = data.data;
                     else if (data.books && Array.isArray(data.books)) items = data.books;
                     else if (Array.isArray(data)) items = data;
                     else if (typeof data === 'object' && data !== null) items = [data];

                     this.parsedBooks = items.map((item, idx) => ({
                         id: idx + 1,
                         name: item.name || item.title || item.ten_sach || '',
                         author: item.author || item.tac_gia || 'Chưa rõ',
                         price: item.price || item.gia || 0,
                         rental_price: item.rental_price_per_day || item.rental_price || item.gia_thue_ngay || Math.round((item.price || item.gia || 0) * 0.03),
                         stock: item.stock !== undefined ? item.stock : (item.quantity || item.so_luong || 10),
                         category: item.category || item.category_name || item.the_loai || item.danh_muc || 'Tự động nhận diện',
                         image: item.image_url || item.image || item.hinh_anh || '',
                         isValid: Boolean((item.name || item.title || item.ten_sach) && (item.price !== undefined || item.gia !== undefined))
                     }));
                     this.parseError = '';
                 } catch (e) {
                     this.parsedBooks = [];
                     this.parseError = 'Lỗi cú pháp JSON: ' + e.message;
                 }
             },
             loadTemplate(type) {
                 if (type === 'single') {
                     this.jsonInput = JSON.stringify({
                         &quot;name&quot;: &quot;Lược Sử Loài Người (Sapiens)&quot;,
                         &quot;author&quot;: &quot;Yuval Noah Harari&quot;,
                         &quot;category&quot;: &quot;Bách khoa toàn thư&quot;,
                         &quot;price&quot;: 195000,
                         &quot;rental_price_per_day&quot;: 5850,
                         &quot;stock&quot;: 12,
                         &quot;description&quot;: &quot;Hành trình khám phá lịch sử vĩ đại của loài người từ thời kỳ đồ đá đến nay.&quot;,
                         &quot;image_url&quot;: &quot;https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=500&quot;
                     }, null, 2);
                 } else {
                     this.jsonInput = JSON.stringify([
                         {
                             &quot;name&quot;: &quot;Đắc Nhân Tâm (Bản tiếng Việt)&quot;,
                             &quot;author&quot;: &quot;Dale Carnegie&quot;,
                             &quot;category&quot;: &quot;Kỹ năng sống&quot;,
                             &quot;price&quot;: 120000,
                             &quot;rental_price_per_day&quot;: 3600,
                             &quot;stock&quot;: 15,
                             &quot;description&quot;: &quot;Tác phẩm kinh điển về nghệ thuật ứng xử và thấu hiểu con người.&quot;,
                             &quot;image_url&quot;: &quot;https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=500&quot;
                         },
                         {
                             &quot;name&quot;: &quot;Nhà Giả Kim (The Alchemist)&quot;,
                             &quot;author&quot;: &quot;Paulo Coelho&quot;,
                             &quot;category&quot;: &quot;Văn học&quot;,
                             &quot;price&quot;: 95000,
                             &quot;rental_price_per_day&quot;: 2850,
                             &quot;stock&quot;: 20,
                             &quot;description&quot;: &quot;Hành trình đi tìm kho báu và sứ mệnh cuộc đời của Santiago.&quot;,
                             &quot;image_url&quot;: &quot;https://images.unsplash.com/photo-1512820790803-83ca734da794?w=500&quot;
                         }
                     ], null, 2);
                 }
                 this.parseJson();
             },
             copyTemplate() {
                 navigator.clipboard.writeText(this.jsonInput);
                 this.copied = true;
                 setTimeout(() => this.copied = false, 2000);
             },
             handleFileChange(event) {
                 const file = event.target.files[0];
                 if (!file) return;
                 const reader = new FileReader();
                 reader.onload = (e) => {
                     this.jsonInput = e.target.result;
                     this.parseJson();
                 };
                 reader.readAsText(file);
             },
             async askAiToParse() {
                 if (!this.rawAiText || !this.rawAiText.trim()) return;
                 this.aiLoading = true;
                 this.aiError = '';
                 try {
                     const token = document.querySelector('meta[name=&quot;csrf-token&quot;]')?.content;
                     const res = await fetch('{{ route('products.ai-parse-json') }}', {
                         method: 'POST',
                         headers: {
                             'Content-Type': 'application/json',
                             'Accept': 'application/json',
                             'X-CSRF-TOKEN': token
                         },
                         body: JSON.stringify({ raw_text: this.rawAiText })
                     });
                     const data = await res.json();
                     if (data.success && data.json_string) {
                         this.jsonInput = data.json_string;
                         this.parseJson();
                         this.showAiBox = false;
                         this.rawAiText = '';
                     } else {
                         this.aiError = data.message || 'Không thể chuẩn hóa dữ liệu với AI. Vui lòng thử lại.';
                     }
                 } catch (e) {
                     this.aiError = 'Lỗi kết nối máy chủ: ' + e.message;
                 } finally {
                     this.aiLoading = false;
                 }
             }
         }"> 
        <!-- Breadcrumb Navigation --> 
        <nav class="flex items-center gap-2 text-xs font-medium text-slate-400" aria-label="Breadcrumb"> 
            <a href="{{ route('dashboard') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Trang chủ</span>
            </a> 
            <span>/</span> 
            <a href="{{ route('products.index') }}" class="hover:text-slate-700 dark:hover:text-white transition-colors">Sách</a>
            <span>/</span>
            <span class="text-slate-700 dark:text-slate-300 font-semibold">Thêm mới</span> 
        </nav> 

        <div class="bg-white dark:bg-slate-900 p-6 sm:p-8 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs transition-colors"> 
            <!-- Header Card & Tab Switcher -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-5 mb-6 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </div>
                    <div>
                        <h1 class="text-xl font-extrabold text-slate-700 dark:text-white tracking-tight">Thêm sản phẩm mới</h1> 
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Tạo mới từng ấn phẩm hoặc nhập hàng loạt nhanh chóng qua JSON</p>
                    </div>
                </div>

                <!-- Tabs: Nhập từng sách / Nhập bằng JSON -->
                <div class="inline-flex p-1 bg-slate-100 dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700/80 self-start sm:self-auto">
                    <button type="button" 
                            @click="tab = 'form'"
                            :class="tab === 'form' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs font-bold' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white font-medium'"
                            class="flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-xs transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Nhập biểu mẫu</span>
                    </button>
                    <button type="button" 
                            @click="tab = 'json'"
                            :class="tab === 'json' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs font-bold' : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white font-medium'"
                            class="flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-xs transition cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                        <span>Nhập bằng JSON</span>
                        <span class="px-1.5 py-0.5 text-[10px] bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 rounded-md font-semibold">Mới</span>
                    </button>
                </div>
            </div>

            <!-- TAB 1: FORM NHẬP THỦ CÔNG TỪNG SÁCH -->
            <div x-show="tab === 'form'" x-transition>
                <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6"> 
                    @csrf 
         
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div> 
                            <label for="name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Tên sách <span class="text-rose-500">*</span></label> 
                            <input type="text" name="name" id="name" value="{{ old('name') }}" required class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 dark:placeholder-slate-500" placeholder="Ví dụ: Đắc Nhân Tâm, Lập trình Laravel..."> 
                            @error('name') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                        </div> 

                        <div> 
                            <label for="author" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Tác giả</label> 
                            <input type="text" name="author" id="author" value="{{ old('author') }}" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 dark:placeholder-slate-500" placeholder="Ví dụ: Dale Carnegie, Nguyễn Nhật Ánh..."> 
                            @error('author') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                        </div> 
                    </div> 

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label for="category_id" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Danh mục thể loại</label>
                            <select name="category_id" id="category_id" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400">
                                <option value="">-- Chọn thể loại / danh mục --</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('category_id') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror
                        </div>

                        <div> 
                            <label for="stock" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Số lượng tồn kho</label> 
                            <input type="number" name="stock" id="stock" value="{{ old('stock', 0) }}" min="0" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 dark:placeholder-slate-500 font-semibold" placeholder="0"> 
                            @error('stock') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                        </div> 
                    </div> 

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5"> 
                        <div> 
                            <label for="price" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Đơn giá bán lẻ (VNĐ) <span class="text-rose-500">*</span></label> 
                            <div class="relative">
                                <input type="number" name="price" id="price" value="{{ old('price') }}" required min="0" step="1000" class="w-full pl-4 pr-12 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 dark:placeholder-slate-500 font-semibold" placeholder="150000"> 
                                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-xs font-bold text-slate-400 dark:text-slate-500">₫</div>
                            </div>
                            @error('price') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                        </div> 

                        <div> 
                            <label for="rental_price_per_day" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Phí thuê theo ngày (VNĐ)</label> 
                            <div class="relative">
                                <input type="number" name="rental_price_per_day" id="rental_price_per_day" value="{{ old('rental_price_per_day') }}" min="0" step="500" class="w-full pl-4 pr-12 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 dark:placeholder-slate-500 font-semibold" placeholder="Mặc định: 3% giá sách/ngày"> 
                                <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-xs font-bold text-slate-400 dark:text-slate-500">₫</div>
                            </div>
                            @error('rental_price_per_day') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                        </div> 
                    </div> 

                    <!-- Hình ảnh bìa sách: Upload file hoặc nhập link URL ảnh với Live Preview -->
                    <div x-data="{
                        imageMode: 'upload',
                        previewUrl: '{{ old('image_url') }}',
                        urlInput: '{{ old('image_url') }}',
                        fileChosen(event) {
                            const file = event.target.files[0];
                            if (file) {
                                this.previewUrl = URL.createObjectURL(file);
                            }
                        },
                        updateFromUrl() {
                            this.previewUrl = this.urlInput.trim();
                        },
                        clearImage() {
                            this.previewUrl = '';
                            this.urlInput = '';
                            const fileInput = document.getElementById('image');
                            if (fileInput) fileInput.value = '';
                        }
                    }" class="space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                                Hình ảnh bìa sách (Tùy chọn)
                            </label>
                            <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs">
                                <button type="button" 
                                        @click="imageMode = 'upload'"
                                        :class="imageMode === 'upload' ? 'bg-white dark:bg-slate-900 text-slate-700 dark:text-white shadow-xs font-bold' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'"
                                        class="px-3 py-1 rounded-lg transition">
                                    Tải file lên
                                </button>
                                <button type="button" 
                                        @click="imageMode = 'url'"
                                        :class="imageMode === 'url' ? 'bg-white dark:bg-slate-900 text-slate-700 dark:text-white shadow-xs font-bold' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400'"
                                        class="px-3 py-1 rounded-lg transition">
                                    Link URL ảnh
                                </button>
                            </div>
                        </div>

                        <!-- Khung xem trước ảnh bìa sách -->
                        <div x-show="previewUrl" style="display: none;" class="p-3 bg-slate-50 dark:bg-slate-850 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <div class="w-14 h-20 rounded-xl overflow-hidden bg-slate-200 dark:bg-slate-800 shrink-0 border border-slate-200 dark:border-slate-700 shadow-xs">
                                    <img :src="previewUrl" 
                                         alt="Xem trước ảnh bìa" 
                                         class="w-full h-full object-cover"
                                         x-on:error="previewUrl = ''">
                                </div>
                                <div>
                                    <p class="text-xs font-bold text-slate-700 dark:text-slate-200">Xem trước bìa sách</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5" x-text="imageMode === 'upload' ? 'Đã chọn tệp từ thiết bị' : 'Đã nhập đường dẫn URL ảnh'"></p>
                                </div>
                            </div>
                            <button type="button" 
                                    @click="clearImage()" 
                                    class="text-xs text-rose-500 hover:text-rose-600 font-medium px-3 py-1.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 transition">
                                Gỡ bỏ
                            </button>
                        </div>

                        <!-- Phương thức 1: Tải File lên -->
                        <div x-show="imageMode === 'upload'" class="flex-1 w-full">
                            <input type="file" 
                                   name="image" 
                                   id="image" 
                                   accept="image/jpeg,image/png,image/jpg,image/gif,image/webp"
                                   @change="fileChosen($event)"
                                   class="w-full text-xs text-slate-500 dark:text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 dark:file:bg-slate-800 dark:file:text-slate-200 hover:file:bg-slate-200 dark:hover:file:bg-slate-700 file:cursor-pointer cursor-pointer border border-slate-200 dark:border-slate-700 rounded-xl p-1 bg-white dark:bg-slate-800">
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1.5">
                                Hỗ trợ: JPG, PNG, GIF, WebP. Kích thước tối đa: 2MB.
                            </p>
                        </div>

                        <!-- Phương thức 2: Nhập Link URL -->
                        <div x-show="imageMode === 'url'" style="display: none;" class="flex-1 w-full">
                            <div class="relative">
                                <input type="url" 
                                       name="image_url" 
                                       id="image_url" 
                                       x-model="urlInput"
                                       @input="updateFromUrl()"
                                       value="{{ old('image_url') }}" 
                                       class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 dark:placeholder-slate-500" 
                                       placeholder="Dán đường dẫn ảnh (https://example.com/anh-bia.jpg)...">
                            </div>
                            <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1.5">
                                Nhập đường link trực tiếp tới ảnh (bắt đầu bằng http:// hoặc https://)
                            </p>
                        </div>
                    </div>
                    @error('image') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                    @error('image_url') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
         
                    <div> 
                        <label for="description" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Mô tả tóm tắt sách</label> 
                        <textarea name="description" id="description" rows="3" class="w-full px-4 py-2.5 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white rounded-xl text-sm focus:ring-2 focus:ring-slate-500/20 focus:border-slate-500 dark:focus:ring-slate-400/20 dark:focus:border-slate-400 placeholder-slate-400 dark:placeholder-slate-500" placeholder="Nhập tóm tắt nội dung, thông số hoặc mô tả chi tiết...">{{ old('description') }}</textarea> 
                        @error('description') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium"><svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>{{ $message }}</p> @enderror 
                    </div> 
         
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800"> 
                        <a href="{{ route('products.index') }}" class="px-5 py-2.5 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition">Hủy</a> 
                        <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white text-sm font-bold rounded-xl shadow-md shadow-slate-900/10 hover:scale-[1.02] transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Lưu / Thêm mới</span>
                        </button> 
                    </div> 
                </form> 
            </div>

            <!-- TAB 2: NHẬP SẢN PHẨM BẰNG DỮ LIỆU JSON (SINGLE / BATCH IMPORT) -->
            <div x-show="tab === 'json'" x-transition style="display: none;">
                <form action="{{ route('products.import-json') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    <!-- Hộp hướng dẫn & template mẫu -->
                    <div class="p-4 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/80 dark:border-indigo-800/60 text-xs">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-2.5">
                            <div class="flex items-center gap-2 text-indigo-900 dark:text-indigo-200 font-bold">
                                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span>Hướng dẫn cấu trúc dữ liệu JSON</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <button type="button" 
                                        @click="showAiBox = !showAiBox" 
                                        :class="showAiBox ? 'bg-amber-500 text-slate-950 font-black' : 'bg-gradient-to-r from-amber-500 to-amber-600 text-white font-bold'"
                                        class="px-2.5 py-1 rounded-lg text-[11px] shadow-xs transition flex items-center gap-1 cursor-pointer">
                                    <span>✨ AI Chuẩn hóa JSON</span>
                                </button>
                                <button type="button" 
                                        @click="loadTemplate('single')" 
                                        class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 border border-indigo-200 dark:border-indigo-700/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-50 text-[11px] font-semibold transition cursor-pointer">
                                    Mẫu 1 cuốn
                                </button>
                                <button type="button" 
                                        @click="loadTemplate('multiple')" 
                                        class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 border border-indigo-200 dark:border-indigo-700/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-50 text-[11px] font-semibold transition cursor-pointer">
                                    Mẫu nhiều cuốn
                                </button>
                                <button type="button" 
                                        @click="copyTemplate()" 
                                        class="px-2.5 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold shadow-xs transition flex items-center gap-1 cursor-pointer">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                    <span x-text="copied ? 'Đã sao chép!' : 'Sao chép'"></span>
                                </button>
                            </div>
                        </div>
                        <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                            Hỗ trợ đối tượng đơn lẻ <code class="px-1.5 py-0.5 rounded bg-indigo-100/70 dark:bg-indigo-900/50 text-indigo-800 dark:text-indigo-300 font-mono">{ ... }</code> hoặc danh sách mảng <code class="px-1.5 py-0.5 rounded bg-indigo-100/70 dark:bg-indigo-900/50 text-indigo-800 dark:text-indigo-300 font-mono">[ { ... }, { ... } ]</code>. Danh mục thể loại sẽ được tự động nhận diện theo ID hoặc tên/slug, và tự động tạo mới nếu chưa tồn tại.
                        </p>
                    </div>

                    <!-- Hộp AI hỗ trợ chuẩn hóa văn bản thô / Fahasa sang JSON -->
                    <div x-show="showAiBox" x-transition style="display: none;" class="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-xs space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-amber-800 dark:text-amber-300 flex items-center gap-1.5 text-xs">
                                <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                Dán văn bản thô / Dữ liệu copy từ Fahasa để AI tự động trích xuất JSON
                            </span>
                            <button type="button" @click="showAiBox = false" class="text-slate-400 hover:text-slate-600 dark:hover:text-white text-base leading-none">&times;</button>
                        </div>
                        <textarea x-model="rawAiText" 
                                  rows="4" 
                                  placeholder="Ví dụ dán: 
1. Đắc Nhân Tâm - Dale Carnegie - 120.000đ - Kỹ năng sống
2. Mắt Biếc - Nguyễn Nhật Ánh - 110.000đ - Sách văn học
Hoặc nội dung copy trực tiếp từ website Fahasa..."
                                  class="w-full p-3 rounded-xl border border-amber-300 dark:border-amber-900/60 bg-white dark:bg-slate-900 text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-amber-500/30 leading-relaxed"></textarea>
                        
                        <template x-if="aiError">
                            <p class="text-xs text-rose-500 font-medium" x-text="aiError"></p>
                        </template>

                        <div class="flex items-center justify-between">
                            <button type="button" 
                                    @click="rawAiText = '1. Đắc Nhân Tâm - Dale Carnegie - 120.000đ - Kỹ năng sống\n2. Nhà Giả Kim - Paulo Coelho - 95.000đ - Văn học\n3. Lược Sử Loài Người - Yuval Noah Harari - 195.000đ - Bách khoa toàn thư'" 
                                    class="text-[11px] text-amber-700 dark:text-amber-400 hover:underline font-semibold cursor-pointer">
                                Thử văn bản mẫu
                            </button>
                            <button type="button" 
                                    @click="askAiToParse()" 
                                    :disabled="aiLoading || !rawAiText.trim()"
                                    class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 disabled:opacity-50 text-slate-950 font-extrabold text-xs flex items-center gap-1.5 shadow-sm transition cursor-pointer">
                                <template x-if="aiLoading">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="animate-spin w-3.5 h-3.5 text-slate-950" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                        <span>AI đang xử lý...</span>
                                    </span>
                                </template>
                                <template x-if="!aiLoading">
                                    <span>✨ AI Chuyển đổi sang JSON</span>
                                </template>
                            </button>
                        </div>
                    </div>

                    <!-- Lựa chọn 1: Upload File .JSON -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                            Cách 1: Tải lên tệp JSON từ máy tính (.json hoặc .txt)
                        </label>
                        <input type="file" 
                               name="json_file" 
                               id="json_file" 
                               accept=".json,.txt,application/json"
                               @change="handleFileChange($event)"
                               class="w-full text-xs text-slate-500 dark:text-slate-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 dark:file:bg-slate-800 dark:file:text-slate-200 hover:file:bg-slate-200 dark:hover:file:bg-slate-700 file:cursor-pointer cursor-pointer border border-slate-200 dark:border-slate-700 rounded-xl p-1 bg-white dark:bg-slate-800">
                        @error('json_file') 
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                {{ $message }}
                            </p> 
                        @enderror
                    </div>

                    <!-- Lựa chọn 2: Dán chuỗi JSON trực tiếp -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="json_data" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                                Cách 2: Dán nội dung JSON vào khung dưới đây <span class="text-rose-500">*</span>
                            </label>
                            
                            <!-- Trạng thái xác thực JSON trực tiếp -->
                            <div class="flex items-center gap-1.5 text-xs font-semibold">
                                <template x-if="parseError">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-500/10 text-rose-600 dark:text-rose-400 text-[11px]">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                        <span x-text="parseError"></span>
                                    </span>
                                </template>
                                <template x-if="!parseError && parsedBooks.length > 0">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 text-[11px]">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                        <span>Hợp lệ: <strong x-text="parsedBooks.length"></strong> cuốn sách</span>
                                    </span>
                                </template>
                            </div>
                        </div>

                        <div class="relative rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden focus-within:ring-2 focus-within:ring-slate-500/20 focus-within:border-slate-500">
                            <textarea name="json_data" 
                                      id="json_data" 
                                      rows="11" 
                                      x-model="jsonInput"
                                      @input="parseJson()"
                                      class="w-full p-4 font-mono text-xs bg-slate-900 text-slate-100 border-0 focus:outline-none focus:ring-0 resize-y leading-relaxed" 
                                      placeholder="Dán mã JSON tại đây...">{{ old('json_data') }}</textarea>
                        </div>
                        @error('json_data') 
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1 font-medium">
                                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                {{ $message }}
                            </p> 
                        @enderror
                    </div>

                    <!-- Xem trước các cuốn sách được nhận diện trong JSON (Live Preview) -->
                    <div x-show="parsedBooks.length > 0" class="space-y-2.5">
                        <div class="flex items-center justify-between text-xs font-bold text-slate-700 dark:text-slate-300">
                            <span>Bản xem trước sản phẩm nhận diện (<span x-text="parsedBooks.length"></span>)</span>
                            <span class="text-[11px] text-slate-400 font-normal">Hệ thống sẽ thêm tất cả các mục này vào kho</span>
                        </div>

                        <div class="max-h-60 overflow-y-auto rounded-2xl border border-slate-200 dark:border-slate-800 divide-y divide-slate-100 dark:divide-slate-800 bg-slate-50/50 dark:bg-slate-850/50">
                            <template x-for="(book, index) in parsedBooks" :key="index">
                                <div class="p-3 flex items-center justify-between gap-3 text-xs hover:bg-white dark:hover:bg-slate-800 transition">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-9 h-12 rounded-lg bg-slate-200 dark:bg-slate-700 overflow-hidden shrink-0 border border-slate-200 dark:border-slate-700">
                                            <template x-if="book.image">
                                                <img :src="book.image" :alt="book.name" class="w-full h-full object-cover">
                                            </template>
                                            <template x-if="!book.image">
                                                <div class="w-full h-full flex items-center justify-center text-slate-400 text-[10px]">Ảnh</div>
                                            </template>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-bold text-slate-800 dark:text-white truncate" x-text="book.name || '(Chưa có tên sách)'"></p>
                                            <p class="text-[11px] text-slate-400 truncate mt-0.5">
                                                <span x-text="book.author"></span> • <span class="text-indigo-600 dark:text-indigo-400 font-medium" x-text="book.category"></span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <p class="font-extrabold text-amber-500 dark:text-amber-400" x-text="new Intl.NumberFormat('vi-VN').format(book.price) + 'đ'"></p>
                                        <p class="text-[10px] text-slate-400 mt-0.5">
                                            Thuê: <span x-text="new Intl.NumberFormat('vi-VN').format(book.rental_price) + 'đ/ngày'"></span> | Kho: <span x-text="book.stock"></span>
                                        </p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Các nút hành động -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100 dark:border-slate-800">
                        <a href="{{ route('products.index') }}" class="px-5 py-2.5 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800 transition">Hủy</a>
                        <button type="submit" 
                                :disabled="parseError || (parsedBooks.length === 0 && !document.getElementById('json_file')?.value)"
                                class="inline-flex items-center gap-2 px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-bold rounded-xl shadow-md shadow-indigo-600/20 hover:scale-[1.02] transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Tiến hành nhập sản phẩm JSON</span>
                        </button>
                    </div>
                </form>
            </div>
        </div> 
    </div> 
@endsection