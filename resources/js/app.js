import Alpine from 'alpinejs';
import { createEbookReader } from './ebook-reader.js';

window.Alpine = Alpine;
window.ebookReader = createEbookReader;
Alpine.data('ebookReader', createEbookReader);

/**
 * Hàm kích hoạt hiệu ứng chuyển đổi Dark/Light mode:
 * - Chuyển sang nền Sáng (Ban ngày): Loang màu từ góc trên bên phải xuống góc dưới bên trái (225deg)
 * - Chuyển sang nền Tối (Ban đêm): Loang màu từ góc dưới bên trái lên góc trên bên phải (45deg)
 * - Thời gian: 0.4s ease-in-out, mượt mà, không dùng khung trượt đè lên, tránh nhảy layout
 */
window.toggleThemeMode = function(onComplete) {
    if (window.isThemeTransitioning) {
        return;
    }
    window.isThemeTransitioning = true;

    const isDark = document.documentElement.classList.contains('dark');

    // Ưu tiên sử dụng View Transition API với Diagonal Gradient Mask
    if (document.startViewTransition) {
        document.documentElement.classList.add(isDark ? 'theme-transition-to-light' : 'theme-transition-to-dark');

        const transition = document.startViewTransition(() => {
            if (isDark) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }

            if (typeof onComplete === 'function') {
                onComplete(!isDark);
            }
        });

        transition.finished.finally(() => {
            document.documentElement.classList.remove('theme-transition-to-light', 'theme-transition-to-dark');
            window.isThemeTransitioning = false;
        });
    } else {
        // Fallback hiệu ứng loang màu Ombre góc chéo cho trình duyệt không hỗ trợ View Transition
        const curtain = document.createElement('div');
        curtain.id = 'theme-transition-curtain';
        curtain.style.position = 'fixed';
        curtain.style.inset = '-50vmax';
        curtain.style.zIndex = '999999';
        curtain.style.pointerEvents = 'none';
        curtain.style.background = isDark 
            ? 'linear-gradient(225deg, #f8fafc 0%, #f8fafc 40%, rgba(248, 250, 252, 0.7) 70%, transparent 100%)' 
            : 'linear-gradient(45deg, #020617 0%, #020617 40%, rgba(2, 6, 23, 0.7) 70%, transparent 100%)';
        curtain.style.transform = isDark ? 'translate(50vw, -50vh)' : 'translate(-50vw, 50vh)';
        curtain.style.transition = 'transform 0.4s ease-in-out';
        document.body.appendChild(curtain);

        void curtain.offsetHeight;
        curtain.style.transform = 'translate(0, 0)';

        setTimeout(() => {
            if (isDark) {
                document.documentElement.classList.remove('dark');
                localStorage.setItem('theme', 'light');
            } else {
                document.documentElement.classList.add('dark');
                localStorage.setItem('theme', 'dark');
            }

            if (typeof onComplete === 'function') {
                onComplete(!isDark);
            }

            curtain.style.transition = 'opacity 0.1s ease-out';
            curtain.style.opacity = '0';
            setTimeout(() => {
                curtain.remove();
                window.isThemeTransitioning = false;
            }, 100);
        }, 400);
    }
};

/**
 * Định dạng tiền tệ VND đồng bộ toàn hệ thống
 */
window.formatMoney = function(amount) {
    return new Intl.NumberFormat('vi-VN').format(Math.max(0, Math.round(amount || 0))) + ' ₫';
};

/**
 * Quản lý trạng thái Đóng/Mở Giỏ hàng (Cart Drawer State: isCartOpen)
 */
window.isCartOpen = false;

window.setIsCartOpen = function(state) {
    if (window.currentUserRole === 'admin') {
        window.isCartOpen = false;
        return;
    }
    window.isCartOpen = Boolean(state);
    if (window.Alpine && window.Alpine.store && window.Alpine.store('cart')) {
        window.Alpine.store('cart').drawerOpen = window.isCartOpen;
    }
    window.dispatchEvent(new CustomEvent('cart-drawer-state-change', {
        detail: { isOpen: window.isCartOpen }
    }));
};

window.handleOpenCart = function(e) {
    if (window.currentUserRole === 'admin') {
        if (e && typeof e.preventDefault === 'function') e.preventDefault();
        if (e && typeof e.stopPropagation === 'function') e.stopPropagation();
        return;
    }
    if (e) {
        if (typeof e.preventDefault === 'function') e.preventDefault();
        if (typeof e.stopPropagation === 'function') e.stopPropagation();
        if (window.createRippleEffect) window.createRippleEffect(e);
    }
    window.setIsCartOpen(true);
    if (window.Alpine && window.Alpine.store && window.Alpine.store('cart')) {
        window.Alpine.store('cart').openDrawer();
    }
    window.dispatchEvent(new CustomEvent('open-cart-drawer'));
};

window.openCartDrawer = function(e) {
    if (window.currentUserRole === 'admin') {
        return;
    }
    window.handleOpenCart(e);
};

window.closeCartDrawer = function() {
    window.setIsCartOpen(false);
    if (window.Alpine && window.Alpine.store && window.Alpine.store('cart')) {
        window.Alpine.store('cart').closeDrawer();
    }
    window.dispatchEvent(new CustomEvent('close-cart-drawer'));
};

window.toggleCartDrawer = function(e) {
    if (window.currentUserRole === 'admin') {
        return;
    }
    if (window.isCartOpen) {
        window.closeCartDrawer();
    } else {
        window.handleOpenCart(e);
    }
};

/**
 * Hiệu ứng Lan tỏa (Ripple Transition Effect) khi click vào Icon Giỏ hàng hoặc nút bấm
 */
window.createRippleEffect = function(event) {
    if (!event) return;
    const button = event.currentTarget || (event.target ? event.target.closest('button') : null);
    if (!button) return;

    const container = button.querySelector('.cart-ripple-container') || button;
    const circle = document.createElement('span');
    const diameter = Math.max(button.clientWidth, button.clientHeight);
    const radius = diameter / 2;

    const rect = button.getBoundingClientRect();
    const x = (event.clientX && event.clientX > 0) ? (event.clientX - rect.left - radius) : (button.clientWidth / 2 - radius);
    const y = (event.clientY && event.clientY > 0) ? (event.clientY - rect.top - radius) : (button.clientHeight / 2 - radius);

    circle.style.width = circle.style.height = `${diameter}px`;
    circle.style.left = `${x}px`;
    circle.style.top = `${y}px`;
    circle.className = 'cart-ripple-wave';

    const prev = container.querySelector('.cart-ripple-wave');
    if (prev) {
        prev.remove();
    }

    container.appendChild(circle);
    setTimeout(() => {
        circle.remove();
    }, 650);
};

/**
 * Lấy tọa độ tâm của Icon Giỏ hàng trên Header (Target của Fly-to-Cart)
 */
window.getCartTargetCoordinates = function() {
    const desktopBtn = document.querySelector('[data-cart-button="desktop"]') || 
                       document.querySelector('.sm\\:flex button[title*="Giỏ sách"]') ||
                       document.querySelector('nav button[title*="Giỏ sách"]');
    const mobileBtn = document.querySelector('[data-cart-button="mobile"]') ||
                      document.querySelector('.lg\\:hidden button[title*="Giỏ sách"]');

    let targetEl = null;
    if (desktopBtn && desktopBtn.offsetParent !== null) {
        targetEl = desktopBtn;
    } else if (mobileBtn && mobileBtn.offsetParent !== null) {
        targetEl = mobileBtn;
    } else {
        targetEl = document.querySelector('button[title*="Giỏ sách"]') || desktopBtn || mobileBtn;
    }

    if (targetEl) {
        const rect = targetEl.getBoundingClientRect();
        return {
            x: Math.round(rect.left + rect.width / 2),
            y: Math.round(rect.top + rect.height / 2),
            element: targetEl
        };
    }

    return {
        x: Math.max(0, window.innerWidth - 65),
        y: 32,
        element: null
    };
};

/**
 * Lấy tọa độ điểm bắt đầu của Fly Animation (vị trí nút vừa click)
 */
window.getFlyerStartCoordinates = function(eventOrElement) {
    let el = null;
    if (eventOrElement) {
        if (eventOrElement.nodeType === 1) {
            el = eventOrElement;
        } else if (eventOrElement.currentTarget && eventOrElement.currentTarget.getBoundingClientRect) {
            el = eventOrElement.currentTarget;
        } else if (eventOrElement.target && eventOrElement.target.closest) {
            el = eventOrElement.target.closest('button, a');
        }
    }

    if (el) {
        const rect = el.getBoundingClientRect();
        return {
            x: Math.round(rect.left + rect.width / 2),
            y: Math.round(rect.top + rect.height / 2)
        };
    }

    if (eventOrElement && eventOrElement.clientX && eventOrElement.clientY) {
        return {
            x: Math.round(eventOrElement.clientX),
            y: Math.round(eventOrElement.clientY)
        };
    }

    return {
        x: Math.round(window.innerWidth / 2),
        y: Math.round(window.innerHeight / 2)
    };
};

/**
 * Hiệu ứng Va chạm (Impact Effect) tại Icon Giỏ hàng trên Header:
 * - Nút giỏ hàng nảy nhẹ một nhịp (Bounce / Scale effect)
 * - Badge số lượng nảy phóng to và đổi màu sáng
 * - Vòng hào quang phát sáng nở rộng quanh icon
 */
window.triggerCartImpactEffect = function(targetElement) {
    const targets = targetElement ? [targetElement] : document.querySelectorAll('button[data-cart-button], button[title*="Giỏ sách"]');
    
    targets.forEach(btn => {
        if (!btn) return;
        
        btn.classList.remove('cart-bounce-impact');
        void btn.offsetWidth;
        btn.classList.add('cart-bounce-impact');
        setTimeout(() => {
            btn.classList.remove('cart-bounce-impact');
        }, 500);

        const badge = btn.querySelector('.cart-count-badge') || btn.querySelector('span[x-text*="cart.count"]');
        if (badge) {
            badge.classList.remove('cart-badge-bounce');
            void badge.offsetWidth;
            badge.classList.add('cart-badge-bounce');
            setTimeout(() => {
                badge.classList.remove('cart-badge-bounce');
            }, 550);
        }

        const prevHalo = btn.querySelector('.cart-impact-halo');
        if (prevHalo) prevHalo.remove();
        
        const halo = document.createElement('span');
        halo.className = 'cart-impact-halo';
        btn.appendChild(halo);
        setTimeout(() => {
            halo.remove();
        }, 500);
    });
};

/**
 * Hiệu ứng Fly-to-Cart Animation nâng cấp:
 * - Clone toàn bộ thẻ sách (Product Card) với đầy đủ ảnh bìa, tên sách, giá, badge và giao diện nguyên bản
 * - Giữ nguyên kích thước ban đầu, nhấc thẻ lên bằng shadow nổi bật
 * - Thu nhỏ dần (scale down từ 100% về ~8%) mượt mà trong khi bay
 * - Quỹ đạo bay theo đường cong Parabol vút lên cao rồi lượn trực tiếp vào tâm icon Giỏ hàng trên header
 * - Nghiêng nhẹ tự nhiên (natural card tilt) và mờ dần đúng thời điểm chạm vào giỏ
 * - Kích hoạt hiệu ứng va chạm (Impact bounce + halo) và cập nhật badge giỏ hàng
 */
window.flyToCartAnimation = function(eventOrElement, bookInfoOrUrl, onComplete) {
    try {
        const bookInfo = (typeof bookInfoOrUrl === 'object' && bookInfoOrUrl !== null) ? bookInfoOrUrl : null;
        const imageUrl = bookInfo ? (bookInfo.image_url || null) : (typeof bookInfoOrUrl === 'string' ? bookInfoOrUrl : null);
        const target = window.getCartTargetCoordinates();

        // 1. Xác định element nguồn được bấm
        let clickedEl = null;
        if (eventOrElement) {
            if (eventOrElement.nodeType === 1) {
                clickedEl = eventOrElement;
            } else if (eventOrElement.currentTarget && eventOrElement.currentTarget.nodeType === 1) {
                clickedEl = eventOrElement.currentTarget;
            } else if (eventOrElement.target && eventOrElement.target.nodeType === 1) {
                clickedEl = eventOrElement.target;
            }
        }

        // 2. Tìm thẻ sách (Product Card) tương ứng để clone
        let cardEl = null;

        // Ưu tiên 1: Thẻ cha .book-card hoặc [data-book-card] gần nhất chứa nút vừa click
        if (clickedEl) {
            cardEl = clickedEl.closest('[data-book-card], .book-card');
        }

        // Ưu tiên 2: Tìm theo ID sản phẩm nếu có
        if (!cardEl && bookInfo && bookInfo.id) {
            const elById = document.querySelector(`[data-book-id="${bookInfo.id}"][data-book-card], .book-card[data-book-id="${bookInfo.id}"]`);
            if (elById) {
                const bRect = elById.getBoundingClientRect();
                if (bRect.width > 30 && bRect.height > 30) {
                    cardEl = elById;
                }
            }
        }

        // Ưu tiên 3: Nếu ở trang chi tiết sản phẩm, lấy khung bìa sách chính
        if (!cardEl) {
            const detailCard = document.querySelector('[data-book-card="true"], #product-detail-cover, #product-detail-card');
            if (detailCard) {
                const bRect = detailCard.getBoundingClientRect();
                if (bRect.width > 30 && bRect.height > 30) {
                    cardEl = detailCard;
                }
            }
        }

        // Ưu tiên 4: Trong bảng table row, lấy ô bìa sách
        if (!cardEl && clickedEl) {
            const rowEl = clickedEl.closest('tr, .product-row');
            if (rowEl) {
                const bCover = rowEl.querySelector('img')?.closest('a') || rowEl.querySelector('img');
                if (bCover) {
                    cardEl = bCover;
                }
            }
        }

        let flyer = null;
        let rect = null;

        if (cardEl) {
            rect = cardEl.getBoundingClientRect();
        }

        // 3. Clone toàn bộ thẻ sách nếu tìm thấy thẻ hiển thị hợp lệ
        if (cardEl && rect && rect.width > 20 && rect.height > 20) {
            flyer = cardEl.cloneNode(true);

            // Xóa các ID để tránh trùng lặp DOM ID
            flyer.removeAttribute('id');
            flyer.querySelectorAll('[id]').forEach(el => el.removeAttribute('id'));

            // Vô hiệu hóa mọi nút bấm và liên kết trong bản clone
            flyer.setAttribute('aria-hidden', 'true');
            flyer.querySelectorAll('button, a, input, select, textarea').forEach(el => {
                el.setAttribute('tabindex', '-1');
                el.style.pointerEvents = 'none';
            });

            // Ngăn chặn css animation/transition nội bộ làm giật hình
            flyer.style.animation = 'none';
            flyer.style.transition = 'none';
            flyer.querySelectorAll('*').forEach(el => {
                el.style.animation = 'none';
                el.style.transition = 'none';
            });

            // Giữ nguyên giao diện ban đầu (màu nền, viền, bo góc)
            const computed = window.getComputedStyle(cardEl);
            flyer.className = (cardEl.className || '') + ' cart-flying-card';
            flyer.style.position = 'fixed';
            flyer.style.left = `${rect.left}px`;
            flyer.style.top = `${rect.top}px`;
            flyer.style.width = `${rect.width}px`;
            flyer.style.height = `${rect.height}px`;
            flyer.style.margin = '0';
            flyer.style.zIndex = '999999';
            flyer.style.pointerEvents = 'none';
            flyer.style.userSelect = 'none';
            flyer.style.boxSizing = 'border-box';
            flyer.style.transformOrigin = 'center center';
            flyer.style.borderRadius = computed.borderRadius || '24px';
            flyer.style.backgroundColor = computed.backgroundColor;
            flyer.style.borderColor = computed.borderColor;
            flyer.style.boxShadow = '0 25px 50px -12px rgba(0, 0, 0, 0.45), 0 0 35px rgba(245, 158, 11, 0.45)';
            flyer.style.willChange = 'transform, opacity';
            flyer.style.opacity = '1';
        } else {
            // Fallback: Tạo thẻ sách trực quan thu nhỏ nếu không tìm thấy thẻ thực tế trong DOM
            const startCoords = window.getFlyerStartCoordinates(eventOrElement);
            const synthW = 240;
            const synthH = 340;
            rect = {
                left: startCoords.x - synthW / 2,
                top: startCoords.y - synthH / 2,
                width: synthW,
                height: synthH
            };

            flyer = document.createElement('div');
            flyer.className = 'book-card cart-flying-card bg-white dark:bg-slate-900 rounded-3xl border border-slate-200/80 dark:border-slate-800 p-4 shadow-2xl flex flex-col justify-between';
            flyer.style.position = 'fixed';
            flyer.style.left = `${rect.left}px`;
            flyer.style.top = `${rect.top}px`;
            flyer.style.width = `${synthW}px`;
            flyer.style.height = `${synthH}px`;
            flyer.style.margin = '0';
            flyer.style.zIndex = '999999';
            flyer.style.pointerEvents = 'none';
            flyer.style.userSelect = 'none';
            flyer.style.boxSizing = 'border-box';
            flyer.style.transformOrigin = 'center center';
            flyer.style.boxShadow = '0 25px 50px -12px rgba(0, 0, 0, 0.45), 0 0 35px rgba(245, 158, 11, 0.45)';
            flyer.style.willChange = 'transform, opacity';

            const bookTitle = (bookInfo && bookInfo.name) || 'Sách mượn / thuê';
            const bookPrice = (bookInfo && bookInfo.price) ? (window.formatMoney ? window.formatMoney(bookInfo.price) : `${bookInfo.price} ₫`) : '';

            flyer.innerHTML = `
                <div class="relative aspect-[3/4] w-full rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-800 mb-2 flex items-center justify-center">
                    ${imageUrl ? `<img src="${imageUrl}" class="w-full h-full object-cover">` : '<div class="text-3xl">📖</div>'}
                </div>
                <div>
                    <div class="font-bold text-xs text-slate-900 dark:text-white truncate">${bookTitle}</div>
                    ${bookPrice ? `<div class="text-[11px] text-amber-600 dark:text-amber-400 font-bold mt-0.5">${bookPrice}</div>` : ''}
                </div>
            `;
        }

        document.body.appendChild(flyer);

        // 4. Tính toán quỹ đạo Parabol & Độ co nhỏ (Scale-down)
        const startX = rect.left + rect.width / 2;
        const startY = rect.top + rect.height / 2;

        const targetX = target.x;
        const targetY = target.y;

        const deltaX = targetX - startX;
        const deltaY = targetY - startY;

        // Tỉ lệ scale đích vừa khớp với icon giỏ hàng (~38px)
        const maxDim = Math.max(rect.width, rect.height, 100);
        const targetScale = Math.max(0.05, Math.min(0.12, 38 / maxDim));

        // Đỉnh vòm parabol: nâng lên cao hơn điểm xuất phát và đích
        const directDistY = Math.abs(deltaY);
        const directDistX = Math.abs(deltaX);
        const arcLift = Math.min(220, Math.max(70, directDistY * 0.35 + directDistX * 0.08));
        const apexY = Math.max(12, Math.min(startY, targetY) - arcLift);
        const controlDY = apexY - startY;
        const controlDX = deltaX * 0.22;

        // 5. Tạo các bước chuyển động mượt (36 steps Bezier)
        const keyframes = [];
        const steps = 36;
        for (let i = 0; i <= steps; i++) {
            const t = i / steps;
            const x = Math.round((1 - t) * (1 - t) * 0 + 2 * (1 - t) * t * controlDX + t * t * deltaX);
            const y = Math.round((1 - t) * (1 - t) * 0 + 2 * (1 - t) * t * controlDY + t * t * deltaY);

            // Thu nhỏ dần (scale down): thẻ giữ kích thước rõ nét trong 30% đầu, sau đó co nhỏ dần đều
            const scaleProgress = Math.pow(t, 1.25);
            const scale = (1 - (1 - targetScale) * scaleProgress).toFixed(4);

            // Nghiêng thẻ vật lý nhẹ trong không gian khi bay
            const tiltDir = deltaX >= 0 ? 1 : -1;
            const rotate = (Math.sin(t * Math.PI) * 10 * tiltDir).toFixed(2);

            // Mờ dần và tan biến vào giỏ ở 12% cuối
            const opacity = t > 0.88 ? Math.max(0, (1 - t) / 0.12).toFixed(3) : '1';

            keyframes.push({
                transform: `translate3d(${x}px, ${y}px, 0) scale(${scale}) rotate(${rotate}deg)`,
                opacity: opacity
            });
        }

        const anim = flyer.animate(keyframes, {
            duration: 680,
            easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
            fill: 'forwards'
        });

        const finishAnimation = () => {
            if (flyer && flyer.parentNode) {
                flyer.remove();
            }
            if (window.triggerCartImpactEffect) {
                window.triggerCartImpactEffect(target.element);
            }
            if (typeof onComplete === 'function') {
                onComplete();
            }
        };

        anim.onfinish = finishAnimation;
        anim.oncancel = finishAnimation;
    } catch (err) {
        console.error('Lỗi hiệu ứng Fly-to-Cart clone thẻ sách:', err);
        if (typeof onComplete === 'function') {
            onComplete();
        }
        if (window.triggerCartImpactEffect) {
            window.triggerCartImpactEffect();
        }
    }
};

/**
 * Global Alpine Store cho tính năng Giỏ sách (Rental & Borrow Cart)
 */
Alpine.store('cart', {
    items: [],
    deletingIds: [],
    drawerOpen: false,
    commonDays: 7,
    toast: {
        show: false,
        message: '',
        type: 'success'
    },
    toastTimeout: null,
    confirmModal: {
        show: false,
        title: '',
        message: '',
        action: null
    },

    init() {
        try {
            const raw = localStorage.getItem('library_cart_items');
            if (raw) {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) {
                    this.items = parsed.map(item => {
                        const type = item.type === 'borrow' ? 'borrow' : 'rent';
                        return {
                            id: Number(item.id),
                            name: item.name || '',
                            author: item.author || '',
                            price: Number(item.price) || 0,
                            daily_rental_rate: Number(item.daily_rental_rate) || Math.round((Number(item.price) || 0) * 0.03),
                            image_url: item.image_url || null,
                            stock: Number(item.stock) || 1,
                            type: type,
                            rental_days: type === 'borrow' ? 2 : Math.max(1, Math.min(365, parseInt(item.rental_days) || 7)),
                            selected: item.selected !== false
                        };
                    });
                }
            }
        } catch (e) {
            console.error('Không thể đọc giỏ sách từ LocalStorage:', e);
            this.items = [];
        }

        // Đồng bộ trạng thái mở giỏ nếu có
        this.drawerOpen = Boolean(window.isCartOpen);
    },

    save() {
        try {
            localStorage.setItem('library_cart_items', JSON.stringify(this.items));
            window.dispatchEvent(new CustomEvent('cart-items-changed', {
                detail: { count: this.items.length, items: this.items }
            }));
        } catch (e) {
            console.error('Không thể lưu giỏ sách vào LocalStorage:', e);
        }
    },

    openDrawer() {
        if (window.currentUserRole === 'admin') {
            this.drawerOpen = false;
            window.isCartOpen = false;
            return;
        }
        this.drawerOpen = true;
        window.isCartOpen = true;
        window.dispatchEvent(new CustomEvent('cart-drawer-state-change', {
            detail: { isOpen: true }
        }));
    },

    closeDrawer() {
        this.drawerOpen = false;
        window.isCartOpen = false;
        window.dispatchEvent(new CustomEvent('cart-drawer-state-change', {
            detail: { isOpen: false }
        }));
    },

    toggleDrawer() {
        if (window.currentUserRole === 'admin') {
            this.drawerOpen = false;
            return;
        }
        if (this.drawerOpen) {
            this.closeDrawer();
        } else {
            this.openDrawer();
        }
    },

    notify(message, type = 'success') {
        this.toast.message = message;
        this.toast.type = type;
        this.toast.show = true;
        if (this.toastTimeout) {
            clearTimeout(this.toastTimeout);
        }
        this.toastTimeout = setTimeout(() => {
            this.toast.show = false;
        }, 3200);
    },

    hasItem(id) {
        return this.items.some(item => Number(item.id) === Number(id));
    },

    addItem(book, type = null, event = null) {
        if (window.currentUserRole === 'admin') {
            this.notify('Tài khoản Quản trị viên không thể sử dụng giỏ mượn/thuê sách!', 'warning');
            return;
        }

        // Chặn người dùng chưa đăng nhập bấm nút "Thêm vào giỏ" -> Chuyển hướng sang trang đăng nhập/đăng ký
        const isAuth = Boolean(window.authConfig && window.authConfig.isAuthenticated);
        if (!isAuth) {
            if (event && typeof event.preventDefault === 'function') {
                event.preventDefault();
                event.stopPropagation();
            }
            const bookUrl = (book && book.id) ? `/products/${book.id}` : window.location.href;
            const loginBase = (window.authConfig && window.authConfig.loginUrl) ? window.authConfig.loginUrl : '/login';
            window.location.href = `${loginBase}?redirect=${encodeURIComponent(bookUrl)}`;
            return;
        }

        const bookId = Number(book.id);
        const existing = this.items.find(item => item.id === bookId);

        if (existing) {
            existing.selected = true;
            this.save();
            this.notify(`Sách "${book.name}" đã có trong giỏ sách của bạn!`, 'info');
            if (window.triggerCartImpactEffect) {
                window.triggerCartImpactEffect();
            }
            this.openDrawer();
            return;
        }

        if (book.stock <= 0) {
            this.notify(`Sách "${book.name}" hiện đã hết hàng trong kho!`, 'error');
            return;
        }

        const price = Number(book.price) || 0;
        const dailyRate = Number(book.daily_rental_rate) || Math.round(price * 0.03);
        const resolvedType = type || ((price <= 0 && dailyRate <= 0) ? 'borrow' : 'rent');

        const newItem = {
            id: bookId,
            name: book.name || 'Sách không tên',
            author: book.author || '',
            price: price,
            daily_rental_rate: dailyRate,
            image_url: book.image_url || null,
            stock: Number(book.stock) || 1,
            type: resolvedType,
            rental_days: resolvedType === 'borrow' ? 2 : (this.commonDays || 7),
            selected: true
        };

        const triggerEvt = event || (window.event && window.event.target ? window.event : null);

        // Kích hoạt hiệu ứng Fly-to-Cart Animation bay vào giỏ hàng
        if (typeof window.flyToCartAnimation === 'function') {
            window.flyToCartAnimation(triggerEvt, newItem, () => {
                this.items.push(newItem);
                this.save();
                this.notify(`Đã thêm "${book.name}" vào giỏ sách thành công!`, 'success');
            });
        } else {
            this.items.push(newItem);
            this.save();
            this.notify(`Đã thêm "${book.name}" vào giỏ sách thành công!`, 'success');
            if (window.triggerCartImpactEffect) {
                window.triggerCartImpactEffect();
            }
        }
    },

    isDeleting(id) {
        return this.deletingIds.includes(Number(id));
    },

    deleteSelected() {
        if (this.deletingIds.length > 0) return;
        const selected = this.items.filter(i => i.selected !== false);
        const count = selected.length;
        if (count <= 0) {
            this.notify('Vui lòng chọn ít nhất 1 sản phẩm để xóa!', 'info');
            return;
        }

        const ids = selected.map(i => Number(i.id));
        this.deletingIds = [...new Set([...this.deletingIds, ...ids])];

        // Chờ 320ms cho hiệu ứng transition mờ dần và thu hẹp chiều cao hoàn tất trước khi gỡ khỏi store
        setTimeout(() => {
            const countBefore = this.items.length;
            this.items = this.items.filter(i => !ids.includes(Number(i.id)));
            this.deletingIds = this.deletingIds.filter(id => !ids.includes(id));
            const removed = countBefore - this.items.length;
            this.save();
            if (removed > 0) {
                this.notify(`Đã xóa ${removed} cuốn sách đã chọn khỏi giỏ.`, 'success');
            }
        }, 320);
    },

    removeSelected() {
        this.deleteSelected();
    },

    deleteItem(id) {
        const bookId = Number(id);
        if (this.deletingIds.includes(bookId)) return;
        this.deletingIds.push(bookId);

        // Chờ 320ms cho hiệu ứng transition mờ dần và thu hẹp chiều cao hoàn tất trước khi gỡ khỏi store
        setTimeout(() => {
            const item = this.items.find(i => Number(i.id) === bookId);
            this.items = this.items.filter(i => Number(i.id) !== bookId);
            this.deletingIds = this.deletingIds.filter(i => i !== bookId);
            this.save();
            if (item) {
                this.notify(`Đã xóa "${item.name}" khỏi giỏ hàng.`, 'success');
            }
        }, 320);
    },

    removeItem(id) {
        this.deleteItem(id);
    },

    clear() {
        this.items = [];
        this.save();
        this.notify('Đã dọn sạch giỏ sách.');
    },

    toggleSelect(id) {
        const bookId = Number(id);
        const item = this.items.find(i => i.id === bookId);
        if (item) {
            item.selected = !item.selected;
            this.save();
        }
    },

    toggleSelectAll(forceState = null) {
        const targetState = forceState !== null ? Boolean(forceState) : !this.allSelected;
        this.items.forEach(item => {
            item.selected = targetState;
        });
        this.save();
    },

    promptRemoveSelected() {
        const count = this.selectedCount;
        if (count <= 0) {
            this.notify('Vui lòng chọn ít nhất 1 sản phẩm để xóa!', 'info');
            return;
        }
        document.body.classList.add('overflow-hidden');
        this.confirmModal = {
            show: true,
            title: 'Xóa sản phẩm đã chọn',
            message: `Bạn có chắc chắn muốn xóa ${count} sản phẩm đã chọn khỏi giỏ hàng?`,
            action: 'remove_selected'
        };
    },

    promptClear() {
        if (this.items.length <= 0) {
            this.notify('Giỏ hàng của bạn đang trống!', 'info');
            return;
        }
        document.body.classList.add('overflow-hidden');
        this.confirmModal = {
            show: true,
            title: 'Dọn sạch giỏ hàng',
            message: 'Xác nhận xóa toàn bộ tất cả sản phẩm trong giỏ hàng?',
            action: 'clear_all'
        };
    },

    closeConfirm() {
        this.confirmModal.show = false;
        this.confirmModal.action = null;
        document.body.classList.remove('overflow-hidden');
    },

    executeConfirm() {
        if (this.confirmModal.action === 'remove_selected') {
            this.removeSelected();
        } else if (this.confirmModal.action === 'clear_all') {
            this.clear();
        }
        this.closeConfirm();
    },

    removePurchased(purchasedIds) {
        if (!Array.isArray(purchasedIds) || purchasedIds.length === 0) {
            this.items = this.items.filter(i => i.selected === false);
        } else {
            const idSet = new Set(purchasedIds.map(Number));
            this.items = this.items.filter(i => !idSet.has(i.id));
        }
        this.save();
    },

    setType(id, type) {
        const bookId = Number(id);
        const item = this.items.find(i => i.id === bookId);
        if (item) {
            const targetType = type === 'borrow' ? 'borrow' : 'rent';
            item.type = targetType;
            if (targetType === 'borrow') {
                item.rental_days = 2; // Cố định 2 ngày khi mượn sách
            } else if (!item.rental_days || item.rental_days <= 2) {
                item.rental_days = this.commonDays || 7;
            }
            this.save();
        }
    },

    setDays(id, days) {
        const bookId = Number(id);
        const item = this.items.find(i => i.id === bookId);
        if (item) {
            if (item.type === 'borrow') {
                item.rental_days = 2; // Cố định 2 ngày khi mượn sách
            } else {
                const valid = Math.max(1, Math.min(365, parseInt(days) || 1));
                item.rental_days = valid;
            }
            this.save();
        }
    },

    applyDaysToAll(days) {
        const valid = Math.max(1, Math.min(365, parseInt(days) || 1));
        this.commonDays = valid;
        const targetItems = this.selectedCount > 0 ? this.selectedItems : this.items;
        let rentCount = 0;
        targetItems.forEach(item => {
            if (item.type === 'borrow') {
                item.rental_days = 2;
            } else {
                item.rental_days = valid;
                rentCount++;
            }
        });
        this.save();
        if (rentCount > 0) {
            this.notify(`Đã áp dụng ${valid} ngày cho ${rentCount} cuốn sách thuê!`);
        } else {
            this.notify('Sách mượn miễn phí có thời hạn cố định 2 ngày.', 'info');
        }
    },

    formatMoney(amount) {
        return window.formatMoney(amount);
    },

    calculateItemPrice(item) {
        if (!item || item.type === 'borrow') {
            return 0;
        }

        const days = Math.max(1, parseInt(item.rental_days) || 1);
        let price = Number(item.price) || 0;
        if (price <= 0 && Number(item.daily_rental_rate) > 0) {
            price = Number(item.daily_rental_rate) / 0.03;
        }

        // Quy tắc lũy tiến 7 ngày đầu 3%/ngày, từ ngày 8 chỉ 2%/ngày
        const first7Days = Math.min(days, 7);
        const extraDays = Math.max(0, days - 7);
        const fee = (price * 0.03 * first7Days) + (price * 0.02 * extraDays);

        return Math.round(fee);
    },

    goToCheckout(checkoutUrl) {
        if (this.selectedCount === 0) {
            this.notify('Vui lòng chọn ít nhất 1 cuốn sách muốn thuê/mượn!', 'error');
            return;
        }
        this.closeDrawer();
        window.location.href = checkoutUrl;
    },

    get count() {
        return this.items.length;
    },

    get allSelected() {
        return this.items.length > 0 && this.items.every(i => i.selected !== false);
    },

    get selectedItems() {
        return this.items.filter(i => i.selected !== false);
    },

    get selectedCount() {
        return this.selectedItems.length;
    },

    get selectedRentItems() {
        return this.selectedItems.filter(i => i.type === 'rent');
    },

    get selectedBorrowItems() {
        return this.selectedItems.filter(i => i.type === 'borrow');
    },

    get selectedRentCount() {
        return this.selectedRentItems.length;
    },

    get selectedBorrowCount() {
        return this.selectedBorrowItems.length;
    },

    get selectedTotalPrice() {
        return this.selectedItems.reduce((total, item) => total + this.calculateItemPrice(item), 0);
    },

    get rentItems() {
        return this.items.filter(i => i.type === 'rent');
    },

    get borrowItems() {
        return this.items.filter(i => i.type === 'borrow');
    },

    get rentCount() {
        return this.rentItems.length;
    },

    get borrowCount() {
        return this.borrowItems.length;
    },

    get totalPrice() {
        return this.items.reduce((total, item) => total + this.calculateItemPrice(item), 0);
    }
});

/**
 * Global Alpine Store cho Modal Yêu cầu đăng nhập (Login Required Modal)
 */
Alpine.store('authModal', {
    open: false,
    title: 'Yêu cầu đăng nhập',
    message: 'Bạn cần có tài khoản Độc giả để thêm sách vào giỏ mượn hoặc đọc online.',
    redirectUrl: '',

    show(options = {}) {
        this.title = options.title || 'Yêu cầu đăng nhập';
        this.message = options.message || 'Bạn cần có tài khoản Độc giả để thêm sách vào giỏ mượn hoặc đọc online.';
        this.redirectUrl = options.redirectUrl || window.location.href;
        this.open = true;
        document.body.classList.add('overflow-hidden');
    },

    close() {
        this.open = false;
        document.body.classList.remove('overflow-hidden');
        if (window.cleanupAllModalsAndBackdrops) {
            window.cleanupAllModalsAndBackdrops();
        }
    },

    get loginUrl() {
        const base = window.authConfig?.loginUrl || '/login';
        return this.redirectUrl ? `${base}?redirect=${encodeURIComponent(this.redirectUrl)}` : base;
    }
});

window.openLoginRequiredModal = function(options = {}) {
    if (window.Alpine && window.Alpine.store && window.Alpine.store('authModal')) {
        window.Alpine.store('authModal').show(options);
    } else {
        window.dispatchEvent(new CustomEvent('open-login-required-modal', { detail: options }));
    }
};

window.addEventListener('open-login-required-modal', (e) => {
    if (window.Alpine && window.Alpine.store && window.Alpine.store('authModal')) {
        window.Alpine.store('authModal').show(e.detail || {});
    }
});

/**
 * Global Alpine Store cho tính năng Sách Yêu Thích (Favorites / Wishlist)
 */
Alpine.store('favorites', {
    ids: [],
    authModalOpen: false,
    currentBookTitle: '',
    isAuthenticated: false,

    init() {
        this.isAuthenticated = Boolean(window.authConfig && window.authConfig.isAuthenticated);

        if (this.isAuthenticated) {
            if (window.authConfig && Array.isArray(window.authConfig.favoriteIds)) {
                this.ids = window.authConfig.favoriteIds.map(Number);
            } else {
                try {
                    const raw = localStorage.getItem('library_favorite_ids');
                    if (raw) {
                        const parsed = JSON.parse(raw);
                        if (Array.isArray(parsed)) {
                            this.ids = parsed.map(Number);
                        }
                    }
                } catch (e) {
                    this.ids = [];
                }
            }

            try {
                localStorage.setItem('library_favorite_ids', JSON.stringify(this.ids));
            } catch (e) {}
        } else {
            this.ids = [];
            try {
                localStorage.removeItem('library_favorite_ids');
            } catch (e) {}
        }
    },

    has(id) {
        return this.ids.includes(Number(id));
    },

    openAuthModal(bookTitle = null) {
        this.currentBookTitle = bookTitle || '';
        this.authModalOpen = true;
        document.body.classList.add('overflow-hidden');
    },

    closeAuthModal() {
        this.authModalOpen = false;
        this.currentBookTitle = '';
        document.body.classList.remove('overflow-hidden');
        if (window.cleanupAllModalsAndBackdrops) {
            window.cleanupAllModalsAndBackdrops();
        }
    },

    async toggle(id, bookTitle = null) {
        // Tài khoản Quản trị viên không sử dụng tính năng tủ sách yêu thích
        if (window.authConfig?.isAdmin || window.currentUserRole === 'admin') {
            return;
        }

        const bookId = Number(id);
        const titleText = bookTitle ? `"${bookTitle}"` : 'sách';

        // 1. Kiểm tra trạng thái đăng nhập: Khách bấm tim thì redirect ngay lập tức sang route('login') kèm intended URL
        if (!this.isAuthenticated) {
            const returnUrl = (window.location.pathname.includes('/products/') && !window.location.pathname.endsWith('/products')) 
                ? window.location.href 
                : (`/products/${bookId}`);
            const loginUrl = window.authConfig?.loginUrl || '/login';
            window.location.href = `${loginUrl}?redirect=${encodeURIComponent(returnUrl)}`;
            return;
        }

        // 2. Người dùng đã đăng nhập: Cập nhật giao diện tức thì (Optimistic UI)
        const wasFavorited = this.has(bookId);
        if (wasFavorited) {
            this.ids = this.ids.filter(i => i !== bookId);
        } else {
            this.ids.push(bookId);
        }

        const csrfToken = window.authConfig?.csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const urlTemplate = window.authConfig?.toggleFavoriteUrlTemplate || '/favorites/:id/toggle';
        const targetUrl = urlTemplate.replace(':id', bookId);

        try {
            const response = await fetch(targetUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (response.status === 401) {
                // Phiên làm việc hết hạn hoặc chưa đăng nhập: chuyển hướng sang login
                this.isAuthenticated = false;
                this.ids = this.ids.filter(i => i !== bookId);
                const returnUrl = (window.location.pathname.includes('/products/') && !window.location.pathname.endsWith('/products')) 
                    ? window.location.href 
                    : (`/products/${bookId}`);
                const loginUrl = window.authConfig?.loginUrl || '/login';
                window.location.href = `${loginUrl}?redirect=${encodeURIComponent(returnUrl)}`;
                return;
            }

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            const data = await response.json();
            if (data && data.success) {
                if (Array.isArray(data.favorite_ids)) {
                    this.ids = data.favorite_ids.map(Number);
                } else if (data.is_favorited) {
                    if (!this.ids.includes(bookId)) this.ids.push(bookId);
                } else {
                    this.ids = this.ids.filter(i => i !== bookId);
                }

                try {
                    localStorage.setItem('library_favorite_ids', JSON.stringify(this.ids));
                } catch (e) {}

                const toastMessage = data.message || (data.is_favorited 
                    ? `❤️ Đã lưu ${titleText} vào danh sách yêu thích!` 
                    : `Đã bỏ ${titleText} khỏi danh sách yêu thích.`);

                if (Alpine.store('cart') && typeof Alpine.store('cart').notify === 'function') {
                    Alpine.store('cart').notify(toastMessage, data.is_favorited ? 'success' : 'info');
                }
            }
        } catch (error) {
            console.error('Lỗi khi cập nhật danh sách yêu thích:', error);
            // Hoàn tác trạng thái giao diện khi gặp lỗi mạng/server
            if (wasFavorited) {
                if (!this.ids.includes(bookId)) this.ids.push(bookId);
            } else {
                this.ids = this.ids.filter(i => i !== bookId);
            }

            if (Alpine.store('cart') && typeof Alpine.store('cart').notify === 'function') {
                Alpine.store('cart').notify('Không thể cập nhật danh sách yêu thích. Vui lòng thử lại!', 'error');
            }
        }
    }
});

/**
 * Hiệu ứng chuyển trang khi Đăng xuất (Logout Scale & Fade Animation)
 * - Khi bấm nút Đăng xuất, toàn bộ khung trang thu nhỏ nhẹ (scale: 0.95) và mờ dần (opacity: 0) trong 300ms
 * - Đặt cờ sessionStorage 'just_logged_out' để khi trang Khách tải xong, giao diện sẽ phóng to nhẹ từ 95% lên 100% kèm Fade-in
 */
window.handleLogoutTransition = function(form) {
    if (!form) return;
    try {
        sessionStorage.setItem('just_logged_out', '1');
    } catch (e) {}

    document.body.classList.add('page-exit-logout');

    setTimeout(() => {
        form.submit();
    }, 300);
};

// Lắng nghe submit của mọi form logout trên website
document.addEventListener('submit', function(e) {
    const form = e.target;
    if (form && form.action && form.action.includes('/logout') && !form.dataset.loggingOut) {
        e.preventDefault();
        form.dataset.loggingOut = 'true';
        window.handleLogoutTransition(form);
    }
});

/**
 * Dọn dẹp triệt để Modal, Backdrop và Scroll Lock toàn hệ thống:
 * - Gỡ bỏ overflow-hidden, modal-open khỏi body & html
 * - Đảm bảo không còn bất kỳ backdrop mờ nào bị sót lại hoặc che phủ màn hình
 * - Reset Alpine modal state
 * - Phục hồi trạng thái hiển thị bình thường khi chuyển trang hoặc unmount
 */
window.cleanupAllModalsAndBackdrops = function() {
    try {
        // 1. Gỡ bỏ triệt để class khóa cuộn trang
        document.body.classList.remove('overflow-hidden', 'overflow-y-hidden', 'modal-open', 'page-exit-logout');
        document.documentElement.classList.remove('overflow-hidden', 'overflow-y-hidden', 'modal-open', 'page-exit-logout');
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('overflow-y');
        document.body.style.removeProperty('padding-right');

        // 2. Khôi phục độ mờ của main element nếu có
        const mainEl = document.querySelector('.page-transition-content');
        if (mainEl) {
            mainEl.style.removeProperty('opacity');
            mainEl.style.removeProperty('transform');
            mainEl.style.removeProperty('transition');
        }

        // 3. Xóa curtain hiệu ứng đổi theme nếu bị kẹt
        const curtain = document.getElementById('theme-transition-curtain');
        if (curtain) {
            curtain.remove();
        }

        // 4. Reset các store Alpine toàn cục (Cart, Favorites)
        if (window.Alpine && window.Alpine.store) {
            try {
                const cartStore = window.Alpine.store('cart');
                if (cartStore) {
                    cartStore.drawerOpen = false;
                    if (cartStore.confirmModal) {
                        cartStore.confirmModal.show = false;
                    }
                }
            } catch (e) {}

            try {
                const favStore = window.Alpine.store('favorites');
                if (favStore) {
                    favStore.authModalOpen = false;
                    favStore.currentBookTitle = '';
                }
            } catch (e) {}
        }
        window.isCartOpen = false;

        // 5. Cưỡng chế ẩn các dialog đang ở trạng thái ẩn hoặc unmount
        document.querySelectorAll('[role="dialog"], [aria-modal="true"]').forEach(modal => {
            const style = window.getComputedStyle(modal);
            if (modal.style.display === 'none' || style.display === 'none' || modal.hasAttribute('hidden')) {
                modal.style.display = 'none';
            }
        });

        // 6. Xử lý các lớp backdrop cố định có nền tối
        document.querySelectorAll('.fixed.inset-0').forEach(el => {
            const classStr = el.className || '';
            const isDarkBackdrop = /bg-(slate|black|gray|zinc|neutral)-(900|950|800|700|black)/.test(classStr) || 
                                   classStr.includes('backdrop-blur');
            if (isDarkBackdrop) {
                const parentHidden = el.closest('[style*="display: none"]') || el.closest('[hidden]');
                if (parentHidden || el.style.display === 'none') {
                    el.style.display = 'none';
                    el.style.opacity = '0';
                    el.style.pointerEvents = 'none';
                }
            }
        });
    } catch (err) {
        console.warn('Lỗi khi cleanup modal và backdrop:', err);
    }
};

// Lắng nghe sự kiện click trên các thẻ liên kết để dọn dẹp backdrop trước khi trình duyệt chuyển trang
document.addEventListener('click', function(e) {
    const link = e.target.closest('a[href]');
    if (!link) return;
    const href = link.getAttribute('href');
    if (href && !href.startsWith('#') && !href.startsWith('javascript:')) {
        window.cleanupAllModalsAndBackdrops();
    }
}, { capture: true });

// Lắng nghe sự kiện khôi phục từ BFCache và nạp trang
window.addEventListener('pageshow', function() {
    window.cleanupAllModalsAndBackdrops();
});

// Lắng nghe sự kiện điều hướng lịch sử duyệt web (Back/Forward)
window.addEventListener('popstate', function() {
    window.cleanupAllModalsAndBackdrops();
});

// Lắng nghe trước khi unload
window.addEventListener('beforeunload', function() {
    window.cleanupAllModalsAndBackdrops();
    window.scrollTo(0, 0);
});

// Đảm bảo khi reload luôn cuộn về đầu trang (0, 0)
if ('scrollRestoration' in history) {
    history.scrollRestoration = 'manual';
}

const ensureScrollTop = () => {
    window.scrollTo(0, 0);
    if (document.documentElement) document.documentElement.scrollTop = 0;
    if (document.body) document.body.scrollTop = 0;
};

window.addEventListener('pageshow', ensureScrollTop);

Alpine.start();

// Quản lý tốc độ dải thẻ sách lướt trôi trên Hero Banner: Rà siêu chậm khi hover thay vì đứng yên cứng ngắc
window.initHeroMarqueeSlowdown = function() {
    const track = document.querySelector('.book-marquee-track');
    if (!track || track.dataset.slowdownInit) return;
    track.dataset.slowdownInit = 'true';

    const setPlaybackRate = (rate) => {
        track.querySelectorAll('.book-marquee-group').forEach(group => {
            if (group.getAnimations) {
                group.getAnimations().forEach(anim => {
                    anim.playbackRate = rate;
                });
            }
        });
    };

    track.addEventListener('mouseenter', () => setPlaybackRate(0.18));
    track.addEventListener('mouseleave', () => setPlaybackRate(1.0));
};

document.addEventListener('DOMContentLoaded', window.initHeroMarqueeSlowdown);
window.addEventListener('pageshow', window.initHeroMarqueeSlowdown);


