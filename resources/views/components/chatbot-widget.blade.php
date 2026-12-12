@if (!request()->routeIs('chatbot'))
<div x-data="chatbotWidget" class="select-none font-sans">

    <!-- CỬA SỔ CHATBOX NỔI (Đã mở rộng sang trái, đồng bộ 100% màu Dark Slate & Amber của Thư viện Gen Z, giữ nguyên toàn bộ cơ chế) -->
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-250 transform"
         x-transition:enter-start="opacity-0 translate-y-6 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-6 scale-95"
         @click.outside="open = false"
         class="fixed bottom-24 right-5 sm:right-6 z-[9999] w-[calc(100vw-2.5rem)] sm:w-[500px] md:w-[540px] lg:w-[560px] h-[640px] max-h-[86vh] flex flex-col bg-slate-950/95 border border-slate-700/80 rounded-3xl shadow-2xl shadow-black/80 overflow-hidden ring-1 ring-white/10 backdrop-blur-2xl">

        <!-- Header: Đồng bộ màu Dark Slate & Vàng Amber Thư viện Gen Z, Pulsing dot & Xóa lịch sử -->
        <div class="px-5 py-4 bg-slate-900/95 border-b border-slate-800 text-white flex items-center justify-between shrink-0 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="relative w-9 h-9 rounded-xl bg-gradient-to-tr from-amber-600 via-amber-500 to-amber-400 text-slate-950 font-black flex items-center justify-center text-xs shadow-md shadow-amber-500/25 shrink-0">
                    AI
                    <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-slate-900 animate-pulse"></span>
                </div>
                <div>
                    <h3 class="font-extrabold text-white text-[15px] sm:text-base tracking-wide flex items-center gap-2 leading-tight">
                        Trợ lý ảo Thư viện
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Online
                        </span>
                    </h3>
                    <p class="text-[11px] text-slate-400 font-medium mt-0.5">Thư viện Gen Z • Tìm &amp; Thuê sách 24/7</p>
                </div>
            </div>

            <div class="flex items-center gap-1.5">
                <!-- Nút Xóa lịch sử -->
                <button type="button" 
                        @click="resetChat()"
                        title="Xóa toàn bộ lịch sử trò chuyện"
                        class="text-xs font-semibold text-slate-300 hover:text-white px-2.5 py-1.5 rounded-xl hover:bg-slate-800 border border-slate-700/80 transition cursor-pointer">
                    Xóa lịch sử
                </button>

                <!-- Nút đóng cửa sổ chat -->
                <button type="button" 
                        @click="open = false"
                        title="Đóng cửa sổ"
                        class="p-2 text-slate-400 hover:text-white rounded-xl hover:bg-slate-800 transition cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Khung hiển thị nội dung tin nhắn (Cuộn dọc 100%, không quẹt ngang) -->
        <div id="widget-chat-messages" class="flex-1 overflow-y-auto overflow-x-hidden p-4 sm:p-5 space-y-4 chat-custom-scroll bg-slate-950/60">
            <!-- Tin nhắn chào mừng ban đầu chuẩn màu thư viện -->
            <div class="flex justify-start animate-fade-in w-full">
                <div class="w-full p-4 rounded-2xl rounded-bl-xs bg-slate-900/90 text-slate-100 text-[14px] leading-relaxed border border-slate-800 shadow-md">
                    Dạ chào bạn! Chào mừng bạn đến với <strong class="text-amber-400 font-bold">Thư viện Gen Z</strong>.<br>
                    Bạn cần tìm cuốn sách nào (như <strong class="font-semibold text-white">Hoa Hồng Xứ Khác, Mắt Biếc...</strong>) hay nhờ gợi ý <strong class="font-semibold text-amber-400">sách tình cảm, boy love, bách khoa, sách hot</strong> cứ nhắn mình nhé!
                </div>
            </div>
        </div>

        <!-- Hàng câu hỏi gợi ý nhanh: Đồng bộ Dark Slate & Amber -->
        <div class="px-3.5 py-2.5 bg-slate-900/95 border-t border-slate-800 flex items-center gap-2 overflow-x-auto scrollbar-none shrink-0">
            <button type="button" 
                    @click="sendMessage('Bách Khoa Toàn Thư')"
                    class="shrink-0 text-xs font-semibold px-3 py-1 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Bách Khoa Toàn Thư
            </button>
            <button type="button" 
                    @click="sendMessage('sách hành động')"
                    class="shrink-0 text-xs font-semibold px-3 py-1 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Sách hành động
            </button>
            <button type="button" 
                    @click="sendMessage('Hoa Hồng Xứ Khác')"
                    class="shrink-0 text-xs font-semibold px-3 py-1 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Hoa Hồng Xứ Khác
            </button>
            <button type="button" 
                    @click="sendMessage('boy love')"
                    class="shrink-0 text-xs font-semibold px-3 py-1 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Boy Love
            </button>
            <button type="button" 
                    @click="sendMessage('gợi ý một số sách tình cảm')"
                    class="shrink-0 text-xs font-semibold px-3 py-1 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Sách tình cảm
            </button>
            <button type="button" 
                    @click="sendMessage('sách hot tháng')"
                    class="shrink-0 text-xs font-semibold px-3 py-1 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Sách hot tháng
            </button>
        </div>

        <!-- Ô nhập liệu & nút Gửi vàng Amber nổi bật -->
        <form @submit.prevent="sendMessage()" class="p-3 sm:p-3.5 bg-slate-900/95 border-t border-slate-800 flex items-center gap-2.5 shrink-0">
            <input id="widget-chat-input"
                   type="text" 
                   x-model="inputMsg" 
                   :disabled="loading"
                   placeholder="Hỏi tên sách, giá cả, đặt mượn..."
                   maxlength="1000"
                   class="flex-1 bg-slate-800/90 text-white placeholder-slate-400 text-sm px-4 py-3 rounded-2xl border border-slate-700/80 focus:outline-none focus:border-amber-500/60 focus:bg-slate-800 focus:ring-2 focus:ring-amber-500/20 transition font-sans" />
            <button type="submit" 
                    :disabled="loading || !inputMsg.trim()"
                    class="px-5 py-3 rounded-2xl bg-amber-500 hover:bg-amber-400 disabled:opacity-40 disabled:cursor-not-allowed text-slate-950 font-extrabold text-sm transition shadow-lg shadow-amber-500/20 shrink-0 cursor-pointer flex items-center justify-center">
                Gửi
            </button>
        </form>
    </div>

    <!-- NÚT TRÒ CHUYỆN NỔI DẠNG TRÒN (FAB) GÓC PHẢI DƯỚI (Vàng Amber khớp giao diện thư viện) -->
    <div class="fixed bottom-6 right-6 z-[9999]">
        <button type="button" 
                @click="open = !open" 
                class="w-14 h-14 rounded-full bg-gradient-to-tr from-amber-600 via-amber-500 to-amber-400 text-slate-950 shadow-2xl shadow-amber-500/30 flex items-center justify-center cursor-pointer hover:scale-105 active:scale-95 transition-all duration-200 ring-2 ring-white/20"
                :title="open ? 'Đóng Trợ lý ảo' : 'Mở Trợ lý ảo Thư viện'">
            <!-- Icon khi đang mở: Dấu X -->
            <template x-if="open">
                <svg class="w-6 h-6 text-slate-950" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </template>
            <!-- Icon khi đang đóng: Bong bóng chat -->
            <template x-if="!open">
                <svg class="w-6 h-6 text-slate-950" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>
                </svg>
            </template>
        </button>
    </div>

    <!-- Thanh cuộn hổ phách mượt mà theo chiều dọc -->
    <style>
        .chat-custom-scroll {
            scrollbar-width: thin !important;
            scrollbar-color: rgba(245, 158, 11, 0.4) transparent !important;
        }
        .chat-custom-scroll::-webkit-scrollbar {
            width: 5px !important;
        }
        .chat-custom-scroll::-webkit-scrollbar-track {
            background: transparent !important;
        }
        .chat-custom-scroll::-webkit-scrollbar-thumb {
            background: rgba(245, 158, 11, 0.4) !important;
            border-radius: 9999px !important;
        }
    </style>
</div>

<!-- SCRIPT KHỞI TẠO ALPINE.JS AN TOÀN -->
<script>
    (function() {
        const initChatbotWidget = () => {
            if (!window.Alpine) return;

            window.Alpine.data('chatbotWidget', () => ({
                open: false,
                loading: false,
                inputMsg: '',

                init() {
                    this.loadSavedHistory();
                    this.$watch('open', value => {
                        if (value) {
                            this.$nextTick(() => {
                                this.scrollToBottom();
                                const inputEl = document.getElementById('widget-chat-input');
                                if (inputEl) inputEl.focus();
                            });
                        }
                    });
                },

                async loadSavedHistory() {
                    try {
                        const res = await fetch('{{ route('chatbot.history') }}');
                        const data = await res.json().catch(() => ({}));
                        if (data && data.messages && data.messages.length > 0) {
                            const box = document.getElementById('widget-chat-messages');
                            if (box) {
                                box.innerHTML = '';
                                data.messages.forEach(m => {
                                    this.appendMessage(m.message, m.role === 'model' ? 'bot' : 'user', m.books || []);
                                });
                            }
                        }
                    } catch (e) {}
                },

                scrollToBottom() {
                    const el = document.getElementById('widget-chat-messages');
                    if (el) {
                        el.scrollTop = el.scrollHeight;
                    }
                },

                formatMarkdown(rawText) {
                    if (!rawText) return '';

                    let safe = rawText
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;');

                    safe = safe.replace(/\*\*\*(.*?)\*\*\*/g, '<strong class="font-extrabold text-amber-300">$1</strong>');
                    safe = safe.replace(/\*\*(.*?)\*\*/g, '<strong class="font-bold text-white">$1</strong>');
                    safe = safe.replace(/\*(.*?)\*/g, '<em class="italic text-slate-300">$1</em>');
                    safe = safe.replace(/(\d{1,3}(?:\.\d{3})*đ(?:\/ngày)?)/gi, '<span class="font-bold text-amber-400">$1</span>');
                    safe = safe.replace(/(?:^|\n)[*-]\s+(.+)/g, '<div class="flex items-start gap-1.5 my-1 text-slate-200"><span class="text-amber-400 mt-0.5 shrink-0 text-sm leading-none">•</span><div class="flex-1">$1</div></div>');
                    safe = safe.replace(/\n\n+/g, '<div class="h-2"></div>');
                    safe = safe.replace(/\n/g, '<br>');

                    return safe;
                },

                // Thẻ sản phẩm chia thành 2 cột kéo dài xuống, chữ ở trên đầu
                renderBotResponse(content, books = []) {
                    let html = `<div class="text-[14px] leading-relaxed text-slate-100">${this.formatMarkdown(content)}</div>`;

                    if (books && books.length > 0) {
                        html += `
                            <div class="mt-3 pt-2.5 border-t border-slate-800 w-full">
                                <div class="flex items-center justify-between text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2.5">
                                    <span class="flex items-center gap-1.5 text-amber-400">
                                        Sách gợi ý cho bạn
                                    </span>
                                    <span class="text-[10px] font-medium text-slate-400">(${books.length} cuốn)</span>
                                </div>

                                <!-- Chia 2 cột kéo dài xuống theo đúng yêu cầu -->
                                <div class="grid grid-cols-2 gap-2.5 sm:gap-3 w-full">
                                    ${books.map(b => `
                                        <div class="flex flex-col justify-between rounded-2xl bg-slate-950/90 border border-slate-800 hover:border-amber-500/50 shadow-md overflow-hidden group transition-all duration-200">
                                            <!-- Ảnh bìa sách trên đầu -->
                                            <div class="relative w-full h-38 sm:h-44 bg-slate-900 overflow-hidden shrink-0">
                                                <img src="${b.image_url || '/images/default-book.png'}" 
                                                     alt="${b.name}" 
                                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                                     loading="lazy" />
                                                <span class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded-md text-[9.5px] font-black uppercase tracking-wider bg-gradient-to-r from-amber-600 to-amber-500 text-slate-950 shadow-xs line-clamp-1 max-w-[90%]">
                                                    ${b.badge || 'SÁCH HOT'}
                                                </span>
                                            </div>

                                            <!-- Chi tiết sách kéo dài phía dưới -->
                                            <div class="p-2.5 sm:p-3 flex flex-col flex-1 justify-between gap-1.5">
                                                <div>
                                                    ${b.category ? `<span class="inline-block px-2 py-0.5 rounded-md text-[9.5px] font-bold bg-slate-800 text-slate-300 border border-slate-700/80 w-fit mb-1">${b.category}</span>` : ''}
                                                    <a href="${b.url}" class="text-xs sm:text-[13px] font-bold text-white hover:text-amber-300 transition-colors line-clamp-2 leading-snug block mt-0.5" title="${b.name}">
                                                        ${b.name}
                                                    </a>
                                                    ${b.author ? `<p class="text-[10.5px] text-slate-400 truncate mt-0.5">${b.author}</p>` : ''}
                                                </div>

                                                <div class="mt-1.5 pt-2 border-t border-slate-800/80 flex flex-col gap-1.5">
                                                    <span class="text-xs sm:text-[13px] font-extrabold text-amber-400">${b.daily_rental_rate_formatted || b.price_formatted}</span>
                                                    <a href="${b.url}" class="w-full text-center py-1.5 rounded-xl bg-slate-800/90 hover:bg-amber-500 hover:text-slate-950 text-slate-200 text-[10.5px] font-bold border border-slate-700 hover:border-amber-500 transition-all uppercase tracking-wider shadow-xs">
                                                        Xem sách →
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>
                        `;
                    }

                    return html;
                },

                async sendMessage(textToSend = null) {
                    const text = (textToSend !== null ? textToSend : this.inputMsg).trim();
                    if (!text || this.loading) return;

                    const box = document.getElementById('widget-chat-messages');
                    if (!box) return;

                    // 1. Hiển thị tin nhắn người dùng
                    this.appendMessage(text, 'user');
                    if (textToSend === null) this.inputMsg = '';
                    this.loading = true;

                    // 2. Hiển thị bubble đang trả lời
                    const waitingEl = this.appendLoadingMessage();

                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.content;
                        const res = await fetch('{{ route('chatbot.send') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify({ message: text })
                        });

                        const data = await res.json().catch(() => ({}));
                        if (res.status === 429) {
                            waitingEl.innerHTML = '<span class="text-amber-400 font-medium">Bạn gửi câu hỏi hơi nhanh, vui lòng đợi một chút rồi hỏi tiếp nhé.</span>';
                        } else if (res.status === 419) {
                            waitingEl.innerHTML = '<span class="text-rose-400 font-medium">Phiên làm việc đã hết hạn, vui lòng tải lại trang nhé.</span>';
                        } else {
                            const replyContent = data.reply || data.message || 'Có lỗi xảy ra, bạn thử lại sau nhé.';
                            const books = data.books || [];
                            if (waitingEl.parentElement) {
                                waitingEl.parentElement.className = 'flex justify-start animate-fade-in w-full';
                            }
                            waitingEl.className = 'w-full max-w-full p-4 rounded-2xl rounded-bl-xs bg-slate-900/90 text-slate-100 text-[14px] leading-relaxed border border-slate-800 shadow-md block';
                            waitingEl.innerHTML = this.renderBotResponse(replyContent, books);
                        }
                    } catch (err) {
                        waitingEl.innerHTML = '<span class="text-rose-400 font-medium">Không kết nối được tới máy chủ. Vui lòng kiểm tra kết nối mạng.</span>';
                    } finally {
                        this.loading = false;
                        this.scrollToBottom();
                        const inputEl = document.getElementById('widget-chat-input');
                        if (inputEl) inputEl.focus();
                    }
                },

                appendMessage(content, who, books = []) {
                    const box = document.getElementById('widget-chat-messages');
                    const wrapper = document.createElement('div');
                    wrapper.className = who === 'user' ? 'flex justify-end animate-fade-in' : 'flex justify-start animate-fade-in w-full';

                    const bubble = document.createElement('div');
                    if (who === 'user') {
                        bubble.className = 'max-w-[85%] px-4.5 py-3 rounded-2xl rounded-br-xs bg-gradient-to-r from-amber-600 via-amber-500 to-amber-500 text-slate-950 font-bold text-sm leading-relaxed shadow-lg shadow-amber-500/15';
                        bubble.textContent = content;
                    } else {
                        bubble.className = 'w-full max-w-full p-4 rounded-2xl rounded-bl-xs bg-slate-900/90 text-slate-100 text-[14px] leading-relaxed border border-slate-800 shadow-md block';
                        bubble.innerHTML = this.renderBotResponse(content, books);
                    }

                    wrapper.appendChild(bubble);
                    box.appendChild(wrapper);
                    this.scrollToBottom();
                    return bubble;
                },

                appendLoadingMessage() {
                    const box = document.getElementById('widget-chat-messages');
                    const wrapper = document.createElement('div');
                    wrapper.className = 'flex justify-start animate-fade-in';

                    const bubble = document.createElement('div');
                    bubble.className = 'max-w-[85%] px-4 py-2.5 rounded-2xl rounded-bl-xs bg-slate-900/90 text-slate-300 text-sm border border-slate-800 shadow-sm flex items-center gap-2';
                    bubble.innerHTML = `
                        <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                        <span>Đang trả lời...</span>
                    `;

                    wrapper.appendChild(bubble);
                    box.appendChild(wrapper);
                    this.scrollToBottom();
                    return bubble;
                },

                async resetChat() {
                    try {
                        const token = document.querySelector('meta[name="csrf-token"]')?.content;
                        await fetch('{{ route('chatbot.reset') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': token
                            },
                            body: JSON.stringify({})
                        });
                        const box = document.getElementById('widget-chat-messages');
                        if (box) {
                            box.innerHTML = '';
                            this.appendMessage('Dạ chào bạn! Lịch sử trò chuyện đã được làm mới. Hôm nay bạn cần mình tìm cuốn sách nào hoặc gợi ý sách gì không ạ?', 'bot');
                        }
                    } catch (e) {}
                }
            }));
        };

        if (window.Alpine) {
            initChatbotWidget();
        } else {
            document.addEventListener('alpine:init', initChatbotWidget);
        }
    })();
</script>
@endif
