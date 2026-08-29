document.addEventListener('DOMContentLoaded', () => {
    const loadingScreen = document.getElementById('loading-screen');
    if (loadingScreen) {
        let dismissed = false;
        const hideLoader = () => {
            if (dismissed) return;
            dismissed = true;
            loadingScreen.classList.add('hidden');
            setTimeout(() => {
                if (loadingScreen.parentNode) {
                    loadingScreen.remove();
                }
            }, 800);
        };

        if (document.readyState === 'complete') {
            setTimeout(hideLoader, 200);
        } else {
            window.addEventListener('load', hideLoader);
            setTimeout(hideLoader, 1000); // safety fallback
        }
    }

    const themeToggle = document.createElement('button');
    themeToggle.id = 'themeToggle';
    themeToggle.className = 'theme-toggle';
    themeToggle.setAttribute('type', 'button');
    themeToggle.textContent = document.body.dataset.theme === 'dark' ? '☀️ Light' : '🌙 Dark';
    document.body.appendChild(themeToggle);

    const savedTheme = localStorage.getItem('miko-theme');
    if (savedTheme === 'dark') {
        document.body.setAttribute('data-theme', 'dark');
    } else {
        document.body.removeAttribute('data-theme');
    }

    const updateToggleLabel = () => {
        const isDark = document.body.getAttribute('data-theme') === 'dark';
        themeToggle.textContent = isDark ? '☀️ Light' : '🌙 Dark';
    };
    updateToggleLabel();

    themeToggle.addEventListener('click', () => {
        const isDark = document.body.getAttribute('data-theme') === 'dark';
        if (isDark) {
            document.body.removeAttribute('data-theme');
            localStorage.setItem('miko-theme', 'light');
        } else {
            document.body.setAttribute('data-theme', 'dark');
            localStorage.setItem('miko-theme', 'dark');
        }
        updateToggleLabel();
    });

    const cursor = document.createElement('div');
    cursor.id = 'cursor';
    document.body.appendChild(cursor);

    const shapes = document.createElement('div');
    shapes.className = 'floating-shapes';
    shapes.innerHTML = `
        <span class="shape heart"></span>
        <span class="shape star"></span>
        <span class="shape heart"></span>
        <span class="shape star"></span>
    `;
    document.body.appendChild(shapes);

    window.addEventListener('mousemove', (event) => {
        cursor.style.left = `${event.clientX}px`;
        cursor.style.top = `${event.clientY}px`;
    });

    const fadeElements = document.querySelectorAll(
        '.hero, .hero-copy, .product-card, .section, .feature-card, .review-card, .category-card, .checkout-form-card, .product-detail-info, .cart-container, .checkout-summary, .order-success-page, .admin-panel'
    );

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in-visible');
            }
        });
    }, { threshold: 0.15 });

    fadeElements.forEach((element) => observer.observe(element));

    const menuToggle = document.getElementById('menuToggle');
    const siteNav = document.getElementById('siteNav');
    if (menuToggle && siteNav) {
        menuToggle.addEventListener('click', () => {
            siteNav.classList.toggle('open');
        });
    }

    // AJAX Add to Cart: intercept add-cart-form and product-add-form submissions
    const addCartForms = document.querySelectorAll('.add-cart-form, .product-add-form');
    addCartForms.forEach(form => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            const originalBtnText = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = 'Adding...';
            }

            const fd = new FormData(form);
            const targetUrl = form.getAttribute('action') || 'cart.php';

            try {
                const res = await fetch(targetUrl, {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (submitBtn) {
                    submitBtn.innerHTML = '✓ Added!';
                    setTimeout(() => {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalBtnText;
                    }, 1400);
                }

                // Show toast with direct View Cart link
                showToast('🌸 Added to cart! <a href="cart.php" style="color: #fff; text-decoration: underline; margin-left: 8px; font-weight: 700;">View Cart &rarr;</a>');

                // update cart count using response when available
                try {
                    const data = await res.json();
                    if (data && typeof data.count !== 'undefined') {
                        const el = document.getElementById('cartCount');
                        const countVal = parseInt(data.count, 10);
                        if (el) el.textContent = countVal > 0 ? ` (${countVal})` : '';
                    } else {
                        updateCartCount();
                    }
                } catch (e) {
                    updateCartCount();
                }
            } catch (err) {
                // Fallback: submit form normally if fetch fails
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
                form.submit();
            }
        });
    });

    function showToast(htmlContent, timeout = 3200) {
        let t = document.querySelector('.miko-toast');
        if (!t) {
            t = document.createElement('div');
            t.className = 'miko-toast';
            document.body.appendChild(t);
        }
        t.innerHTML = htmlContent;
        t.classList.add('show');
        clearTimeout(t._hideTimer);
        t._hideTimer = setTimeout(() => t.classList.remove('show'), timeout);
    }

    async function updateCartCount() {
        try {
            const res = await fetch('cart_count.php', { credentials: 'same-origin' });
            const data = await res.json();
            const el = document.getElementById('cartCount');
            if (el && data && typeof data.count !== 'undefined') {
                const countVal = parseInt(data.count, 10);
                el.textContent = countVal > 0 ? ` (${countVal})` : '';
            }
        } catch (e) {
            // ignore
        }
    }

    // Subtle Floating Decorations: Paws, Clouds, and Flowers only (not too colorful)
    function initFloatingDecorations() {
        if (document.querySelector('.miko-floating-decors')) return;
        const container = document.createElement('div');
        container.className = 'miko-floating-decors';
        container.setAttribute('aria-hidden', 'true');

        const decors = [
            // Soft Clouds
            { symbol: '☁️', type: 'cloud', top: '10%', right: '8%', size: '1.45rem', delay: '0s' },
            { symbol: '☁️', type: 'cloud', top: '50%', left: '2%', size: '1.5rem', delay: '2.5s' },
            { symbol: '☁️', type: 'cloud', top: '85%', right: '10%', size: '1.4rem', delay: '1.2s' },

            // Delicate Flowers
            { symbol: '🌸', type: 'flower', top: '22%', left: '4%', size: '1.2rem', delay: '0.8s' },
            { symbol: '🌸', type: 'flower', top: '42%', right: '3%', size: '1.15rem', delay: '1.6s' },
            { symbol: '🌸', type: 'flower', top: '75%', left: '5%', size: '1.2rem', delay: '2.2s' },

            // Subtle Paws
            { symbol: '🐾', type: 'paw', top: '16%', left: '8%', size: '1.15rem', delay: '0.5s' },
            { symbol: '🐾', type: 'paw', top: '62%', right: '5%', size: '1.1rem', delay: '1.8s' },
            { symbol: '🐾', type: 'paw', top: '90%', left: '3%', size: '1.15rem', delay: '2.9s' },
        ];

        decors.forEach(item => {
            const el = document.createElement('span');
            el.className = `miko-decor ${item.type}`;
            el.textContent = item.symbol;
            if (item.top) el.style.top = item.top;
            if (item.bottom) el.style.bottom = item.bottom;
            if (item.left) el.style.left = item.left;
            if (item.right) el.style.right = item.right;
            if (item.size) el.style.fontSize = item.size;
            if (item.delay) el.style.animationDelay = item.delay;
            container.appendChild(el);
        });

        document.body.appendChild(container);
    }

    initFloatingDecorations();

    // initialize cart count
    updateCartCount();

});
