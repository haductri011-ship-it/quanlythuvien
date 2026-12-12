<x-app-layout>
    @section('title', 'Câu hỏi thường gặp (FAQs) - THƯ VIỆN')

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-extrabold text-2xl text-slate-700 dark:text-white tracking-tight">
                    Câu hỏi thường gặp (FAQs)
                </h2>
                <p class="text-sm text-slate-500 dark:text-slate-400 mt-0.5">
                    Giải đáp tất cả thắc mắc về quy trình thuê sách, đặt cọc, gia hạn và chính sách bảo quản.
                </p>
            </div>
            <a href="{{ route('products.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm shadow-sm transition">
                <span>Xem kho sách</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8" 
         x-data="{ 
            activeAccordion: 1, 
            searchQuery: '',
            toggle(id) { 
                this.activeAccordion = this.activeAccordion === id ? null : id; 
            }
         }">
        
        <!-- Search Box -->
        <div class="relative">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
            <input type="text" 
                   x-model="searchQuery" 
                   placeholder="Tìm kiếm câu hỏi (VD: tiền cọc, gia hạn, trả sách, phí ship)..." 
                   class="w-full pl-12 pr-4 py-3.5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-white placeholder-slate-400 shadow-xs focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm transition">
        </div>

        <!-- FAQs Accordion List -->
        <div class="space-y-4">
            @php
                $faqs = [
                    [
                        'id' => 1,
                        'category' => 'Thuê & Mượn sách',
                        'question' => 'Quy trình thuê hoặc mượn sách trực tuyến tại GenZ BookHub như thế nào?',
                        'answer' => 'Rất đơn giản! Bạn chỉ cần chọn cuốn sách muốn đọc, bấm "Thêm vào giỏ sách" hoặc "Thuê ngay". Chọn số ngày muốn thuê (từ 1 đến 60 ngày), điền địa chỉ nhận sách và xác nhận thanh toán. Sách sẽ được đóng gói cẩn thận và chuyển phát tận tay bạn trong vòng 2-24h.'
                    ],
                    [
                        'id' => 2,
                        'category' => 'Đặt cọc & Tiền cọc',
                        'question' => 'Tôi có cần đặt cọc khi thuê sách không? Tiền cọc được hoàn lại khi nào?',
                        'answer' => 'Để bảo vệ ấn phẩm, bạn sẽ thanh toán tiền cọc tương đương với giá bìa của cuốn sách. Số tiền cọc này sẽ được hoàn trả 100% về tài khoản/ví của bạn ngay khi kết thúc thời hạn thuê hoặc hoàn tất đơn trên hệ thống trực tuyến.'
                    ],
                    [
                        'id' => 3,
                        'category' => 'Gia hạn trực tuyến',
                        'question' => 'Nếu gần hết hạn mà tôi chưa đọc xong thì làm sao để gia hạn thêm?',
                        'answer' => 'Bạn hoàn toàn có thể gia hạn online! Hãy vào mục "Lịch sử thuê - mượn sách" trên thanh điều hướng, tìm đơn sách đang thuê và bấm nút "Gia hạn thêm". Bạn có thể chọn thêm từ 1 đến 60 ngày. Hệ thống sẽ tự động tính toán phí phát sinh và gia hạn thời hạn trả sách tức thì.'
                    ],
                    [
                        'id' => 4,
                        'category' => 'Trả sách & Hoàn tất đơn',
                        'question' => 'Tôi muốn trả sách sớm trước hạn thì có được hoàn lại tiền thuê các ngày thừa không?',
                        'answer' => 'Có! Khi bạn hoàn trả sách sớm hơn thời hạn đã đăng ký, hệ thống sẽ tự động ghi nhận trạng thái "Trả sớm" và tính toán hoàn lại phần phí thuê của các ngày còn lại chưa sử dụng vào ví tài khoản của bạn.'
                    ],
                    [
                        'id' => 5,
                        'category' => 'Đọc sách trực tuyến 24/7',
                        'question' => 'Tôi có thể đọc sách online ngay sau khi thuê hoặc mượn không? Có cần chờ giao nhận không?',
                        'answer' => 'Bạn có thể đọc ngay lập tức! Thư viện GenZ là nền tảng đọc và thuê sách trực tuyến 100% trên nền tảng web. Ngay sau khi bấm mượn hoặc thuê sách, hệ thống sẽ mở khóa sách và bạn có thể đọc sách trực tuyến mọi lúc, mọi nơi 24/7 trên điện thoại, máy tính bảng hoặc máy tính cá nhân mà không cần chờ đợi giao nhận vật lý.'
                    ],
                    [
                        'id' => 6,
                        'category' => 'Bảo mật & Bản quyền số',
                        'question' => 'Quy định về bảo mật và bản quyền ấn phẩm số trên thư viện như thế nào?',
                        'answer' => 'Mọi ấn phẩm và nội dung sách đều được mã hóa và bảo hộ bản quyền số phục vụ mục đích đọc và nghiên cứu trực tuyến của độc giả. Bạn có thể lưu đánh dấu trang, ghi chú và tiếp tục đọc liền mạch trên mọi thiết bị cá nhân mọi lúc, mọi nơi.'
                    ],
                    [
                        'id' => 7,
                        'category' => 'Gói Thành viên VIP',
                        'question' => 'Gói đọc sách VIP mang lại những quyền lợi đặc quyền gì?',
                        'answer' => 'Thành viên VIP được miễn phí thuê sách hoàn toàn cho hàng nghìn đầu sách có sẵn, miễn phí cọc sách, mở khóa & đọc sách online ngay lập tức 24/7 không giới hạn, tích lũy điểm EXP nâng hạng và nhận quà tặng đặc biệt mỗi tháng từ GenZ BookHub!'
                    ]
                ];
            @endphp

            @foreach($faqs as $faq)
                <div x-show="searchQuery === '' || '{{ strtolower($faq['question'] . ' ' . $faq['answer'] . ' ' . $faq['category']) }}'.includes(searchQuery.toLowerCase())"
                     class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 overflow-hidden shadow-xs transition duration-200">
                    <button type="button" 
                            @click="toggle({{ $faq['id'] }})"
                            class="w-full text-left p-5 flex items-center justify-between gap-4 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-850 transition">
                        <div class="flex items-center gap-3">
                            <span class="text-xs font-black px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-400 border border-indigo-200/60 dark:border-indigo-800/60 shrink-0">
                                {{ $faq['category'] }}
                            </span>
                            <span class="text-sm sm:text-base font-bold text-slate-700 dark:text-white leading-snug">
                                {{ $faq['question'] }}
                            </span>
                        </div>
                        <svg class="w-5 h-5 text-slate-400 transition-transform duration-200 shrink-0"
                             :class="{ 'rotate-180 text-indigo-600': activeAccordion === {{ $faq['id'] }} }"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div x-show="activeAccordion === {{ $faq['id'] }}"
                         x-collapse
                         class="px-5 pb-5 pt-1 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed border-t border-slate-100 dark:border-slate-800/80">
                        <div class="mt-2 p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50">
                            {{ $faq['answer'] }}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Contact Support Box -->
        <div class="p-6 rounded-3xl bg-slate-100 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div>
                <h4 class="font-bold text-slate-700 dark:text-white text-sm">Chưa tìm thấy câu trả lời bạn cần?</h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Đội ngũ hỗ trợ trực tuyến của chúng tôi luôn sẵn sàng 24/7 để đồng hành cùng bạn.</p>
            </div>
            <a href="mailto:thuvien@example.com" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 font-bold text-xs shadow-xs hover:bg-slate-800 transition shrink-0">
                Gửi câu hỏi hỗ trợ
            </a>
        </div>
    </div>
</x-app-layout>
