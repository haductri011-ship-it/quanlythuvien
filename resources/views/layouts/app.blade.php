<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Laravel'))</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Tự động phát hiện và áp dụng Dark Mode theo hệ thống -->
        <script>
            (function() {
                const storedTheme = localStorage.getItem('theme');
                const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                if (storedTheme === 'dark' || (!storedTheme && systemDark) || (storedTheme === 'system' && systemDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }

                // Phát hiện và kích hoạt hiệu ứng Zoom-In & Fade-In sau khi Đăng xuất
                try {
                    if (sessionStorage.getItem('just_logged_out') === '1') {
                        sessionStorage.removeItem('just_logged_out');
                        document.documentElement.classList.add('guest-page-zoom-in');
                    }
                } catch (e) {}

                // Tự động chuyển đổi khi hệ điều hành (Windows / macOS / Mobile) đổi theme
                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
                    const currentTheme = localStorage.getItem('theme');
                    if (!currentTheme || currentTheme === 'system') {
                        if (e.matches) {
                            document.documentElement.classList.add('dark');
                        } else {
                            document.documentElement.classList.remove('dark');
                        }
                    }
                });

                // Hàm chuyển đổi theme Dark/Light mode có animation 0.4s ease-in-out
                window.toggleThemeMode = function(onComplete) {
                    if (window.isThemeTransitioning) return;
                    window.isThemeTransitioning = true;

                    const isDark = document.documentElement.classList.contains('dark');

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

                // Dọn dẹp triệt để Modal, Backdrop và Scroll Lock toàn hệ thống
                window.cleanupAllModalsAndBackdrops = function() {
                    try {
                        document.body.classList.remove('overflow-hidden', 'overflow-y-hidden', 'modal-open', 'page-exit-logout');
                        document.documentElement.classList.remove('overflow-hidden', 'overflow-y-hidden', 'modal-open', 'page-exit-logout');
                        document.body.style.removeProperty('overflow');
                        document.body.style.removeProperty('overflow-y');
                        document.body.style.removeProperty('padding-right');

                        const mainEl = document.querySelector('.page-transition-content');
                        if (mainEl) {
                            mainEl.style.removeProperty('opacity');
                            mainEl.style.removeProperty('transform');
                            mainEl.style.removeProperty('transition');
                        }

                        const curtain = document.getElementById('theme-transition-curtain');
                        if (curtain) {
                            curtain.remove();
                        }

                        if (window.Alpine && window.Alpine.store) {
                            try {
                                const cartStore = window.Alpine.store('cart');
                                if (cartStore) {
                                    cartStore.drawerOpen = false;
                                    if (cartStore.confirmModal) cartStore.confirmModal.show = false;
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

                        document.querySelectorAll('[role="dialog"], [aria-modal="true"]').forEach(modal => {
                            const style = window.getComputedStyle(modal);
                            if (modal.style.display === 'none' || style.display === 'none' || modal.hasAttribute('hidden')) {
                                modal.style.display = 'none';
                            }
                        });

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

                window.addEventListener('pageshow', function() {
                    window.cleanupAllModalsAndBackdrops();
                });
                window.addEventListener('popstate', function() {
                    window.cleanupAllModalsAndBackdrops();
                });
                window.addEventListener('beforeunload', function() {
                    window.cleanupAllModalsAndBackdrops();
                });

                // Phân quyền vai trò người dùng hiện tại
                window.currentUserRole = @json(auth()->user()?->role ?? 'guest');

                // State quản lý Đóng/Mở Giỏ hàng (Cart Drawer State: isCartOpen)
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
                    if (prev) prev.remove();

                    container.appendChild(circle);
                    setTimeout(() => { circle.remove(); }, 650);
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
                                    <div class="font-bold text-xs text-slate-700 dark:text-white truncate">${bookTitle}</div>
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
            })();
        </script>

        <!-- Cấu hình trạng thái Đăng nhập & Sách yêu thích cho Frontend -->
        <script>
            window.authConfig = {
                isAuthenticated: {{ auth()->check() ? 'true' : 'false' }},
                isAdmin: {{ (auth()->check() && auth()->user()->role === 'admin') ? 'true' : 'false' }},
                loginUrl: @json(route('login')),
                csrfToken: @json(csrf_token()),
                favoriteIds: @json((auth()->check() && auth()->user()->role !== 'admin') ? auth()->user()->favorites()->pluck('product_id')->map(fn($id) => (int)$id)->values()->all() : []),
                toggleFavoriteUrlTemplate: @json(route('favorites.toggle', ':id')),
            };
        </script>

        <!-- Animation chạy trang từ dưới lên mượt mà toàn website -->
        <style>
            @keyframes pageFadeInUp {
                0% {
                    opacity: 0;
                    transform: translateY(12px);
                }
                100% {
                    opacity: 1;
                    transform: none;
                }
            }

            .page-transition-content,
            main.page-transition-content {
                animation: pageFadeInUp 0.48s cubic-bezier(0.16, 1, 0.3, 1) both;
                will-change: transform, opacity;
            }

            @media (prefers-reduced-motion: reduce) {
                .page-transition-content,
                main.page-transition-content {
                    animation: none !important;
                    transform: none !important;
                    opacity: 1 !important;
                }
            }
        </style>

        <!-- Đảm bảo khi tải lại trang (reload) luôn nhảy lên đầu trang (0, 0), không bị trôi xuống dưới -->
        <script>
            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }
            window.scrollTo(0, 0);
            if (document.documentElement) document.documentElement.scrollTop = 0;
            if (document.body) document.body.scrollTop = 0;

            (function() {
                const scrollToTop = function() {
                    window.scrollTo(0, 0);
                    if (document.documentElement) document.documentElement.scrollTop = 0;
                    if (document.body) document.body.scrollTop = 0;
                };

                window.addEventListener('beforeunload', scrollToTop);
                window.addEventListener('pageshow', scrollToTop);
                document.addEventListener('DOMContentLoaded', scrollToTop);
                window.addEventListener('load', function() {
                    scrollToTop();
                    setTimeout(scrollToTop, 20);
                    setTimeout(scrollToTop, 80);
                });
            })();
        </script>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Logic điều hướng nút Quay lại toàn cục & Neo giữ Trang chủ -->
        <script>
            (function() {
                const dashboardUrl = "{{ route('dashboard') }}";

                // Kiểm tra xem trang hiện tại có phải là Trang chủ hay không
                window.isCurrentAtHome = function() {
                    const currentPath = (window.location.pathname.replace(/\/+$/, '') || '/').toLowerCase();
                    const dashPath = (new URL(dashboardUrl, window.location.origin).pathname.replace(/\/+$/, '') || '/').toLowerCase();
                    return currentPath === '/' || currentPath === '/dashboard' || currentPath === dashPath || currentPath === '/index.php' || currentPath === '/index.php/dashboard';
                };

                // Nếu đang ở Trang chủ: Neo giữ lịch sử trang web, ngăn việc bấm Back của trình duyệt bị nhảy lùi ra khỏi website
                if (window.isCurrentAtHome()) {
                    try {
                        window.history.replaceState({ page: 'home_anchor' }, '', window.location.href);
                        window.addEventListener('popstate', function() {
                            if (window.isCurrentAtHome()) {
                                window.history.pushState({ page: 'home_anchor' }, '', window.location.href);
                            }
                        });
                    } catch (e) {}
                }

                // Xử lý nút bấm "Quay lại" toàn cục trên thanh điều hướng
                window.handleGlobalBack = function(e) {
                    if (e && e.preventDefault) e.preventDefault();

                    // 1. Khi ĐÃ Ở TRANG CHỦ: Cho dù bấm cái gì đi chăng nữa, vẫn nằm ở trang chủ, KHÔNG xê dịch đi đâu nữa!
                    if (window.isCurrentAtHome()) {
                        return false;
                    }

                    // 2. Khi ở các trang khác: Kiểm tra nếu document.referrer là trang nội bộ
                    try {
                        const ref = document.referrer;
                        if (ref && ref.startsWith(window.location.origin)) {
                            const currentPath = (window.location.pathname.replace(/\/+$/, '') || '/').toLowerCase();
                            const refPath = (new URL(ref).pathname.replace(/\/+$/, '') || '/').toLowerCase();
                            const dashPath = (new URL(dashboardUrl, window.location.origin).pathname.replace(/\/+$/, '') || '/').toLowerCase();

                            // Nếu referrer khác trang hiện tại
                            if (refPath !== currentPath) {
                                // Nếu trang trước là Trang chủ, điều hướng thẳng về Trang chủ
                                if (refPath === '/' || refPath === '/dashboard' || refPath === dashPath || refPath === '/index.php') {
                                    window.location.href = dashboardUrl;
                                    return false;
                                }

                                if (window.history.length > 1) {
                                    window.history.back();
                                    return false;
                                }

                                window.location.href = ref;
                                return false;
                            }
                        }
                    } catch (err) {}

                    // 3. Nếu có history trong trình duyệt
                    if (window.history.length > 1) {
                        window.history.back();
                        return false;
                    }

                    // 4. Mặc định luôn quay về Trang chủ và dừng lại ở đó
                    window.location.href = dashboardUrl;
                    return false;
                };
            })();
        </script>
    </head>
    <body class="font-sans antialiased bg-[#F8FAFC] dark:bg-slate-950 text-slate-700 dark:text-slate-100 min-h-screen flex flex-col transition-colors duration-200 overflow-x-hidden">
        @include('layouts.navigation')

        <!-- Artwork mờ & Banner dọc quảng bá "Gói VIP & Ưu đãi" ở hai bên hông màn hình -->
        <x-side-flanks />

        <!-- Toàn bộ nội dung trang với hiệu ứng trượt từ dưới lên (Slide-Up Animation) -->
        <div class="flex-grow flex flex-col page-transition-content bg-transparent relative z-10">
            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white dark:bg-slate-900 border-b border-slate-200/80 dark:border-slate-800 transition-colors shadow-2xs relative z-20">
                    <div class="max-w-[1720px] mx-auto py-5 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="flex-grow py-8 bg-transparent relative z-10">
                @if (session('success'))
                    <div class="max-w-[1720px] mx-auto px-4 sm:px-6 lg:px-8 mb-6">
                        <div class="flex items-center gap-3 p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-800/60 rounded-2xl text-emerald-800 dark:text-emerald-300 shadow-xs" role="alert">
                            <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                            <div class="font-medium text-sm flex-1">{{ session('success') }}</div>
                        </div>
                    </div>
                @endif

                @if (session('error'))
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-6">
                        <div class="flex items-center gap-3 p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200/80 dark:border-rose-800/60 rounded-2xl text-rose-800 dark:text-rose-300 shadow-xs" role="alert">
                            <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 shadow-xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </div>
                            <div class="font-medium text-sm flex-1">{{ session('error') }}</div>
                        </div>
                    </div>
                @endif

                {{ $slot ?? '' }}
                @yield('content')
            </main>
        </div>

        <!-- Footer -->
        <footer class="mt-auto border-t border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-900 transition-colors duration-200">
            <!-- Main Footer Content -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-16">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-12">
                    <!-- Cột 1: Logo & Tên hệ thống / Giới thiệu -->
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <x-library-logo class="h-9 w-auto text-slate-700 dark:text-white shrink-0" />
                            <div class="flex flex-col border-l-2 border-slate-300 dark:border-slate-700 pl-3">
                                <span class="font-extrabold text-base tracking-tight text-slate-700 dark:text-white uppercase leading-none">THƯ VIỆN</span>
                                <span class="text-[10px] font-bold text-slate-400 dark:text-slate-500 tracking-wider uppercase mt-1">HỆ THỐNG QUẢN LÝ</span>
                            </div>
                        </div>

                        <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                            {{ $footerSettings['footer_description'] ?? 'Nền tảng đọc sách số online 100%, hỗ trợ độc giả tra cứu kho sách phong phú, mở khóa & đọc sách online ngay lập tức 24/7 mọi lúc, mọi nơi.' }}
                        </p>

                        <div class="flex items-center gap-2 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Mở khóa & đọc sách online ngay lập tức 24/7</span>
                        </div>
                    </div>

                    <!-- Cột 2: Link truy cập nhanh -->
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-white mb-4">
                            Truy cập nhanh
                        </h3>
                        <ul class="space-y-2.5 text-sm">
                            <li>
                                <a href="{{ route('dashboard') }}" class="text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    <span>Trang chủ</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('products.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    <span>Kho sách thư viện</span>
                                </a>
                            </li>
                            @auth
                                @if(auth()->user()->role === 'admin')
                                    <li>
                                        <a href="{{ route('categories.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            <span>Quản lý Danh mục</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('borrow-requests.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            <span>Yêu cầu mượn sách</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('borrowings.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            <span>Nhật ký Mượn - Trả</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('readers.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            <span>Danh sách Độc giả</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a href="{{ route('settings.footer.edit') }}" class="text-slate-700 dark:text-slate-300 hover:text-slate-700 dark:hover:text-white font-semibold flex items-center gap-2 transition-colors">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                            <span>Cài đặt Footer</span>
                                        </a>
                                    </li>
                                @endif
                                <li>
                                    <a href="{{ route('profile.edit') }}" class="text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        <span>Hồ sơ cá nhân</span>
                                    </a>
                                </li>
                                @if (Auth::user()->role !== 'admin')
                                <li>
                                    <a href="{{ route('favorites.index') }}" class="text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                        <svg class="w-3.5 h-3.5 text-rose-500" fill="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                                        <span>Tủ sách yêu thích</span>
                                    </a>
                                </li>
                                @endif
                            @else
                                <li>
                                    <a href="{{ route('login') }}" class="text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        <span>Đăng nhập hệ thống</span>
                                    </a>
                                </li>
                                @if (Route::has('register'))
                                    <li>
                                        <a href="{{ route('register') }}" class="text-slate-600 dark:text-slate-400 hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            <span>Đăng ký thẻ bạn đọc</span>
                                        </a>
                                    </li>
                                @endif
                            @endauth
                        </ul>
                    </div>

                    <!-- Cột 3: Tiện ích & Quy định -->
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-white mb-4">
                            Dịch vụ & Tiện ích
                        </h3>
                        <ul class="space-y-2.5 text-sm text-slate-600 dark:text-slate-400">
                            <li>
                                <a href="{{ route('about') }}" class="hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Về chúng tôi (Giới thiệu)</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('faqs') }}" class="hover:text-slate-700 dark:hover:text-white flex items-center gap-2 transition-colors">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>Câu hỏi thường gặp (FAQs)</span>
                                </a>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Tức thì 24/7: Đọc online ngay lập tức</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Đọc sách trực tuyến mọi lúc, mọi nơi</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Nền tảng đọc sách số online 100%</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <svg class="w-3.5 h-3.5 text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Gia hạn mượn & thuê sách trực tuyến</span>
                            </li>
                        </ul>
                    </div>

                    <!-- Cột 4: Thông tin liên hệ (Email, Số điện thoại) -->
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-white mb-4">
                            Thông tin liên hệ
                        </h3>
                        <div class="space-y-3.5 text-sm">
                            <!-- Email -->
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                                <div>
                                    <span class="block text-xs font-medium text-slate-400 dark:text-slate-500">Email liên hệ:</span>
                                    <a href="mailto:{{ $footerSettings['footer_email'] ?? 'thuvien@example.com' }}" class="font-semibold text-slate-800 dark:text-slate-200 hover:text-slate-700 dark:hover:text-white transition-colors">
                                        {{ $footerSettings['footer_email'] ?? 'thuvien@example.com' }}
                                    </a>
                                </div>
                            </div>

                            <!-- Phone -->
                            <div class="flex items-start gap-3">
                                <div class="w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                </div>
                                <div>
                                    <span class="block text-xs font-medium text-slate-400 dark:text-slate-500">Số điện thoại / Hotline:</span>
                                    <a href="tel:{{ preg_replace('/[^0-9]/', '', $footerSettings['footer_phone'] ?? '02438252468') }}" class="font-semibold text-slate-800 dark:text-slate-200 hover:text-slate-700 dark:hover:text-white transition-colors">
                                        {{ $footerSettings['footer_phone'] ?? '(024) 3825 2468' }}
                                    </a>
                                    @if (!empty($footerSettings['footer_phone_secondary']))
                                        <a href="tel:{{ preg_replace('/[^0-9]/', '', $footerSettings['footer_phone_secondary']) }}" class="text-xs text-slate-400 dark:text-slate-500 block hover:text-slate-700 dark:hover:text-white transition-colors">
                                            {{ $footerSettings['footer_phone_secondary'] }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Copyright Bar -->
            <div class="border-t border-slate-200/80 dark:border-slate-800 py-6 bg-slate-50/50 dark:bg-slate-950/40 text-xs text-slate-500 dark:text-slate-400">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-800 dark:text-slate-200 tracking-tight">THƯ VIỆN</span>
                        <span class="text-slate-300 dark:text-slate-700">&bull;</span>
                        <span>&copy; {{ date('Y') }} {{ $footerSettings['footer_copyright'] ?? 'THƯ VIỆN. Tất cả các quyền được bảo lưu.' }}</span>
                    </div>
                    <div class="flex flex-wrap items-center justify-center sm:justify-end gap-3 text-xs">
                        <span>Nền tảng Đọc sách số Online 100%</span>
                        <span class="text-slate-300 dark:text-slate-700">&bull;</span>
                        <span>Đọc sách trực tuyến mọi lúc, mọi nơi</span>
                        <span class="text-slate-300 dark:text-slate-700">&bull;</span>
                        <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200/60 dark:border-emerald-800/60 shadow-2xs">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>Online 24/7</span>
                        </div>
                    </div>
                </div>
            </div>
        </footer>

        <!-- Navigation & Cleanup Modal Backdrop Script -->
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Hỗ trợ bấm vào bất kỳ vị trí nào trên bìa / thẻ sách để chuyển tới trang thông tin sách
                document.body.addEventListener('click', function(e) {
                    // Bỏ qua nếu bấm vào các nút tương tác con (Yêu thích, Giỏ hàng, Sửa, Form, Input...)
                    if (e.target.closest('button, [data-favorite-action], .group\\/cart, .group\\/heart, input, form, a[href*="edit"], a[href*="login"]')) {
                        return;
                    }

                    // Nếu đã bấm trúng liên kết thẻ <a> thì để trình duyệt xử lý tự nhiên
                    if (e.target.closest('a[href]')) {
                        return;
                    }

                    // Tìm thẻ sách gần nhất được click
                    const card = e.target.closest('.book-card, .dashboard-book-card, .favorite-book-card, [data-book-card="true"]');
                    if (!card) return;

                    const url = card.dataset.productUrl || card.querySelector('a[href*="/products/"]')?.href;
                    if (url) {
                        window.location.href = url;
                    }
                });

                document.body.addEventListener('click', function(e) {
                    const link = e.target.closest('a[href]');
                    if (!link) return;

                    const href = link.getAttribute('href');
                    const target = link.getAttribute('target');

                    // Bỏ qua các liên kết neo, javascript, tel, mailto, tải file hoặc mở tab mới
                    if (!href || href.startsWith('#') || href.startsWith('javascript:') || 
                        href.startsWith('mailto:') || href.startsWith('tel:') || 
                        (target && target !== '_self') || link.hasAttribute('download') ||
                        e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) {
                        return;
                    }

                    // Tự động làm sạch toàn bộ Modal Backdrop & Scroll Lock ngay trước khi chuyển trang
                    if (window.cleanupAllModalsAndBackdrops) {
                        window.cleanupAllModalsAndBackdrops();
                    }
                }, { capture: true });
            });
        </script>

        <!-- Global Book Cart Drawer & Toast Notifications (Chỉ hiển thị cho người dùng và khách) -->
        @if (!auth()->check() || auth()->user()->role !== 'admin')
            <x-cart-drawer />
        @endif
        <x-cart-toast />

        <!-- Global VIP Subscription Modal (Kích hoạt từ bất kỳ nút Đăng ký / Gia hạn VIP nào) -->
        @unless (auth()->user()?->isAdmin())
            <x-vip-subscription-modal />
        @endunless

        <!-- Global Favorite Auth Modal (Yêu cầu đăng nhập khi khách bấm nút Tim) -->
        <x-favorite-auth-modal />

        <!-- Global Login Required Modal (Yêu cầu đăng nhập khi thêm giỏ, thuê hoặc mượn sách) -->
        <x-login-required-modal />

        @if (session('success_subscription'))
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const msg = @json('Chúc mừng bạn đã nâng cấp thành công gói ' . session('success_subscription')['plan_name'] . '!');
                    setTimeout(() => {
                        if (window.Alpine && window.Alpine.store && window.Alpine.store('cart')) {
                            window.Alpine.store('cart').showToast(msg, 'success');
                        }
                    }, 350);
                });
            </script>
        @endif

        <!-- Tự động phát hiện và khóa cuộn trang (Scroll Lock) khi có bất kỳ Modal nào đang bật -->
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                let isUpdatingScrollLock = false;

                const isModalElementActive = (el) => {
                    if (!el || el.hasAttribute('hidden')) return false;
                    const style = window.getComputedStyle(el);
                    if (style.display === 'none' || style.visibility === 'hidden' || style.opacity === '0') {
                        return false;
                    }
                    return (el.offsetWidth > 0 || el.offsetHeight > 0 || el.getClientRects().length > 0);
                };

                const updateBodyScrollLock = () => {
                    if (isUpdatingScrollLock) return;
                    isUpdatingScrollLock = true;
                    try {
                        const activeModals = Array.from(document.querySelectorAll('[role="dialog"], [aria-modal="true"]')).filter(isModalElementActive);
                        const isCartOpen = Boolean(window.isCartOpen || (window.Alpine && window.Alpine.store && window.Alpine.store('cart')?.drawerOpen));

                        if (activeModals.length > 0 || isCartOpen) {
                            if (!document.body.classList.contains('overflow-hidden')) {
                                document.body.classList.add('overflow-hidden');
                            }
                        } else {
                            if (document.body.classList.contains('overflow-hidden')) {
                                document.body.classList.remove('overflow-hidden');
                            }
                            if (document.documentElement.classList.contains('overflow-hidden')) {
                                document.documentElement.classList.remove('overflow-hidden');
                            }
                        }
                    } finally {
                        isUpdatingScrollLock = false;
                    }
                };

                const observer = new MutationObserver((mutations) => {
                    const isOnlyBodyClassChange = mutations.every(m => m.target === document.body && m.attributeName === 'class');
                    if (isOnlyBodyClassChange) return;
                    updateBodyScrollLock();
                });

                observer.observe(document.body, {
                    attributes: true,
                    subtree: true,
                    attributeFilter: ['style', 'hidden', 'class']
                });

                // Khởi tạo dọn dẹp an toàn khi tải trang
                if (window.cleanupAllModalsAndBackdrops) {
                    window.cleanupAllModalsAndBackdrops();
                }
            });
        </script>

        <!-- Trợ lý ảo Chatbot AI nổi ở góc phải -->
        @include('components.chatbot-widget')

        @stack('scripts')
    </body>
</html>
