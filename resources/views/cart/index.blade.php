@extends('layouts.app')

@section('title', 'Checkout Đơn Hàng - Thư viện trực tuyến')

@section('content')
<div x-data="{
        submitting: false,
        errorMessage: '',
        renterName: '{{ auth()->check() ? addslashes(auth()->user()->name) : '' }}',
        renterPhone: '{{ auth()->check() ? addslashes(auth()->user()->phone ?? '') : '' }}',
        note: '',
        startDate: new Date().toISOString().split('T')[0],
        customDays: 7,

        applyDays(days) {
            $store.cart.applyDaysToAll(days);
        },

        deleteSelected() {
            $store.cart.deleteSelected();
        },

        deleteItem(id) {
            $store.cart.deleteItem(id);
        },

        removeItem(id) {
            $store.cart.removeItem(id);
        },

        removeSelected() {
            $store.cart.removeSelected();
        },

        async submitCheckout() {
            this.errorMessage = '';
            if ($store.cart.selectedCount === 0) {
                this.errorMessage = 'Vui lòng chọn ít nhất 1 cuốn sách để thanh toán đợt này!';
                return;
            }

            if (!this.renterName.trim()) {
                this.errorMessage = 'Vui lòng nhập họ và tên người thuê / mượn sách.';
                return;
            }

            this.submitting = true;

            const payload = {
                renter_name: this.renterName.trim(),
                renter_phone: this.renterPhone.trim(),
                note: this.note.trim(),
                start_date: this.startDate,
                items: $store.cart.selectedItems.map(item => ({
                    id: item.id,
                    rental_days: item.rental_days,
                    type: item.type
                }))
            };

            try {
                const response = await fetch('{{ route('cart.checkout') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify(payload)
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(data.message || 'Có lỗi xảy ra khi tạo đơn hàng.');
                }

                // Xóa chỉ các sách vừa được thanh toán thành công khỏi LocalStorage
                $store.cart.removePurchased(data.purchased_ids || []);
                $store.cart.notify(data.message || 'Xác nhận thuê/mượn sách thành công!', 'success');

                setTimeout(() => {
                    window.location.href = data.redirect_url || '{{ route('rentals.index') }}';
                }, 700);
            } catch (err) {
                this.errorMessage = err.message || 'Có lỗi xảy ra khi gửi yêu cầu. Vui lòng thử lại!';
            } finally {
                this.submitting = false;
            }
        }
    }" 
    class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-8 space-y-6">

    <!-- Breadcrumb & Tiêu đề -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <nav class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-800 dark:hover:text-white transition">Trang chủ</a>
                <span>/</span>
                <a href="{{ route('products.index') }}" class="hover:text-slate-800 dark:hover:text-white transition">Kho sách</a>
                <span>/</span>
                <span class="text-slate-800 dark:text-slate-200">Checkout Đơn hàng</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-700 dark:text-white tracking-tight flex items-center gap-3">
                <span>Xác nhận Đơn hàng Thuê / Mượn</span>
                <span x-show="$store.cart.count > 0" 
                      x-text="$store.cart.selectedCount + '/' + $store.cart.count + ' cuốn đã chọn'" 
                      class="text-xs sm:text-sm px-3 py-1 rounded-full font-bold bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 border border-amber-300/60 dark:border-amber-800">
                </span>
            </h1>
        </div>

        <div x-show="$store.cart.count > 0" class="flex items-center gap-3">
            <button x-show="$store.cart.selectedCount > 0"
                    type="button" 
                    @click.stop="deleteSelected()" 
                    class="relative z-10 pointer-events-auto inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-bold text-rose-600 dark:text-rose-400 hover:text-white bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-600 dark:hover:bg-rose-600 rounded-xl border border-rose-200/80 dark:border-rose-900/60 transition-all duration-150 cursor-pointer shadow-2xs active:scale-95 group"
                    title="Xóa các sản phẩm đã chọn khỏi giỏ hàng">
                <svg class="w-4 h-4 pointer-events-none text-rose-500 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                <span class="pointer-events-none">Xóa (<span x-text="$store.cart.selectedCount"></span>)</span>
            </button>
            <a href="{{ route('products.index') }}" 
               class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 rounded-xl border border-slate-200/90 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-750 transition shadow-2xs">
                <span>+ Thêm sách khác</span>
            </a>
        </div>
    </div>

    <!-- Thông báo lỗi (nếu có) -->
    <div x-show="errorMessage" 
         x-text="errorMessage" 
         class="p-4 bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-sm font-semibold rounded-2xl shadow-xs" 
         style="display: none;">
    </div>

    <!-- Khi giỏ hàng trống -->
    <div x-show="$store.cart.count === 0" class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-12 sm:p-20 text-center space-y-5">
        <div class="w-24 h-24 mx-auto rounded-3xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 flex items-center justify-center">
            <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
            </svg>
        </div>
        <div class="space-y-1">
            <h2 class="text-xl sm:text-2xl font-black text-slate-700 dark:text-white">Giỏ sách của bạn hiện đang trống</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400 max-w-md mx-auto">
                Bạn chưa chọn cuốn sách nào. Hãy ghé thăm kho sách thư viện để thêm những cuốn bạn yêu thích vào giỏ nhé!
            </p>
        </div>
        <div class="pt-2">
            <a href="{{ route('products.index') }}" 
               class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-slate-900 hover:bg-black text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white font-extrabold text-sm shadow-md hover:shadow-lg transition">
                <span>Khám phá kho sách ngay</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>
    </div>

    <!-- Giao diện chính Checkout khi có sách trong giỏ -->
    <div x-show="$store.cart.count > 0" class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        
        <!-- Cột trái: Danh sách sách cần thanh toán & Tùy chọn ngày (8 cột) -->
        <div class="lg:col-span-7 xl:col-span-8 space-y-6">
            
            <!-- Checkbox 'Chọn tất cả' & Toolbar thời hạn chung -->
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" 
                                   :checked="$store.cart.allSelected" 
                                   @change="$store.cart.toggleSelectAll($event.target.checked)" 
                                   class="book-checkbox w-4.5 h-4.5 rounded-md border border-slate-400 dark:border-slate-600 bg-white dark:bg-slate-800/60 hover:border-amber-400 checked:bg-amber-500 checked:border-amber-500 focus:outline-none focus:ring-0 focus:ring-offset-0 transition-all duration-150 transform active:scale-95 cursor-pointer">
                            <span class="text-sm font-bold text-slate-800 dark:text-slate-200">
                                Chọn tất cả (<span x-text="$store.cart.count"></span> cuốn trong giỏ)
                            </span>
                        </label>

                        <button x-show="$store.cart.selectedCount > 0"
                                type="button" 
                                @click.stop="deleteSelected()" 
                                class="relative z-10 pointer-events-auto inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-bold text-rose-600 dark:text-rose-400 hover:text-white bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-600 dark:hover:bg-rose-600 rounded-lg border border-rose-200/80 dark:border-rose-900/60 transition-all duration-150 cursor-pointer active:scale-95 group shadow-2xs"
                                title="Xóa các sản phẩm đã chọn">
                            <svg class="w-3.5 h-3.5 pointer-events-none text-rose-500 group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            <span class="pointer-events-none">Xóa (<span x-text="$store.cart.selectedCount"></span>)</span>
                        </button>
                    </div>

                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs text-slate-400 font-medium hidden sm:inline">Thời hạn chung:</span>
                        <button type="button" @click="applyDays(3)" class="px-2.5 py-1 text-xs font-bold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 transition cursor-pointer">3 ngày</button>
                        <button type="button" @click="applyDays(7)" class="px-2.5 py-1 text-xs font-bold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 transition cursor-pointer">7 ngày</button>
                        <button type="button" @click="applyDays(14)" class="px-2.5 py-1 text-xs font-bold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 transition cursor-pointer">14 ngày</button>
                        <button type="button" @click="applyDays(30)" class="px-2.5 py-1 text-xs font-bold rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 transition cursor-pointer">30 ngày</button>
                    </div>
                </div>
            </div>

            <!-- NHÓM 1: SÁCH THUÊ THEO NGÀY (CÓ PHÍ) -->
            <div x-show="$store.cart.rentCount > 0" class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-blue-50/40 dark:bg-blue-950/20">
                    <div class="flex items-center gap-2.5">
                        <span class="w-3 h-3 rounded-full bg-blue-500 shadow-xs"></span>
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-blue-700 dark:text-blue-300">
                            Sách thuê theo ngày (Có phí)
                        </h3>
                        <span x-text="'(' + $store.cart.selectedRentCount + '/' + $store.cart.rentCount + ' đã chọn)'" class="text-xs font-bold text-slate-400"></span>
                    </div>
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 hidden sm:inline">
                        Lũy tiến: 3%/ngày • từ ngày 8: 2%/ngày
                    </span>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="item in $store.cart.rentItems" :key="item.id">
                        <div x-show="!$store.cart.isDeleting(item.id)"
                             x-transition:leave="transition-all ease-in duration-300 transform"
                             x-transition:leave-start="opacity-100 scale-100 translate-x-0 max-h-[300px]"
                             x-transition:leave-end="opacity-0 scale-95 -translate-x-4 max-h-0 !py-0 !my-0 !border-transparent overflow-hidden"
                             class="p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 transition-all duration-300 overflow-hidden"
                             :class="[
                                 item.selected !== false ? 'hover:bg-slate-50/60 dark:hover:bg-slate-850/40' : 'opacity-60 bg-slate-50/30 dark:bg-slate-900/30',
                                 $store.cart.isDeleting(item.id) ? 'cart-item-removing' : ''
                             ]">
                            
                            <div class="flex items-start gap-3 sm:gap-4 flex-1 min-w-0">
                                <!-- Checkbox riêng từng sách -->
                                <div class="pt-1.5 shrink-0">
                                    <input type="checkbox" 
                                           :checked="item.selected !== false" 
                                           @change="$store.cart.toggleSelect(item.id)" 
                                           class="book-checkbox w-4.5 h-4.5 rounded-md border border-slate-400 dark:border-slate-600 bg-white dark:bg-slate-800/60 hover:border-amber-400 checked:bg-amber-500 checked:border-amber-500 focus:outline-none focus:ring-0 focus:ring-offset-0 transition-all duration-150 transform active:scale-95 cursor-pointer">
                                </div>

                                <!-- Ảnh bìa -->
                                <a :href="'/products/' + item.id" class="w-16 h-22 sm:w-18 sm:h-24 rounded-xl bg-slate-100 dark:bg-slate-800 overflow-hidden shrink-0 border border-slate-200/80 dark:border-slate-750">
                                    <template x-if="item.image_url">
                                        <img :src="item.image_url" :alt="item.name" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!item.image_url">
                                        <div class="w-full h-full flex items-center justify-center text-xl">📖</div>
                                    </template>
                                </a>

                                <div class="min-w-0 flex-1 space-y-1">
                                    <a :href="'/products/' + item.id" class="font-extrabold text-sm sm:text-base text-slate-700 dark:text-white hover:text-blue-600 transition line-clamp-1" x-text="item.name"></a>
                                    <div class="text-xs text-slate-500 dark:text-slate-400" x-text="'Tác giả: ' + (item.author || 'Chưa cập nhật')"></div>
                                    <div class="text-xs text-slate-400 dark:text-slate-500">
                                        Mức thuê: <span class="font-bold text-amber-600 dark:text-amber-400" x-text="$store.cart.formatMoney(item.daily_rental_rate) + '/ngày'"></span>
                                    </div>

                                    <div class="pt-1 flex items-center gap-2">
                                        <button type="button" 
                                                @click="$store.cart.setType(item.id, 'borrow')" 
                                                class="text-[11px] font-bold px-2 py-0.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-300/60 hover:bg-emerald-100 transition cursor-pointer">
                                            Đổi sang Mượn (0đ)
                                        </button>
                                        <button type="button" 
                                                @click.stop="deleteItem(item.id)" 
                                                class="relative z-10 pointer-events-auto inline-flex items-center gap-1 text-[11px] text-rose-500 hover:text-rose-700 dark:text-rose-400 dark:hover:text-rose-300 font-semibold cursor-pointer px-2 py-0.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors"
                                                title="Xóa cuốn sách này">
                                            <svg class="w-3.5 h-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span class="pointer-events-none">Bỏ khỏi giỏ</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Stepper ngày, Tạm tính & Nút Icon Thùng rác -->
                            <div class="flex items-center justify-between sm:justify-end gap-3 sm:gap-4 w-full sm:w-auto pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-100 dark:border-slate-800">
                                <div class="flex items-center border border-slate-200 dark:border-slate-700 rounded-xl overflow-hidden bg-white dark:bg-slate-900">
                                    <button type="button" 
                                            @click="$store.cart.setDays(item.id, Math.max(1, item.rental_days - 1))" 
                                            class="px-2.5 py-1 text-sm font-bold text-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition">-</button>
                                    <input type="number" 
                                           min="1" 
                                           max="365" 
                                           :value="item.rental_days" 
                                           @change="$store.cart.setDays(item.id, $event.target.value)" 
                                           class="w-12 text-center text-xs font-bold py-1 border-0 focus:ring-0 text-slate-800 dark:text-slate-100 bg-transparent p-0">
                                    <span class="text-[10px] text-slate-400 pr-2 font-medium">ngày</span>
                                    <button type="button" 
                                            @click="$store.cart.setDays(item.id, item.rental_days + 1)" 
                                            class="px-2.5 py-1 text-sm font-bold text-slate-600 hover:bg-slate-100 dark:hover:bg-slate-800 transition">+</button>
                                </div>

                                <div class="text-right min-w-[80px]">
                                    <span class="text-[11px] text-slate-400 block font-medium">Tạm tính:</span>
                                    <span class="text-sm sm:text-base font-black text-amber-600 dark:text-amber-400" 
                                          x-text="$store.cart.formatMoney($store.cart.calculateItemPrice(item))">
                                    </span>
                                </div>

                                <!-- Icon Thùng rác xóa từng dòng -->
                                <button type="button" 
                                        @click.stop="deleteItem(item.id)" 
                                        class="relative z-10 pointer-events-auto p-2 rounded-xl text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition cursor-pointer shrink-0 active:scale-95 group" 
                                        title="Xóa cuốn sách này">
                                    <svg class="w-4 h-4 pointer-events-none group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- NHÓM 2: SÁCH MƯỢN MIỄN PHÍ (0Đ) -->
            <div x-show="$store.cart.borrowCount > 0" class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 shadow-xs overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-emerald-50/40 dark:bg-emerald-950/20">
                    <div class="flex items-center gap-2.5">
                        <span class="w-3 h-3 rounded-full bg-emerald-500 shadow-xs"></span>
                        <h3 class="text-sm font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-300">
                            Sách mượn miễn phí (0đ)
                        </h3>
                        <span x-text="'(' + $store.cart.selectedBorrowCount + '/' + $store.cart.borrowCount + ' đã chọn)'" class="text-xs font-bold text-slate-400"></span>
                    </div>
                    <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400">
                        Chi phí 0 ₫ / Đơn mượn
                    </span>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    <template x-for="item in $store.cart.borrowItems" :key="item.id">
                        <div x-show="!$store.cart.isDeleting(item.id)"
                             x-transition:leave="transition-all ease-in duration-300 transform"
                             x-transition:leave-start="opacity-100 scale-100 translate-x-0 max-h-[300px]"
                             x-transition:leave-end="opacity-0 scale-95 -translate-x-4 max-h-0 !py-0 !my-0 !border-transparent overflow-hidden"
                             class="p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 transition-all duration-300 overflow-hidden"
                             :class="[
                                 item.selected !== false ? 'hover:bg-slate-50/60 dark:hover:bg-slate-850/40' : 'opacity-60 bg-slate-50/30 dark:bg-slate-900/30',
                                 $store.cart.isDeleting(item.id) ? 'cart-item-removing' : ''
                             ]">
                            
                            <div class="flex items-start gap-3 sm:gap-4 flex-1 min-w-0">
                                <!-- Checkbox riêng từng sách -->
                                <div class="pt-1.5 shrink-0">
                                    <input type="checkbox" 
                                           :checked="item.selected !== false" 
                                           @change="$store.cart.toggleSelect(item.id)" 
                                           class="book-checkbox w-4.5 h-4.5 rounded-md border border-slate-400 dark:border-slate-600 bg-white dark:bg-slate-800/60 hover:border-amber-400 checked:bg-amber-500 checked:border-amber-500 focus:outline-none focus:ring-0 focus:ring-offset-0 transition-all duration-150 transform active:scale-95 cursor-pointer">
                                </div>

                                <a :href="'/products/' + item.id" class="w-16 h-22 sm:w-18 sm:h-24 rounded-xl bg-slate-100 dark:bg-slate-800 overflow-hidden shrink-0 border border-slate-200/80 dark:border-slate-750">
                                    <template x-if="item.image_url">
                                        <img :src="item.image_url" :alt="item.name" class="w-full h-full object-cover">
                                    </template>
                                    <template x-if="!item.image_url">
                                        <div class="w-full h-full flex items-center justify-center text-xl">📖</div>
                                    </template>
                                </a>

                                <div class="min-w-0 flex-1 space-y-1">
                                    <a :href="'/products/' + item.id" class="font-extrabold text-sm sm:text-base text-slate-700 dark:text-white hover:text-emerald-600 transition line-clamp-1" x-text="item.name"></a>
                                    <div class="text-xs text-slate-500 dark:text-slate-400" x-text="'Tác giả: ' + (item.author || 'Chưa cập nhật')"></div>
                                    <div class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                        Mượn đọc miễn phí từ thư viện
                                    </div>

                                    <div class="pt-1 flex items-center gap-2">
                                        <button type="button" 
                                                @click="$store.cart.setType(item.id, 'rent')" 
                                                class="text-[11px] font-bold px-2 py-0.5 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-300/60 hover:bg-blue-100 transition cursor-pointer">
                                            Đổi sang Thuê
                                        </button>
                                        <button type="button" 
                                                @click.stop="deleteItem(item.id)" 
                                                class="relative z-10 pointer-events-auto inline-flex items-center gap-1 text-[11px] text-rose-500 hover:text-rose-700 dark:text-rose-400 dark:hover:text-rose-300 font-semibold cursor-pointer px-2 py-0.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors"
                                                title="Xóa cuốn sách này">
                                            <svg class="w-3.5 h-3.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            <span class="pointer-events-none">Bỏ khỏi giỏ</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Thời hạn mượn cố định 2 ngày, Chi phí & Nút Icon Thùng rác -->
                            <div class="flex items-center justify-between sm:justify-end gap-3 sm:gap-4 w-full sm:w-auto pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-100 dark:border-slate-800">
                                <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-emerald-300/60 dark:border-emerald-700/60 bg-emerald-50/80 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 text-xs sm:text-sm font-bold shadow-2xs select-none" title="Chính sách mượn sách miễn phí: Cố định 2 ngày">
                                    <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>2 ngày</span>
                                    <span class="text-[10px] font-semibold text-emerald-600/80 dark:text-emerald-400/80 uppercase tracking-wider">(Cố định)</span>
                                </div>

                                <div class="text-right min-w-[80px]">
                                    <span class="text-[11px] text-slate-400 block font-medium">Chi phí:</span>
                                    <span class="text-sm sm:text-base font-black text-emerald-600 dark:text-emerald-400">
                                        0 ₫
                                    </span>
                                </div>

                                <!-- Icon Thùng rác xóa từng dòng -->
                                <button type="button" 
                                        @click.stop="deleteItem(item.id)" 
                                        class="relative z-10 pointer-events-auto p-2 rounded-xl text-slate-400 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition cursor-pointer shrink-0 active:scale-95 group" 
                                        title="Xóa cuốn sách này">
                                    <svg class="w-4 h-4 pointer-events-none group-hover:scale-110 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <!-- Cột phải: Thông tin người nhận & Sticky Checkout Card (4 cột) -->
        <div class="lg:col-span-5 xl:col-span-4 sticky top-24 space-y-6">
            <div class="bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-6 sm:p-7 shadow-xl space-y-6">
                
                <h3 class="text-lg font-black text-slate-700 dark:text-white border-b border-slate-100 dark:border-slate-800 pb-3 flex items-center justify-between">
                    <span>Tóm tắt thanh toán</span>
                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300" 
                          x-text="$store.cart.selectedCount + ' cuốn được chọn'"></span>
                </h3>

                <!-- Bảng tổng hợp số lượng & chi phí tính realtime -->
                <div class="space-y-3 text-sm">
                    <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                        <span>Sách thuê đã chọn:</span>
                        <span class="font-bold text-blue-600 dark:text-blue-400" x-text="$store.cart.selectedRentCount + ' cuốn'"></span>
                    </div>
                    <div class="flex items-center justify-between text-slate-600 dark:text-slate-400">
                        <span>Sách mượn miễn phí đã chọn:</span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400" x-text="$store.cart.selectedBorrowCount + ' cuốn'"></span>
                    </div>

                    <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div>
                            <span class="text-xs text-slate-400 block uppercase font-bold tracking-wider">Tổng thanh toán dự kiến</span>
                            <span class="text-2xl sm:text-3xl font-black text-amber-600 dark:text-amber-400" 
                                  x-text="$store.cart.formatMoney($store.cart.selectedTotalPrice)">
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Form thông tin người đọc / thuê -->
                <div class="space-y-3.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Họ và tên người đọc / thuê <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" 
                               x-model="renterName" 
                               placeholder="Nhập họ và tên..." 
                               class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white focus:outline-none focus:ring-0 focus:ring-offset-0 focus:border-amber-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Số điện thoại liên hệ
                        </label>
                        <input type="tel" 
                               x-model="renterPhone" 
                               placeholder="Số điện thoại liên hệ..." 
                               class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white focus:outline-none focus:ring-0 focus:ring-offset-0 focus:border-amber-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Ngày bắt đầu
                        </label>
                        <input type="date" 
                               x-model="startDate" 
                               class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white focus:outline-none focus:ring-0 focus:ring-offset-0 focus:border-amber-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            Ghi chú đơn (tùy chọn)
                        </label>
                        <textarea x-model="note" 
                                  rows="2" 
                                  placeholder="Ghi chú thêm cho thư viện..." 
                                  class="w-full px-3.5 py-2.5 text-sm rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-white focus:outline-none focus:ring-0 focus:ring-offset-0 focus:border-amber-500"></textarea>
                    </div>
                </div>

                <!-- Nút Xác nhận Thuê / Mượn hàng loạt -->
                <button type="button" 
                        @click="submitCheckout()" 
                        :disabled="submitting || $store.cart.selectedCount === 0"
                        class="w-full py-4 px-6 rounded-2xl bg-gradient-to-r from-amber-500 via-amber-600 to-amber-700 hover:from-amber-600 hover:to-amber-800 text-white font-black text-base shadow-lg shadow-amber-500/25 hover:shadow-xl hover:shadow-amber-500/35 transition-all flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg x-show="!submitting" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <svg x-show="submitting" style="display: none;" class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span x-text="submitting ? 'Đang tạo đơn hàng loạt...' : ('Xác nhận Thuê / Mượn (' + $store.cart.selectedCount + ' cuốn)')"></span>
                </button>

                <!-- Cam kết dịch vụ số trực tuyến -->
                <div class="space-y-2 pt-2 text-xs text-slate-500 dark:text-slate-400 border-t border-slate-100 dark:border-slate-800">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400">Tức thì 24/7:</span>
                        <span>Mở khóa & đọc sách online ngay lập tức</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Nền tảng đọc sách số online 100%</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        <span>Hỗ trợ kết thúc sớm hoặc gia hạn online</span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
