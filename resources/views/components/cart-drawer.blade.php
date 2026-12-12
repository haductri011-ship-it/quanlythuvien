@if (!auth()->check() || auth()->user()->role !== 'admin')
<!-- SHOPEE STYLE RENTAL & BORROW CART DRAWER -->
<div x-data="{
        isCartOpen: false,
        customDays: 7,

        init() {
            this.isCartOpen = Boolean(window.isCartOpen);
            window.addEventListener('cart-drawer-state-change', (e) => {
                this.isCartOpen = Boolean(e.detail.isOpen);
            });
        },

        open() {
            this.isCartOpen = true;
            window.setIsCartOpen(true);
            if (window.Alpine && window.Alpine.store && window.Alpine.store('cart')) {
                window.Alpine.store('cart').openDrawer();
            }
        },

        close() {
            this.isCartOpen = false;
            window.setIsCartOpen(false);
            if (window.Alpine && window.Alpine.store && window.Alpine.store('cart')) {
                window.Alpine.store('cart').closeDrawer();
            }
        },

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

        handleCheckoutClick() {
            if ($store.cart.selectedCount === 0) {
                $store.cart.notify('Vui lòng chọn ít nhất 1 cuốn sách muốn thuê/mượn!', 'error');
                return;
            }
            this.close();
            window.location.href = '{{ route('cart.index') }}';
        }
    }" 
    @open-cart-drawer.window="open()"
    @close-cart-drawer.window="close()"
    @keydown.escape.window="close()" 
    class="relative z-50">

    <!-- Backdrop nền mờ với hiệu ứng fade nhẹ nhàng -->
    <div x-show="isCartOpen || $store.cart.drawerOpen" 
         x-transition:enter="transition-opacity ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="close()"
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs transition-opacity cursor-pointer z-40" 
         style="display: none;"></div>

    <!-- Slide-over Drawer trượt mượt mà từ bên phải màn hình -->
    <div x-show="isCartOpen || $store.cart.drawerOpen"
         x-transition:enter="transform transition ease-out duration-300"
         x-transition:enter-start="translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transform transition ease-in duration-250"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="translate-x-full"
         class="fixed inset-y-0 right-0 max-w-full flex pl-8 sm:pl-10 pointer-events-none z-50" 
         style="display: none;">

        <div @click.outside="if ((isCartOpen || $store.cart.drawerOpen) && !$store.cart.confirmModal?.show) close()"
             class="w-screen max-w-md sm:max-w-lg lg:max-w-xl bg-white dark:bg-slate-900 shadow-2xl flex flex-col border-l border-slate-200/90 dark:border-slate-800 h-full pointer-events-auto">
            
            <!-- 1. Header Giỏ hàng kiểu Shopee -->
            <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between bg-white dark:bg-slate-900 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-amber-500/10 dark:bg-amber-400/10 text-amber-600 dark:text-amber-400 flex items-center justify-center border border-amber-500/20 shadow-2xs">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base sm:text-lg font-black text-slate-700 dark:text-white">Giỏ Sách Thuê / Mượn</h2>
                            <span x-show="$store.cart.count > 0" 
                                  x-text="$store.cart.count" 
                                  class="text-xs px-2 py-0.5 rounded-full font-bold bg-amber-100 dark:bg-amber-950/80 text-amber-800 dark:text-amber-300 border border-amber-300/60 dark:border-amber-800">
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Chọn sách bạn muốn mượn đọc hoặc thuê đợt này</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" 
                            @click="close(); $store.cart.closeDrawer()" 
                            onclick="if(window.closeCartDrawer) window.closeCartDrawer();"
                            class="p-2 rounded-xl text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                            title="Đóng giỏ hàng">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- 2. Thanh Thao tác Giỏ hàng: Chọn tất cả / Xóa (Dark Tone #1E293B & Bo góc mượt mà) --}}
            <div x-show="$store.cart.count > 0" class="p-3 sm:px-4 bg-white dark:bg-slate-900 border-b border-slate-200/80 dark:border-slate-800 shrink-0">
                <div class="px-3.5 py-2.5 rounded-2xl bg-[#1E293B] text-white border border-slate-700/80 shadow-md flex items-center justify-between gap-2.5">
                    <!-- Checkbox & Chữ Chọn tất cả (Màu trắng sáng rõ nét) -->
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none group">
                        <input type="checkbox" 
                               :checked="$store.cart.allSelected" 
                               @change="$store.cart.toggleSelectAll($event.target.checked)" 
                               class="book-checkbox w-4.5 h-4.5 rounded-md border border-slate-500 bg-slate-800/80 hover:border-amber-400 checked:bg-amber-500 checked:border-amber-500 focus:outline-none focus:ring-0 focus:ring-offset-0 transition-all duration-150 transform active:scale-95 cursor-pointer">
                        <span class="text-xs sm:text-sm font-black text-white tracking-wide flex items-center gap-1.5">
                            <span>Chọn tất cả</span>
                            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-slate-800/90 text-amber-400 border border-slate-700/80">
                                <span x-text="$store.cart.count"></span> cuốn
                            </span>
                        </span>
                    </label>

                    <!-- Nút Xóa duy nhất: Xóa (x) (chỉ hiện khi có chọn sản phẩm, ẩn khi chưa chọn) -->
                    <div class="flex items-center">
                        <button x-show="$store.cart.selectedCount > 0"
                                x-transition:enter="transition ease-out duration-150"
                                x-transition:enter-start="opacity-0 scale-95"
                                x-transition:enter-end="opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-100"
                                x-transition:leave-start="opacity-100 scale-100"
                                x-transition:leave-end="opacity-0 scale-95"
                                type="button" 
                                @click.stop="deleteSelected()" 
                                class="relative z-10 pointer-events-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 hover:text-white border border-rose-500/40 hover:border-rose-500/60 text-xs font-bold transition-all duration-150 cursor-pointer active:scale-95 shadow-2xs group"
                                title="Xóa các sản phẩm đã chọn khỏi giỏ hàng">
                            <svg class="w-3.5 h-3.5 text-rose-400 transition-transform group-hover:scale-110 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                            <span class="pointer-events-none">Xóa (<span x-text="$store.cart.selectedCount"></span>)</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 3. Toolbar: Chỉnh số ngày thuê cho cả giỏ hoặc các mục đã chọn -->
            <div x-show="$store.cart.count > 0" class="px-4 py-2.5 bg-slate-100/70 dark:bg-slate-800/50 border-b border-slate-200/80 dark:border-slate-800 shrink-0">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div class="text-[11px] font-bold text-slate-600 dark:text-slate-300 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Thời hạn chung:</span>
                    </div>

                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button type="button" @click="applyDays(3)" class="px-2.5 py-1 text-[11px] font-bold rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 transition cursor-pointer shadow-2xs">3 ngày</button>
                        <button type="button" @click="applyDays(7)" class="px-2.5 py-1 text-[11px] font-bold rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 transition cursor-pointer shadow-2xs">7 ngày</button>
                        <button type="button" @click="applyDays(14)" class="px-2.5 py-1 text-[11px] font-bold rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 transition cursor-pointer shadow-2xs">14 ngày</button>
                        <button type="button" @click="applyDays(30)" class="px-2.5 py-1 text-[11px] font-bold rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-750 transition cursor-pointer shadow-2xs">30 ngày</button>
                    </div>
                </div>
            </div>

            <!-- 4. Danh sách các đầu sách (Scrollable Body) - Tự động phân rõ 2 nhóm -->
            <div class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-6">

                <!-- Khi giỏ hàng trống -->
                <div x-show="$store.cart.count === 0" class="py-20 text-center space-y-4">
                    <div class="w-20 h-20 mx-auto rounded-3xl bg-slate-100 dark:bg-slate-800 text-slate-400 dark:text-slate-500 flex items-center justify-center">
                        <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-base text-slate-800 dark:text-slate-200">Giỏ sách của bạn đang trống</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-xs mx-auto">
                            Khám phá ngay kho sách phong phú và chọn những cuốn sách bạn yêu thích để bắt đầu!
                        </p>
                    </div>
                    <div class="pt-2">
                        <a href="{{ route('products.index') }}" 
                           @click="$store.cart.closeDrawer()" 
                           class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-bold text-xs shadow-md hover:scale-105 transition-all">
                            <span>Khám phá kho sách</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>

                <!-- NHÓM 1: SÁCH THUÊ (CÓ PHÍ) -->
                <div x-show="$store.cart.rentCount > 0" class="space-y-3">
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-blue-500 ring-2 ring-blue-500/20"></span>
                            <span class="text-xs font-black uppercase tracking-wider text-blue-600 dark:text-blue-400">
                                Sách thuê (Có phí)
                            </span>
                            <span x-text="'(' + $store.cart.rentCount + ')'" class="text-xs font-bold text-slate-400"></span>
                        </div>
                        <span class="text-[10px] font-semibold text-slate-400">3%/ngày • >7 ngày: 2%</span>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="item in $store.cart.rentItems" :key="item.id">
                            <div x-show="!$store.cart.isDeleting(item.id)"
                                 x-transition:leave="transition-all ease-in duration-300 transform"
                                 x-transition:leave-start="opacity-100 scale-100 translate-x-0 max-h-[300px]"
                                 x-transition:leave-end="opacity-0 scale-95 -translate-x-4 max-h-0 !py-0 !my-0 !border-transparent overflow-hidden"
                                 class="p-3.5 bg-slate-50/80 dark:bg-slate-800/40 rounded-2xl border transition-all duration-300 overflow-hidden"
                                 :class="[
                                     item.selected !== false ? 'border-blue-400/60 dark:border-blue-500/40 shadow-2xs' : 'border-slate-200/80 dark:border-slate-750 opacity-70',
                                     $store.cart.isDeleting(item.id) ? 'cart-item-removing' : ''
                                 ]">
                                
                                <div class="flex items-start gap-3">
                                    <!-- Checkbox riêng cho từng cuốn sách -->
                                    <div class="pt-1 shrink-0">
                                        <input type="checkbox" 
                                               :checked="item.selected !== false" 
                                               @change="$store.cart.toggleSelect(item.id)" 
                                               class="book-checkbox w-4.5 h-4.5 rounded-md border border-slate-400 dark:border-slate-600 bg-white dark:bg-slate-800/60 hover:border-amber-400 checked:bg-amber-500 checked:border-amber-500 focus:outline-none focus:ring-0 focus:ring-offset-0 transition-all duration-150 transform active:scale-95 cursor-pointer">
                                    </div>

                                    <!-- Ảnh bìa sách thu nhỏ -->
                                    <div class="w-12 h-16 rounded-xl bg-slate-200 dark:bg-slate-700 overflow-hidden shrink-0 border border-slate-200/60 dark:border-slate-700">
                                        <template x-if="item.image_url">
                                            <img :src="item.image_url" :alt="item.name" class="w-full h-full object-cover">
                                        </template>
                                        <template x-if="!item.image_url">
                                            <div class="w-full h-full flex items-center justify-center text-base">📖</div>
                                        </template>
                                    </div>

                                    <!-- Tên sách & tác giả -->
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-xs sm:text-sm font-bold text-slate-700 dark:text-white line-clamp-1" x-text="item.name"></h4>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5" x-text="item.author || 'Thư viện'"></p>
                                        <div class="text-[11px] text-amber-600 dark:text-amber-400 font-semibold mt-1">
                                            Chuẩn: <span x-text="$store.cart.formatMoney(item.daily_rental_rate) + '/ngày'"></span>
                                        </div>
                                    </div>

                                    <!-- Nút xóa sách (Icon thùng rác) -->
                                    <button type="button" 
                                            @click.stop="deleteItem(item.id)" 
                                            class="relative z-10 pointer-events-auto p-1.5 text-slate-400 hover:text-rose-500 hover:bg-rose-500/10 rounded-lg transition-colors cursor-pointer shrink-0 active:scale-95" 
                                            title="Xóa khỏi giỏ">
                                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>

                                <!-- Thanh điều khiển: Đổi loại, Chỉnh ngày riêng & Tạm tính -->
                                <div class="flex items-center justify-between pt-2.5 mt-2 border-t border-slate-200/60 dark:border-slate-700/60">
                                    <div class="flex items-center gap-2">
                                        <!-- Chuyển sang mượn (0đ) -->
                                        <button type="button" 
                                                @click="$store.cart.setType(item.id, 'borrow')" 
                                                class="text-[10px] font-bold px-2 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-400 border border-emerald-300/60 hover:bg-emerald-100 transition cursor-pointer">
                                            Đổi sang Mượn (0đ)
                                        </button>

                                        <!-- Stepper số ngày thuê riêng cho cuốn này -->
                                        <div class="flex items-center border border-slate-200 dark:border-slate-700 rounded-lg overflow-hidden bg-white dark:bg-slate-900">
                                            <button type="button" 
                                                    @click="$store.cart.setDays(item.id, Math.max(1, item.rental_days - 1))" 
                                                    class="px-2 py-0.5 text-xs text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition">-</button>
                                            <input type="number" 
                                                   min="1" 
                                                   max="365" 
                                                   :value="item.rental_days" 
                                                   @change="$store.cart.setDays(item.id, $event.target.value)" 
                                                   class="w-11 text-center text-xs font-bold py-0.5 border-0 focus:ring-0 text-slate-800 dark:text-slate-100 bg-transparent p-0">
                                            <span class="text-[10px] text-slate-400 pr-1.5 font-medium">ngày</span>
                                            <button type="button" 
                                                    @click="$store.cart.setDays(item.id, item.rental_days + 1)" 
                                                    class="px-2 py-0.5 text-xs text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 transition">+</button>
                                        </div>
                                    </div>

                                    <div class="text-right">
                                        <span class="text-xs font-black text-amber-600 dark:text-amber-400 block" 
                                              x-text="$store.cart.formatMoney($store.cart.calculateItemPrice(item))">
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- NHÓM 2: SÁCH MƯỢN (0Đ MIỄN PHÍ) -->
                <div x-show="$store.cart.borrowCount > 0" class="space-y-3">
                    <div class="flex items-center justify-between pb-1.5 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-emerald-500/20"></span>
                            <span class="text-xs font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                                Sách mượn (0đ miễn phí)
                            </span>
                            <span x-text="'(' + $store.cart.borrowCount + ')'" class="text-xs font-bold text-slate-400"></span>
                        </div>
                        <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">0 ₫ / Đơn mượn</span>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="item in $store.cart.borrowItems" :key="item.id">
                            <div x-show="!$store.cart.isDeleting(item.id)"
                                 x-transition:leave="transition-all ease-in duration-300 transform"
                                 x-transition:leave-start="opacity-100 scale-100 translate-x-0 max-h-[300px]"
                                 x-transition:leave-end="opacity-0 scale-95 -translate-x-4 max-h-0 !py-0 !my-0 !border-transparent overflow-hidden"
                                 class="p-3.5 bg-slate-50/80 dark:bg-slate-800/40 rounded-2xl border transition-all duration-300 overflow-hidden"
                                 :class="[
                                     item.selected !== false ? 'border-emerald-400/60 dark:border-emerald-500/40 shadow-2xs' : 'border-slate-200/80 dark:border-slate-750 opacity-70',
                                     $store.cart.isDeleting(item.id) ? 'cart-item-removing' : ''
                                 ]">
                                
                                <div class="flex items-start gap-3">
                                    <!-- Checkbox riêng cho từng cuốn sách -->
                                    <div class="pt-1 shrink-0">
                                        <input type="checkbox" 
                                               :checked="item.selected !== false" 
                                               @change="$store.cart.toggleSelect(item.id)" 
                                               class="book-checkbox w-4.5 h-4.5 rounded-md border border-slate-400 dark:border-slate-600 bg-white dark:bg-slate-800/60 hover:border-amber-400 checked:bg-amber-500 checked:border-amber-500 focus:outline-none focus:ring-0 focus:ring-offset-0 transition-all duration-150 transform active:scale-95 cursor-pointer">
                                    </div>

                                    <!-- Ảnh bìa sách thu nhỏ -->
                                    <div class="w-12 h-16 rounded-xl bg-slate-200 dark:bg-slate-700 overflow-hidden shrink-0 border border-slate-200/60 dark:border-slate-700">
                                        <template x-if="item.image_url">
                                            <img :src="item.image_url" :alt="item.name" class="w-full h-full object-cover">
                                        </template>
                                        <template x-if="!item.image_url">
                                            <div class="w-full h-full flex items-center justify-center text-base">📖</div>
                                        </template>
                                    </div>

                                    <!-- Tên sách & tác giả -->
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-xs sm:text-sm font-bold text-slate-700 dark:text-white line-clamp-1" x-text="item.name"></h4>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5" x-text="item.author || 'Thư viện'"></p>
                                        <div class="text-[11px] text-emerald-600 dark:text-emerald-400 font-bold mt-1">
                                            Đọc & mượn miễn phí (0đ)
                                        </div>
                                    </div>

                                    <!-- Nút xóa sách (Icon thùng rác) -->
                                    <button type="button" 
                                            @click.stop="deleteItem(item.id)" 
                                            class="relative z-10 pointer-events-auto p-1.5 text-slate-400 hover:text-rose-500 hover:bg-rose-500/10 rounded-lg transition-colors cursor-pointer shrink-0 active:scale-95" 
                                            title="Xóa khỏi giỏ">
                                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>

                                <!-- Thanh điều khiển: Đổi sang thuê, Chỉnh ngày mượn riêng & Chi phí -->
                                <div class="flex items-center justify-between pt-2.5 mt-2 border-t border-slate-200/60 dark:border-slate-700/60">
                                    <div class="flex items-center gap-2">
                                        <!-- Chuyển sang thuê (Có phí) -->
                                        <button type="button" 
                                                @click="$store.cart.setType(item.id, 'rent')" 
                                                class="text-[10px] font-bold px-2 py-1 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-400 border border-blue-300/60 hover:bg-blue-100 transition cursor-pointer">
                                            Đổi sang Thuê
                                        </button>

                                        <!-- Thời hạn mượn cố định 2 ngày (Chính sách mượn sách) -->
                                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50/80 dark:bg-emerald-950/40 border border-emerald-300/60 dark:border-emerald-700/60 text-emerald-700 dark:text-emerald-300 text-xs font-bold select-none shadow-2xs" title="Chính sách mượn sách miễn phí: Cố định 2 ngày">
                                            <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>2 ngày</span>
                                            <span class="text-[10px] font-semibold text-emerald-600/80 dark:text-emerald-400/80 uppercase tracking-wider">(Cố định)</span>
                                        </div>
                                    </div>

                                    <div class="text-right">
                                        <span class="text-xs font-black text-emerald-600 dark:text-emerald-400 block">
                                            0 ₫
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

            </div>

            <!-- 5. FOOTER TÍNH TIỀN & THANH TOÁN (STICKY FOOTER KIỂU SHOPEE) -->
            <div x-show="$store.cart.count > 0" class="sticky bottom-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur-md border-t border-slate-200 dark:border-slate-800 shadow-2xl p-4 sm:p-5 space-y-3 z-20 shrink-0">
                <!-- Checkbox chọn tất cả & Tổng thanh toán realtime -->
                <div class="flex items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" 
                               :checked="$store.cart.allSelected" 
                               @change="$store.cart.toggleSelectAll($event.target.checked)" 
                               class="book-checkbox w-4.5 h-4.5 rounded-md border border-slate-400 dark:border-slate-600 bg-white dark:bg-slate-800/60 hover:border-amber-400 checked:bg-amber-500 checked:border-amber-500 focus:outline-none focus:ring-0 focus:ring-offset-0 transition-all duration-150 transform active:scale-95 cursor-pointer">
                        <span class="text-xs font-bold text-slate-700 dark:text-slate-300">
                            Tất cả (<span x-text="$store.cart.selectedCount + '/' + $store.cart.count"></span>)
                        </span>
                    </label>

                    <div class="text-right">
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            Tổng thanh toán (<span class="font-bold text-slate-700 dark:text-white" x-text="$store.cart.selectedCount"></span> sản phẩm):
                        </div>
                        <div class="flex items-center justify-end gap-1.5 mt-0.5">
                            <span class="text-xl sm:text-2xl font-black text-amber-600 dark:text-amber-400" 
                                  x-text="$store.cart.formatMoney($store.cart.selectedTotalPrice)">
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Nút hành động 'Xác nhận Thuê / Mượn' (Shopee Checkout Style) dẫn thẳng tới trang Checkout -->
                <button type="button" 
                        @click="window.createRippleEffect($event); handleCheckoutClick()" 
                        :disabled="$store.cart.selectedCount === 0"
                        class="relative overflow-hidden w-full py-3.5 px-5 rounded-2xl bg-gradient-to-r from-amber-500 via-amber-600 to-amber-700 hover:from-amber-600 hover:to-amber-800 text-white font-black text-sm sm:text-base shadow-lg shadow-amber-500/25 hover:shadow-xl hover:shadow-amber-500/35 transition-all flex items-center justify-center gap-2.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed disabled:shadow-none active:scale-98">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span x-text="$store.cart.selectedCount > 0 ? ('Xác nhận Thuê / Mượn (' + $store.cart.selectedCount + ' cuốn)') : 'Vui lòng chọn sách để tiếp tục'"></span>
                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>
            </div>

        </div>
    </div>

    <!-- CUSTOM MODAL CONFIRM (THAY THẾ WINDOW.CONFIRM MẶC ĐỊNH CỦA TRÌNH DUYỆT) -->
    <div x-show="$store.cart.confirmModal.show" 
         x-transition:enter="transition-opacity ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @keydown.escape.window="$store.cart.closeConfirm()"
         role="dialog"
         aria-modal="true"
         class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs" 
         style="display: none;">
        
        <!-- Dialog Container -->
        <div x-show="$store.cart.confirmModal.show"
             x-transition:enter="transition ease-out duration-250 transform"
             x-transition:enter-start="opacity-0 scale-95 translate-y-3"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150 transform"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-3"
             @click.outside="$store.cart.closeConfirm()"
             class="w-full max-w-sm sm:max-w-md max-h-[90vh] overflow-y-auto bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/90 dark:border-slate-800 shadow-2xl p-6 sm:p-7 space-y-5 text-center sm:text-left relative">
            
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4">
                <!-- Icon cảnh báo nổi bật màu đỏ -->
                <div class="w-12 h-12 rounded-2xl bg-rose-500/10 dark:bg-rose-500/20 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0 border border-rose-500/20 shadow-xs">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </div>

                <div class="space-y-1.5 flex-1">
                    <h3 class="text-base sm:text-lg font-black text-slate-700 dark:text-white" 
                        x-text="$store.cart.confirmModal.title">
                        Xác nhận xóa
                    </h3>
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 font-medium leading-relaxed" 
                       x-text="$store.cart.confirmModal.message">
                    </p>
                </div>
            </div>

            <!-- 2 Nút thao tác: [Hủy] (Màu trung tính/Xám) và [Xác nhận xóa] (Màu đỏ/Cảnh báo) -->
            <div class="pt-2 flex items-center justify-end gap-3 border-t border-slate-100 dark:border-slate-800">
                <button type="button" 
                        @click="$store.cart.closeConfirm()" 
                        class="flex-1 sm:flex-initial px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-750 text-slate-700 dark:text-slate-300 font-bold text-sm transition cursor-pointer active:scale-95 shadow-2xs">
                    Hủy
                </button>
                <button type="button" 
                        @click="$store.cart.executeConfirm()" 
                        class="flex-1 sm:flex-initial px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm shadow-md shadow-rose-600/25 hover:shadow-lg transition cursor-pointer active:scale-95 flex items-center justify-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>Xác nhận xóa</span>
                </button>
            </div>
        </div>
    </div>
</div>
@endif


