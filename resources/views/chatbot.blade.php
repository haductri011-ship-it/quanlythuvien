@extends('layouts.app')

@section('title', 'Trợ lý ảo AI - Thư viện Gen Z')

@section('content')
<div class="py-8 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto">
    <!-- Breadcrumb điều hướng -->
    <nav class="flex items-center gap-2 text-xs font-semibold text-slate-400 mb-5">
        <a href="{{ route('dashboard') }}" class="hover:text-amber-400 transition flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Trang chủ
        </a>
        <span class="text-slate-600">/</span>
        <span class="text-slate-200">Trợ lý ảo AI</span>
    </nav>

    <!-- Khung chat chính: Đồng bộ Dark Slate & Amber sang trọng của Thư viện Gen Z -->
    <div class="flex flex-col h-[calc(100vh-12rem)] max-h-[860px] min-h-[580px] bg-slate-950/95 border border-slate-700/80 rounded-3xl shadow-2xl overflow-hidden ring-1 ring-white/10 backdrop-blur-2xl">
        
        <!-- Header: Đồng bộ Dark Slate & Vàng Amber, Pulsing dot & Nút Cuộc trò chuyện mới -->
        <div class="px-6 py-4 bg-slate-900/95 border-b border-slate-800 text-white flex items-center justify-between shrink-0 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="relative w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-600 via-amber-500 to-amber-400 text-slate-950 font-black flex items-center justify-center text-sm shadow-md shadow-amber-500/25 shrink-0">
                    AI
                    <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-slate-900 animate-pulse"></span>
                </div>
                <div>
                    <h1 class="text-base sm:text-lg font-bold text-white leading-tight flex items-center gap-2">
                        Trợ lý ảo Thư viện
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            Online
                        </span>
                    </h1>
                    <p class="text-xs text-slate-400 font-medium mt-0.5">Tìm kiếm &amp; Gợi ý sách trực quan 24/7</p>
                </div>
            </div>

            <button type="button" id="reset" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 hover:border-amber-500/50 transition shadow-xs cursor-pointer">
                <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                <span>Cuộc trò chuyện mới</span>
            </button>
        </div>

        <!-- Chat messages container -->
        <div id="messages" class="flex-1 overflow-y-auto overflow-x-hidden p-5 sm:p-6 space-y-4 chat-custom-scroll bg-slate-950/60">
            <div class="flex justify-start w-full">
                <div class="msg bot w-full p-4 rounded-2xl rounded-bl-xs bg-slate-900/90 text-slate-100 text-[14px] leading-relaxed border border-slate-800 shadow-md">
                    Xin chào! Mình có thể giúp gì cho bạn? Hãy nhập tên sách bạn muốn tìm hoặc hỏi gợi ý các thể loại như <strong class="text-amber-400 font-bold">sách tình cảm, boy love, bách khoa, sách hot tháng</strong> để mình hiển thị thẻ sách cho bạn nhé!
                </div>
            </div>
        </div>

        <!-- Hàng câu hỏi gợi ý nhanh -->
        <div class="px-5 py-2.5 bg-slate-900/95 border-t border-slate-800 flex items-center gap-2 overflow-x-auto scrollbar-none shrink-0">
            <button type="button" onclick="sendQuickMsg('Bách Khoa Toàn Thư')" class="shrink-0 text-xs font-semibold px-3.5 py-1.5 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Bách Khoa Toàn Thư
            </button>
            <button type="button" onclick="sendQuickMsg('sách hành động')" class="shrink-0 text-xs font-semibold px-3.5 py-1.5 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Sách hành động
            </button>
            <button type="button" onclick="sendQuickMsg('Hoa Hồng Xứ Khác')" class="shrink-0 text-xs font-semibold px-3.5 py-1.5 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Hoa Hồng Xứ Khác
            </button>
            <button type="button" onclick="sendQuickMsg('boy love')" class="shrink-0 text-xs font-semibold px-3.5 py-1.5 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Boy Love
            </button>
            <button type="button" onclick="sendQuickMsg('gợi ý một số sách tình cảm')" class="shrink-0 text-xs font-semibold px-3.5 py-1.5 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Sách tình cảm
            </button>
            <button type="button" onclick="sendQuickMsg('sách hot tháng')" class="shrink-0 text-xs font-semibold px-3.5 py-1.5 rounded-full bg-slate-800/90 hover:bg-amber-500/15 text-slate-300 hover:text-amber-300 border border-slate-700 hover:border-amber-500/40 transition cursor-pointer shadow-2xs">
                Sách hot tháng
            </button>
        </div>

        <!-- Khung nhập liệu & nút Gửi vàng Amber -->
        <form id="chat-form" class="p-4 bg-slate-900/95 border-t border-slate-800 flex items-center gap-3 shrink-0">
            <input id="input" type="text" placeholder="Hỏi tên sách, giá cả, đặt mượn..." maxlength="1000" autocomplete="off" class="flex-1 bg-slate-800/90 text-white placeholder-slate-400 text-sm sm:text-base px-5 py-3.5 rounded-2xl border border-slate-700/80 focus:outline-none focus:border-amber-500/60 focus:bg-slate-800 focus:ring-2 focus:ring-amber-500/20 transition font-sans">
            <button id="send" type="submit" class="px-6 py-3.5 rounded-2xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold transition shadow-lg shadow-amber-500/20 disabled:opacity-40 disabled:cursor-not-allowed shrink-0 cursor-pointer flex items-center justify-center text-sm">
                Gửi
            </button>
        </form>
    </div>
</div>

<style>
    .chat-custom-scroll {
        scrollbar-width: thin !important;
        scrollbar-color: rgba(245, 158, 11, 0.4) transparent !important;
    }
    .chat-custom-scroll::-webkit-scrollbar {
        width: 6px !important;
    }
    .chat-custom-scroll::-webkit-scrollbar-track {
        background: transparent !important;
    }
    .chat-custom-scroll::-webkit-scrollbar-thumb {
        background: rgba(245, 158, 11, 0.4) !important;
        border-radius: 9999px !important;
    }
</style>

<script>
    const box = document.getElementById('messages');
    const input = document.getElementById('input');
    const btn = document.getElementById('send');
    const token = document.querySelector('meta[name="csrf-token"]')?.content;

    function formatMarkdown(rawText) {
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
    }

    // Thẻ sản phẩm chia thành 2 cột kéo dài xuống, chữ ở trên đầu
    function renderBotResponse(content, books = []) {
        let html = `<div class="text-[14px] leading-relaxed text-slate-100">${formatMarkdown(content)}</div>`;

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
    }

    function appendMessage(text, who, books = []) {
        const wrapper = document.createElement('div');
        wrapper.className = who === 'user' ? 'flex justify-end' : 'flex justify-start w-full';

        const bubble = document.createElement('div');
        bubble.className = who === 'user' 
            ? 'msg user max-w-[85%] px-5 py-3 rounded-2xl rounded-br-xs bg-gradient-to-r from-amber-600 via-amber-500 to-amber-500 text-slate-950 font-bold text-sm leading-relaxed shadow-lg shadow-amber-500/15'
            : 'msg bot w-full p-4 rounded-2xl rounded-bl-xs bg-slate-900/90 text-slate-100 text-[14px] leading-relaxed border border-slate-800 shadow-md block';

        if (who === 'user') {
            bubble.textContent = text;
        } else {
            bubble.innerHTML = renderBotResponse(text, books);
        }

        wrapper.appendChild(bubble);
        box.appendChild(wrapper);
        box.scrollTop = box.scrollHeight;
        return bubble;
    }

    function appendLoadingMessage() {
        const wrapper = document.createElement('div');
        wrapper.className = 'flex justify-start';

        const bubble = document.createElement('div');
        bubble.className = 'msg bot max-w-[85%] px-4 py-2.5 rounded-2xl rounded-bl-xs bg-slate-900/90 text-slate-300 text-sm border border-slate-800 shadow-sm flex items-center gap-2';
        bubble.innerHTML = `
            <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
            <span>Đang trả lời...</span>
        `;

        wrapper.appendChild(bubble);
        box.appendChild(wrapper);
        box.scrollTop = box.scrollHeight;
        return bubble;
    }

    async function send(messageToSend = null) {
        const text = (messageToSend !== null ? messageToSend : input.value).trim();
        if (!text || btn.disabled) return;

        appendMessage(text, 'user');
        if (messageToSend === null) input.value = '';
        input.disabled = true;
        btn.disabled = true;

        const waitingBubble = appendLoadingMessage();

        try {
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

            if (res.status === 422) {
                const err = (data.errors && data.errors.message) ? data.errors.message[0] : 'Câu hỏi không hợp lệ.';
                waitingBubble.innerHTML = `<span class="text-rose-400 font-medium">${err}</span>`;
            } else if (res.status === 429) {
                waitingBubble.innerHTML = '<span class="text-amber-400 font-medium">Bạn gửi câu hỏi hơi nhanh, vui lòng đợi một chút rồi hỏi tiếp nhé.</span>';
            } else if (res.status === 503) {
                waitingBubble.innerHTML = `<span class="text-rose-400 font-medium">${data.reply || 'Trợ lý đang bận, vui lòng thử lại sau.'}</span>`;
            } else if (res.ok) {
                const replyContent = data.reply || '';
                const books = data.books || [];
                if (waitingBubble.parentElement) {
                    waitingBubble.parentElement.className = 'flex justify-start w-full';
                }
                waitingBubble.className = 'msg bot w-full p-4 rounded-2xl rounded-bl-xs bg-slate-900/90 text-slate-100 text-[14px] leading-relaxed border border-slate-800 shadow-md block';
                waitingBubble.innerHTML = renderBotResponse(replyContent, books);
            } else {
                waitingBubble.innerHTML = '<span class="text-rose-400 font-medium">Có lỗi xảy ra, bạn thử lại sau nhé.</span>';
            }
        } catch (e) {
            waitingBubble.innerHTML = '<span class="text-rose-400 font-medium">Không thể kết nối máy chủ. Vui lòng thử lại.</span>';
        } finally {
            input.disabled = false;
            btn.disabled = false;
            input.focus();
            box.scrollTop = box.scrollHeight;
        }
    }

    function sendQuickMsg(msg) {
        send(msg);
    }

    document.getElementById('chat-form').addEventListener('submit', (e) => {
        e.preventDefault();
        send();
    });

    document.getElementById('reset').addEventListener('click', async () => {
        try {
            await fetch('{{ route('chatbot.reset') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token
                },
                body: JSON.stringify({})
            });
            box.innerHTML = '';
            appendMessage('Xin chào! Mình có thể giúp gì cho bạn? Hãy nhập tên sách bạn muốn tìm hoặc hỏi gợi ý các thể loại như sách tình cảm, boy love, bách khoa, sách hot tháng để mình hiển thị thẻ sách cho bạn nhé!', 'bot');
        } catch (e) {}
    });

    // Tự động tải lịch sử chat đã lưu trong cơ sở dữ liệu
    async function loadSavedHistory() {
        try {
            const res = await fetch('{{ route('chatbot.history') }}');
            const data = await res.json().catch(() => ({}));
            if (data && data.messages && data.messages.length > 0) {
                box.innerHTML = '';
                data.messages.forEach(m => {
                    appendMessage(m.message, m.role === 'model' ? 'bot' : 'user', m.books || []);
                });
            }
        } catch (e) {}
    }

    loadSavedHistory();
</script>
@endsection
