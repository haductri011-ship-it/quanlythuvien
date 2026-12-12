/**
 * Thư viện GenZ — E-Book Reader Logic (Alpine.js State Component)
 * Điều khiển toàn bộ tính năng tương tác của trang đọc sách trực tuyến:
 * - Mục lục (TOC Slide-over) & Bookmarks
 * - Popup Tùy chọn giao diện đọc (Theme Colors, Font Size A-/A+, Font Family Serif/Sans, Chế độ Cuộn/Lật trang)
 * - Toàn màn hình (Fullscreen API)
 * - Nút Quay lại (History/Fallback)
 * - Đồng bộ LocalStorage & Server Sync
 */
export function createEbookReader(config) {
    return {
        productId: config.productId,
        bookTitle: config.bookTitle,
        author: config.author,
        hasAccess: config.hasAccess,
        isExpired: config.isExpired,
        rentalExpiresAt: config.rentalExpiresAt,
        chapters: config.chapters || [],

        // State giao diện
        theme: 'light', // 'light', 'sepia', 'dark'
        fontSize: 18,   // 14 to 28 px
        fontFamily: 'serif', // 'serif', 'sans'
        readingMode: 'scroll', // 'scroll', 'paginated'
        showToolbar: true,
        showSettings: false,
        showToc: false,
        settingsOpen: false,
        open: false, // alias cho settingsOpen
        tocOpen: false,
        tocTab: 'chapters', // 'chapters', 'bookmarks'
        isFullScreen: false,
        reviewModalOpen: false,
        rating: 5,
        comment: '',
        isSubmittingReview: false,
        toastMessage: '',
        toastTimeout: null,

        // Tiến trình đọc
        currentChapterId: 1,
        currentPage: 1,
        readingProgressPercent: 0,
        bookmarks: [],
        paragraphsPerPage: 2,

        // Theme Classes maps (Ombre Chéo từ góc trên bên trái - bg-gradient-to-br)
        themeClasses: {
            light: 'bg-white bg-gradient-to-br from-gray-100/90 via-slate-50 to-white text-slate-800',
            sepia: 'bg-[#fbf0d9] bg-gradient-to-br from-[#e8dec7] via-[#f4ecd8] to-[#fbf0d9] text-[#5f4b32]',
            dark: 'bg-[#181920] bg-gradient-to-br from-black via-slate-900 to-[#181920] text-[#e2e8f0]'
        },
        overlayThemeClasses: {
            light: 'from-gray-200/50 via-slate-100/20 to-transparent',
            sepia: 'from-[#dfd2b9]/60 via-[#eddcc0]/25 to-transparent',
            dark: 'from-black/90 via-slate-900/50 to-transparent'
        },
        headerThemeClasses: {
            light: 'bg-white/90 border-slate-200/90 text-slate-800 shadow-xs',
            sepia: 'bg-[#e8dec7]/90 border-[#ddceb0] text-[#5f4b32] shadow-xs',
            dark: 'bg-black/90 border-slate-800 text-slate-200 shadow-xs'
        },
        footerThemeClasses: {
            light: 'bg-white/95 border-slate-200/90 text-slate-800 shadow-lg',
            sepia: 'bg-[#fbf0d9]/95 border-[#e8dbc0] text-[#5f4b32] shadow-lg',
            dark: 'bg-[#181920]/95 border-slate-800 text-slate-200 shadow-lg'
        },
        buttonThemeClasses: {
            light: 'bg-slate-100 hover:bg-slate-200 border-slate-200/90 text-slate-700',
            sepia: 'bg-[#f2e4c8] hover:bg-[#ebd8b3] border-[#e2d2b1] text-[#5f4b32]',
            dark: 'bg-slate-800/90 hover:bg-slate-700 border-slate-700 text-slate-200'
        },
        popoverThemeClasses: {
            light: 'bg-white border-slate-200 text-slate-800 shadow-2xl',
            sepia: 'bg-[#fbf0d9] border-[#e2d2b1] text-[#5f4b32] shadow-2xl',
            dark: 'bg-[#1e2029] border-slate-800 text-slate-200 shadow-2xl'
        },
        borderThemeClasses: {
            light: 'border-slate-200',
            sepia: 'border-[#e8dbc0]',
            dark: 'border-slate-800'
        },
        quoteThemeClasses: {
            light: 'bg-slate-50 border-indigo-500 text-slate-700',
            sepia: 'bg-[#f4e7cd] border-amber-600 text-[#544129]',
            dark: 'bg-slate-800/60 border-indigo-400 text-slate-300'
        },

        toggleSettings() {
            this.settingsOpen = !this.settingsOpen;
            this.open = this.settingsOpen;
        },

        closeSettings() {
            this.settingsOpen = false;
            this.open = false;
        },

        init() {
            window.ebookReader = this;
            window.ebookReaderInstance = this;
            window.__ebookReaderInstance = this;
            window.setTheme = (t) => this.setTheme(t);
            window.increaseFontSize = () => this.increaseFontSize();
            window.decreaseFontSize = () => this.decreaseFontSize();
            window.setFontFamily = (f) => this.setFontFamily(f);
            window.setReadingMode = (m) => this.setReadingMode(m);

            this.loadSavedState();
            this.updateProgress();

            // Lắng nghe sự kiện fullscreen từ trình duyệt
            const handleFullscreen = () => {
                this.isFullScreen = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement || document.msFullscreenElement);
            };
            ['fullscreenchange', 'webkitfullscreenchange', 'mozfullscreenchange', 'MSFullscreenChange'].forEach(evt => {
                document.addEventListener(evt, handleFullscreen);
            });
        },

        get currentChapter() {
            return this.chapters.find(c => c.id === this.currentChapterId) || this.chapters[0] || {};
        },

        get currentChapterIndex() {
            const idx = this.chapters.findIndex(c => c.id === this.currentChapterId);
            return idx !== -1 ? idx : 0;
        },

        get currentChapterTitle() {
            const c = this.currentChapter;
            return c && c.number ? (c.number + ': ' + c.title) : (c?.title || '');
        },

        get currentPaginatedChapter() {
            return this.currentChapter;
        },

        get currentPaginatedParagraphs() {
            const paras = this.currentChapter.paragraphs || [];
            const start = (this.currentPage - 1) * this.paragraphsPerPage;
            return paras.slice(start, start + this.paragraphsPerPage);
        },

        get totalPages() {
            const paras = this.currentChapter.paragraphs || [];
            return Math.max(1, Math.ceil(paras.length / this.paragraphsPerPage));
        },

        get isFirstPage() {
            return this.currentPage <= 1 && this.currentChapterIndex <= 0;
        },

        get isLastPage() {
            return this.currentPage >= this.totalPages && this.currentChapterIndex >= this.chapters.length - 1;
        },

        get isCurrentPageBookmarked() {
            return this.bookmarks.some(b => b.chapterId === this.currentChapterId && (this.readingMode === 'scroll' || b.page === this.currentPage));
        },

        applyThemeToDOM(theme) {
            if (!['light', 'sepia', 'dark'].includes(theme)) {
                theme = 'light';
            }
            const html = document.documentElement;
            const body = document.body;
            const overlay = document.getElementById('reader-ambient-overlay');

            // 1. Dọn sạch các class nền theme cũ trên thẻ body
            const allThemeClasses = [
                'bg-white', 'bg-[#fbf0d9]', 'bg-[#181920]',
                'from-gray-100/90', 'via-slate-50', 'to-white', 'text-slate-800',
                'from-[#e8dec7]', 'via-[#f4ecd8]', 'to-[#fbf0d9]', 'text-[#5f4b32]',
                'from-black', 'via-slate-900', 'to-[#181920]', 'text-[#e2e8f0]',
                'dark'
            ];
            body.classList.remove(...allThemeClasses);
            if (!body.classList.contains('bg-gradient-to-br')) {
                body.classList.add('bg-gradient-to-br');
            }

            // 2. Gán class Ombre chéo từ góc trên bên trái (bg-gradient-to-br) & màu nền tương ứng
            if (theme === 'dark') {
                html.classList.add('dark');
                html.style.backgroundColor = '#181920';
                body.style.backgroundColor = '#181920';
                body.style.color = '#e2e8f0';
                body.classList.add('dark', 'bg-[#181920]', 'from-black', 'via-slate-900', 'to-[#181920]', 'text-[#e2e8f0]');
                if (overlay) {
                    overlay.className = 'pointer-events-none fixed inset-0 z-0 bg-gradient-to-br transition-all duration-500 from-black/90 via-slate-900/50 to-transparent';
                }
            } else if (theme === 'sepia') {
                html.classList.remove('dark');
                html.style.backgroundColor = '#fbf0d9';
                body.style.backgroundColor = '#fbf0d9';
                body.style.color = '#5f4b32';
                body.classList.add('bg-[#fbf0d9]', 'from-[#e8dec7]', 'via-[#f4ecd8]', 'to-[#fbf0d9]', 'text-[#5f4b32]');
                if (overlay) {
                    overlay.className = 'pointer-events-none fixed inset-0 z-0 bg-gradient-to-br transition-all duration-500 from-[#dfd2b9]/60 via-[#eddcc0]/25 to-transparent';
                }
            } else {
                html.classList.remove('dark');
                html.style.backgroundColor = '#ffffff';
                body.style.backgroundColor = '#ffffff';
                body.style.color = '#1e293b';
                body.classList.add('bg-white', 'from-gray-100/90', 'via-slate-50', 'to-white', 'text-slate-800');
                if (overlay) {
                    overlay.className = 'pointer-events-none fixed inset-0 z-0 bg-gradient-to-br transition-all duration-500 from-gray-200/50 via-slate-100/20 to-transparent';
                }
            }

            body.dataset.theme = theme;
        },

        setTheme(theme) {
            if (!['light', 'sepia', 'dark'].includes(theme)) {
                return;
            }
            const root = window.ebookReaderInstance || window.__ebookReaderInstance || this;

            // Đồng bộ reactive state cho cả root instance lẫn component hiện tại
            this.theme = theme;
            if (root && root !== this) {
                root.theme = theme;
            }

            // Áp dụng ngay lập tức các class gradient ombre chéo vào DOM
            this.applyThemeToDOM(theme);
            if (root && root !== this && typeof root.applyThemeToDOM === 'function') {
                root.applyThemeToDOM(theme);
            }

            // Lưu trực tiếp vào localStorage
            try {
                localStorage.setItem('genz_reader_theme', theme);
                localStorage.setItem('theme', theme === 'dark' ? 'dark' : 'light');
            } catch (e) {}

            // Đồng bộ lưu state
            if (root && typeof root.saveState === 'function') {
                root.saveState();
            } else if (typeof this.saveState === 'function') {
                this.saveState();
            }

            // Hiển thị toast thông báo
            const names = { light: 'Trắng sáng', sepia: 'Sepia dịu mắt', dark: 'Dark Gray tối' };
            const toastFn = (root && typeof root.showToast === 'function')
                ? root.showToast.bind(root)
                : (typeof this.showToast === 'function' ? this.showToast.bind(this) : null);
            if (toastFn) {
                toastFn('Đã đổi màu nền: ' + (names[theme] || theme));
            }

            // Phát CustomEvent toàn cục để đồng bộ mọi listener trên trang
            window.dispatchEvent(new CustomEvent('reader-theme-changed', { detail: { theme } }));
        },

        setFontFamily(family) {
            const root = window.ebookReaderInstance || window.__ebookReaderInstance || this;
            this.fontFamily = family;
            if (root && root !== this) {
                root.fontFamily = family;
            }
            if (root && typeof root.saveState === 'function') {
                root.saveState();
            }
            const toastFn = (root && typeof root.showToast === 'function') ? root.showToast.bind(root) : this.showToast.bind(this);
            toastFn('Phông chữ: ' + (family === 'serif' ? 'Serif (Có chân)' : 'Sans (Hiện đại)'));
            window.dispatchEvent(new CustomEvent('reader-settings-changed', { detail: { fontFamily: family } }));
        },

        increaseFontSize() {
            const root = window.ebookReaderInstance || window.__ebookReaderInstance || this;
            const current = root.fontSize || this.fontSize || 18;
            if (current < 28) {
                const next = current + 2;
                root.fontSize = next;
                this.fontSize = next;
                if (root && typeof root.saveState === 'function') {
                    root.saveState();
                }
                const toastFn = (root && typeof root.showToast === 'function') ? root.showToast.bind(root) : this.showToast.bind(this);
                toastFn('Cỡ chữ: ' + next + 'px');
                window.dispatchEvent(new CustomEvent('reader-settings-changed', { detail: { fontSize: next } }));
            }
        },

        decreaseFontSize() {
            const root = window.ebookReaderInstance || window.__ebookReaderInstance || this;
            const current = root.fontSize || this.fontSize || 18;
            if (current > 14) {
                const next = current - 2;
                root.fontSize = next;
                this.fontSize = next;
                if (root && typeof root.saveState === 'function') {
                    root.saveState();
                }
                const toastFn = (root && typeof root.showToast === 'function') ? root.showToast.bind(root) : this.showToast.bind(this);
                toastFn('Cỡ chữ: ' + next + 'px');
                window.dispatchEvent(new CustomEvent('reader-settings-changed', { detail: { fontSize: next } }));
            }
        },

        setReadingMode(mode) {
            const root = window.ebookReaderInstance || window.__ebookReaderInstance || this;
            this.readingMode = mode;
            if (root && root !== this) {
                root.readingMode = mode;
            }
            if (root && typeof root.saveState === 'function') {
                root.saveState();
            }
            const toastFn = (root && typeof root.showToast === 'function') ? root.showToast.bind(root) : this.showToast.bind(this);
            toastFn('Chế độ: ' + (mode === 'scroll' ? 'Cuộn dọc liên tục' : 'Lật trang ngang'));
            window.dispatchEvent(new CustomEvent('reader-settings-changed', { detail: { readingMode: mode } }));
        },

        toggleToolbarVisibility(e) {
            if (e.target.closest('button') || e.target.closest('a') || e.target.closest('input') || e.target.closest('.reading-controls')) {
                return;
            }
            this.showToolbar = !this.showToolbar;
        },

        toggleFullScreen() {
            const root = window.ebookReaderInstance || window.__ebookReaderInstance || this;
            const doc = document;
            const docEl = document.documentElement;
            const isFull = doc.fullscreenElement || doc.webkitFullscreenElement || doc.mozFullScreenElement || doc.msFullscreenElement;

            if (!isFull) {
                const req = docEl.requestFullscreen || docEl.webkitRequestFullscreen || docEl.mozRequestFullScreen || docEl.msRequestFullscreen;
                if (req) {
                    req.call(docEl).catch(() => {});
                    this.isFullScreen = true;
                    if (root && root !== this) root.isFullScreen = true;
                }
            } else {
                const exit = doc.exitFullscreen || doc.webkitExitFullscreen || doc.mozCancelFullScreen || doc.msExitFullscreen;
                if (exit) {
                    exit.call(doc).catch(() => {});
                    this.isFullScreen = false;
                    if (root && root !== this) root.isFullScreen = false;
                }
            }
        },

        goBack() {
            window.location.href = '/products/' + this.productId;
        },

        jumpToChapter(chapterId) {
            this.currentChapterId = chapterId;
            this.currentPage = 1;
            this.tocOpen = false;
            this.saveState();

            if (this.readingMode === 'scroll') {
                this.$nextTick(() => {
                    const el = document.getElementById('chapter-section-' + chapterId);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth' });
                    }
                });
            } else {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
            this.updateProgress();
            this.showToast('Đã chuyển đến: ' + this.currentChapterTitle);
        },

        nextChapter() {
            if (this.currentChapterIndex < this.chapters.length - 1) {
                this.jumpToChapter(this.chapters[this.currentChapterIndex + 1].id);
            }
        },

        prevChapter() {
            if (this.currentChapterIndex > 0) {
                this.jumpToChapter(this.chapters[this.currentChapterIndex - 1].id);
            }
        },

        nextPage() {
            if (this.currentPage < this.totalPages) {
                this.currentPage++;
                this.saveState();
                this.updateProgress();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else if (this.currentChapterIndex < this.chapters.length - 1) {
                const nextChap = this.chapters[this.currentChapterIndex + 1];
                this.currentChapterId = nextChap.id;
                this.currentPage = 1;
                this.saveState();
                this.updateProgress();
                this.showToast('Đã qua: ' + this.currentChapterTitle);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        prevPage() {
            if (this.currentPage > 1) {
                this.currentPage--;
                this.saveState();
                this.updateProgress();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            } else if (this.currentChapterIndex > 0) {
                const prevChap = this.chapters[this.currentChapterIndex - 1];
                this.currentChapterId = prevChap.id;
                const prevParas = prevChap.paragraphs || [];
                this.currentPage = Math.max(1, Math.ceil(prevParas.length / this.paragraphsPerPage));
                this.saveState();
                this.updateProgress();
                this.showToast('Đã quay lại: ' + this.currentChapterTitle);
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },

        toggleBookmark() {
            const root = window.ebookReaderInstance || window.__ebookReaderInstance || this;
            if (root && root !== this && typeof root.toggleBookmark === 'function') {
                return root.toggleBookmark();
            }
            const existingIdx = this.bookmarks.findIndex(b => b.chapterId === this.currentChapterId && (this.readingMode === 'scroll' || b.page === this.currentPage));
            if (existingIdx !== -1) {
                this.bookmarks.splice(existingIdx, 1);
                this.showToast('Đã gỡ đánh dấu trang');
            } else {
                this.bookmarks.push({
                    chapterId: this.currentChapterId,
                    title: this.currentChapter.title + (this.readingMode === 'paginated' ? ' (Trang ' + this.currentPage + ')' : ''),
                    page: this.currentPage,
                    createdAt: new Date().toLocaleDateString('vi-VN') + ' ' + new Date().toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' })
                });
                this.showToast('★ Đã ghim đánh dấu trang thành công!');
            }
            this.saveState();
        },

        removeBookmark(index) {
            this.bookmarks.splice(index, 1);
            this.saveState();
            this.showToast('Đã xóa đánh dấu');
        },

        jumpToBookmark(bm) {
            this.tocOpen = false;
            this.jumpToChapter(bm.chapterId);
            if (this.readingMode === 'paginated' && bm.page) {
                this.currentPage = bm.page;
                this.saveState();
                this.updateProgress();
            }
        },

        handleKeyDown(e) {
            if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;

            if (e.key === 'Escape') {
                this.settingsOpen = false;
                this.open = false;
                this.tocOpen = false;
                this.reviewModalOpen = false;
            }

            if (this.readingMode === 'paginated') {
                if (e.key === 'ArrowRight' || e.key === 'PageDown' || e.key === ' ') {
                    if (e.key === ' ') e.preventDefault();
                    this.nextPage();
                } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
                    this.prevPage();
                }
            }
        },

        handleWindowScroll() {
            if (this.readingMode !== 'scroll') return;

            const scrollTop = window.scrollY || document.documentElement.scrollTop;
            const docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            if (docHeight > 0) {
                this.readingProgressPercent = Math.min(100, Math.max(0, Math.round((scrollTop / docHeight) * 100)));
            }

            for (let i = this.chapters.length - 1; i >= 0; i--) {
                const sec = document.getElementById('chapter-section-' + this.chapters[i].id);
                if (sec && sec.getBoundingClientRect().top <= 200) {
                    if (this.currentChapterId !== this.chapters[i].id) {
                        this.currentChapterId = this.chapters[i].id;
                        this.saveStateDebounced();
                    }
                    break;
                }
            }
        },

        updateProgress() {
            if (this.readingMode === 'paginated') {
                const totalChaps = Math.max(1, this.chapters.length);
                const baseChapPercent = (this.currentChapterIndex / totalChaps) * 100;
                const pageProgressInChap = (this.currentPage / this.totalPages) * (100 / totalChaps);
                this.readingProgressPercent = Math.min(100, Math.round(baseChapPercent + pageProgressInChap));
            }
        },

        saveState() {
            // Lưu cấu hình hiển thị chung
            const settings = {
                theme: this.theme,
                fontSize: this.fontSize,
                fontFamily: this.fontFamily,
                readingMode: this.readingMode
            };
            try {
                localStorage.setItem('genz_reader_theme', this.theme);
                localStorage.setItem('genz_reader_settings', JSON.stringify(settings));
            } catch (e) {}

            // Lưu tiến trình riêng theo cuốn sách
            const bookState = {
                chapterId: this.currentChapterId,
                page: this.currentPage,
                progress: this.readingProgressPercent,
                bookmarks: this.bookmarks
            };
            try {
                localStorage.setItem('genz_reader_book_' + this.productId, JSON.stringify(bookState));
                localStorage.setItem('ebook_reader_' + this.productId, JSON.stringify({ ...settings, ...bookState }));
            } catch (e) {}

            // Đồng bộ tiến trình lên máy chủ
            if (this.hasAccess) {
                fetch('/products/' + this.productId + '/read/progress', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({
                        chapter_id: this.currentChapterId,
                        progress_percent: this.readingProgressPercent,
                        current_page: this.currentPage
                    })
                }).catch(() => {});
            }
        },

        saveStateDebounced() {
            clearTimeout(this._saveTimer);
            this._saveTimer = setTimeout(() => {
                this.saveState();
            }, 500);
        },

        loadSavedState() {
            try {
                // Ưu tiên đọc theme trực tiếp từ localStorage
                const fastTheme = localStorage.getItem('genz_reader_theme');
                if (fastTheme && ['light', 'sepia', 'dark'].includes(fastTheme)) {
                    this.theme = fastTheme;
                }

                // Đọc cấu hình hiển thị chung
                const rawSettings = localStorage.getItem('genz_reader_settings');
                if (rawSettings) {
                    const s = JSON.parse(rawSettings);
                    if (['light', 'sepia', 'dark'].includes(s.theme)) this.theme = s.theme;
                    if (s.fontSize && s.fontSize >= 14 && s.fontSize <= 28) this.fontSize = s.fontSize;
                    if (['serif', 'sans'].includes(s.fontFamily)) this.fontFamily = s.fontFamily;
                    if (['scroll', 'paginated'].includes(s.readingMode)) this.readingMode = s.readingMode;
                }

                // Đọc tiến trình của cuốn sách hiện tại
                const rawBook = localStorage.getItem('genz_reader_book_' + this.productId) || localStorage.getItem('ebook_reader_' + this.productId);
                if (rawBook) {
                    const b = JSON.parse(rawBook);
                    if (b.chapterId && this.chapters.some(c => c.id === b.chapterId)) {
                        this.currentChapterId = b.chapterId;
                    }
                    if (b.page) this.currentPage = b.page;
                    if (b.progress !== undefined) this.readingProgressPercent = b.progress;
                    if (Array.isArray(b.bookmarks)) this.bookmarks = b.bookmarks;

                    // Fallback tương thích
                    if (!rawSettings) {
                        if (b.theme) this.theme = b.theme;
                        if (b.fontSize) this.fontSize = b.fontSize;
                        if (b.fontFamily) this.fontFamily = b.fontFamily;
                        if (b.readingMode) this.readingMode = b.readingMode;
                    }
                }
            } catch (e) {}

            this.applyThemeToDOM(this.theme);
        },

        resetProgress() {
            this.currentChapterId = 1;
            this.currentPage = 1;
            this.readingProgressPercent = 0;
            this.tocOpen = false;
            this.saveState();
            window.scrollTo({ top: 0, behavior: 'smooth' });
            this.showToast('Đã đặt lại tiến độ đọc từ đầu');
        },

        submitReview() {
            if (!this.comment || this.comment.trim().length < 3) {
                this.showToast('Vui lòng nhập tối thiểu 3 ký tự nhận xét.');
                return;
            }
            this.isSubmittingReview = true;
            fetch('/reviews', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    product_id: this.productId,
                    rating: this.rating,
                    comment: this.comment.trim()
                })
            })
            .then(res => res.json())
            .then(data => {
                this.isSubmittingReview = false;
                if (data.success) {
                    this.reviewModalOpen = false;
                    this.comment = '';
                    this.showToast('★ ' + data.message);
                } else {
                    this.showToast(data.message || 'Có lỗi xảy ra khi gửi đánh giá.');
                }
            })
            .catch(() => {
                this.isSubmittingReview = false;
                this.showToast('Đã gửi đánh giá hoặc có lỗi kết nối!');
            });
        },

        showToast(msg) {
            this.toastMessage = msg;
            clearTimeout(this.toastTimeout);
            this.toastTimeout = setTimeout(() => {
                this.toastMessage = '';
            }, 2600);
        }
    };
}
