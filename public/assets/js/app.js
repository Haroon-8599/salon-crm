/**
 * Salon CRM Global UI & AJAX Helpers
 */
window.SalonCRM = (function () {
    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function getBaseUrl() {
        const meta = document.querySelector('meta[name="base-url"]');
        return meta ? meta.getAttribute('content').replace(/\/+$/, '') : '';
    }

    function url(path) {
        const clean = String(path || '').replace(/^\/+/, '');
        return getBaseUrl() + (clean ? '/' + clean : '');
    }

    async function request(path, options = {}) {
        const headers = Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': getCsrfToken()
        }, options.headers || {});

        if (options.body && !(options.body instanceof FormData) && typeof options.body === 'object') {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(options.body);
        }

        const resp = await fetch(url(path), Object.assign({}, options, { headers }));
        const contentType = resp.headers.get('content-type') || '';
        const data = contentType.includes('application/json') ? await resp.json() : { success: resp.ok, raw: await resp.text() };

        if (!resp.ok) {
            const err = new Error(data.message || ('Request failed (' + resp.status + ')'));
            err.status = resp.status;
            err.data = data;
            throw err;
        }
        return data;
    }

    function toast(message, icon = 'success') {
        if (window.Swal) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: icon,
                title: message,
                showConfirmButton: false,
                timer: 3200,
                timerProgressBar: true
            });
        } else {
            alert(message);
        }
    }

    async function confirmAction(title, text, confirmText = 'Yes, proceed') {
        if (!window.Swal) {
            return window.confirm(text || title);
        }
        const res = await Swal.fire({
            title: title,
            text: text,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: getComputedStyle(document.documentElement).getPropertyValue('--brand-primary').trim() || '#6D28D9',
            cancelButtonColor: '#64748B',
            confirmButtonText: confirmText
        });
        return res.isConfirmed;
    }

    function initSidebar() {
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const desktopToggle = document.getElementById('sidebarToggleDesktop');
        const mobileToggle = document.getElementById('sidebarToggleMobile');

        if (!sidebar) return;

        if (localStorage.getItem('salon_sidebar_collapsed') === '1' && window.innerWidth >= 992) {
            sidebar.classList.add('collapsed');
        }

        if (desktopToggle) {
            desktopToggle.addEventListener('click', () => {
                sidebar.classList.toggle('collapsed');
                localStorage.setItem('salon_sidebar_collapsed', sidebar.classList.contains('collapsed') ? '1' : '0');
            });
        }

        if (mobileToggle) {
            mobileToggle.addEventListener('click', () => {
                sidebar.classList.add('mobile-open');
                if (backdrop) backdrop.classList.add('show');
            });
        }

        if (backdrop) {
            backdrop.addEventListener('click', () => {
                sidebar.classList.remove('mobile-open');
                backdrop.classList.remove('show');
            });
        }
    }

    function initGlobalSearch() {
        const input = document.getElementById('globalSearchInput');
        const box = document.getElementById('globalSearchResults');
        if (!input || !box) return;

        let timer = null;
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                input.focus();
            }
        });

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const q = input.value.trim();
            if (q.length < 2) {
                box.classList.remove('show');
                box.innerHTML = '';
                return;
            }
            timer = setTimeout(async () => {
                try {
                    const res = await request('api/search?q=' + encodeURIComponent(q));
                    const items = res.items || [];
                    if (!items.length) {
                        box.innerHTML = '<div class="p-3 text-muted small">No matching records found.</div>';
                    } else {
                        box.innerHTML = items.map(item => `
                            <a href="${escapeHtml(item.url)}" class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom text-decoration-none text-dark">
                                <div>
                                    <div class="fw-semibold small">${escapeHtml(item.title)}</div>
                                    <div class="text-muted" style="font-size:0.75rem;">${escapeHtml(item.subtitle || '')}</div>
                                </div>
                                <span class="badge bg-light text-secondary border">${escapeHtml(item.type)}</span>
                            </a>
                        `).join('');
                    }
                    box.classList.add('show');
                } catch (err) {
                    box.classList.remove('show');
                }
            }, 240);
        });

        document.addEventListener('click', (e) => {
            if (!input.contains(e.target) && !box.contains(e.target)) {
                box.classList.remove('show');
            }
        });
    }

    function initNotificationCentre() {
        const btn = document.getElementById('markAllNotifReadBtn');
        if (!btn) return;
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            try {
                await request('api/notifications/read-all', { method: 'POST' });
                const badge = document.getElementById('notifUnreadBadge');
                if (badge) badge.remove();
                document.querySelectorAll('.notif-item-unread').forEach(el => el.classList.remove('notif-item-unread', 'bg-light'));
                toast('Notifications marked as read');
            } catch (err) {
                toast(err.message, 'error');
            }
        });
    }

    function initAnimatedCounters() {
        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }
        document.querySelectorAll('[data-counter]').forEach(el => {
            const target = parseFloat(el.getAttribute('data-counter') || '0');
            const prefix = el.getAttribute('data-prefix') || '';
            const decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
            if (!target || isNaN(target)) return;

            const duration = 500;
            const start = performance.now();
            function tick(now) {
                const progress = Math.min(1, (now - start) / duration);
                const val = target * (1 - Math.pow(1 - progress, 3));
                el.textContent = prefix + val.toLocaleString('en-IN', {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                });
                if (progress < 1) requestAnimationFrame(tick);
            }
            requestAnimationFrame(tick);
        });
    }

    function initConfirmForms() {
        document.addEventListener('submit', async (e) => {
            const form = e.target;
            if (!form.matches('[data-confirm]')) return;
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();
            const ok = await confirmAction(
                form.dataset.confirmTitle || 'Confirm Action',
                form.dataset.confirm,
                form.dataset.confirmBtn || 'Confirm'
            );
            if (ok) {
                form.dataset.confirmed = '1';
                form.submit();
            }
        });
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function initScrollRevealAndNavbar() {
        const nav = document.getElementById('publicNavbar');
        if (nav) {
            const onScroll = () => {
                nav.classList.toggle('scrolled', window.scrollY > 24);
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
        }

        const els = document.querySelectorAll('.reveal');
        if (!els.length) return;

        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            els.forEach(el => el.classList.add('is-visible'));
            return;
        }

        if ('IntersectionObserver' in window) {
            const obs = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });
            els.forEach(el => obs.observe(el));
        } else {
            els.forEach(el => el.classList.add('is-visible'));
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (window.lucide) {
            lucide.createIcons();
        }
        initSidebar();
        initGlobalSearch();
        initNotificationCentre();
        initAnimatedCounters();
        initConfirmForms();
        initScrollRevealAndNavbar();

        // Enable Bootstrap tooltips
        if (window.bootstrap) {
            document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
                new bootstrap.Tooltip(el);
            });
        }
    });

    return { request, url, toast, confirmAction, escapeHtml };
})();
