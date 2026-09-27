// assets/js/scripts.js - Main JavaScript file

// CSRF token management
function getCsrfToken() {
    return localStorage.getItem('csrf_token') || '';
}

function storeCsrfToken(token) {
    if (token) {
        localStorage.setItem('csrf_token', token);
    }
}

// Override fetch to auto-add CSRF header on state-changing requests
const originalFetch = window.fetch;
window.fetch = function(url, options = {}) {
    if (!options) options = {};
    const method = (options.method || 'GET').toUpperCase();
    const csrfToken = getCsrfToken();
    if (csrfToken && method !== 'GET' && method !== 'HEAD' && method !== 'OPTIONS') {
        options.headers = options.headers || {};
        if (typeof options.headers === 'object' && !Array.isArray(options.headers)) {
            options.headers['X-CSRF-Token'] = csrfToken;
        }
    }
    return originalFetch.call(this, url, options);
};

// Load CSRF token from the server on page load
function loadCsrfToken() {
    const userData = localStorage.getItem('user');
    if (!userData) return;
    fetch('api/auth.php?action=check_session')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.csrf_token) {
                storeCsrfToken(data.csrf_token);
            }
        })
        .catch(() => {});
}

// Execute when the DOM is fully loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('Fundi TZ scripts loaded');
    loadCsrfToken();

    // Professional scroll-reveal animations via IntersectionObserver
    window._revealObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                window._revealObserver.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

    // Observe all animatable elements; auto-tag cards that lack fade-in-up
    function initReveal(container) {
        const root = container || document;
        root.querySelectorAll('.fade-in-up, .tech-card, .testimonial-card, .feature-card, .profile-card, .card').forEach((el, idx) => {
            if (!el.classList.contains('fade-in-up')) {
                el.classList.add('fade-in-up');
            }
            const parent = el.closest('.stagger-parent');
            if (parent) {
                const siblings = Array.from(parent.children).filter(c => c.classList.contains('fade-in-up'));
                const i = siblings.indexOf(el);
                el.style.setProperty('--stagger-idx', i);
            }
            window._revealObserver.observe(el);
        });
    }
    initReveal();
    window.observeDynamicElements = initReveal;
    

    // Mobile Navigation Toggle
    const mobileToggle = document.querySelector('.mobile-toggle');
    const navLinks = document.querySelector('.nav-links');

    if (mobileToggle && navLinks) {
        // Add click event listener
        mobileToggle.addEventListener('click', () => {
            // Toggle the 'active' class on the menu
            navLinks.classList.toggle('active');
            
            // Toggle icon between bars and times (close)
            const icon = mobileToggle.querySelector('i');
            if (icon) {
                if (navLinks.classList.contains('active')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-times');
                } else {
                    icon.classList.remove('fa-times');
                    icon.classList.add('fa-bars');
                }
            }
        });
    }

    // Toast container setup
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container';
        document.body.appendChild(toastContainer);
    }

    // Load dynamic site settings on every page
    loadSiteSettings();
});

// Redirect to error page on critical fetch failures
window.addEventListener('unhandledrejection', function(e) {
    if (e.reason instanceof TypeError && e.reason.message === 'Failed to fetch') {
        console.warn('Network error detected');
    }
});

function showToast(message, type = 'success', duration = 4000) {
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    const classes = ['toast'];
    if (type === 'success') classes.push('toast-success');
    else if (type === 'error') classes.push('toast-error');
    else if (type === 'warning') classes.push('toast-warning');
    else classes.push('toast-info');
    toast.className = classes.join(' ');
    const iconMap = {
        success: 'fa-check-circle',
        error: 'fa-times-circle',
        warning: 'fa-exclamation-triangle',
        info: 'fa-info-circle'
    };
    const iconClass = iconMap[type] || iconMap.info;
    const iconEl = document.createElement('i');
    iconEl.className = 'fas ' + iconClass;
    iconEl.setAttribute('aria-hidden', 'true');
    const msgEl = document.createElement('div');
    msgEl.className = 'toast-message';
    msgEl.textContent = message;
    const closeBtn = document.createElement('button');
    closeBtn.className = 'toast-close';
    closeBtn.setAttribute('aria-label', 'Close');
    closeBtn.innerHTML = '&times;';
    closeBtn.onclick = () => { dismissToast(toast); };
    toast.appendChild(iconEl);
    toast.appendChild(msgEl);
    toast.appendChild(closeBtn);
    container.appendChild(toast);
    setTimeout(() => {
        dismissToast(toast);
    }, duration);
}

function dismissToast(toast) {
    if (!toast || !toast.parentNode) return;
    toast.classList.add('removing');
    setTimeout(() => { if (toast.parentNode) toast.remove(); }, 300);
}

function renderProfessions(profStr) {
    if (!profStr || !profStr.trim()) return '';
    return profStr.split(',').map(p => `<span class="profession-badge">${p.trim()}</span>`).join('');
}

function updateAuthUI() {
    const userData = localStorage.getItem('user');
    const authButtons = document.getElementById('auth-buttons');
    if (!authButtons) return;
    const t = typeof translations !== 'undefined' ? (translations[currentLang] || translations.sw) : { login: 'Login', register: 'Register', logout: 'Logout', dashboard: 'Dashboard', admin_menu: 'Admin' };
    if (userData) {
        try {
            const user = JSON.parse(userData);
            const btnClass = 'btn btn-sm btn-secondary';
            if (user.role === 'technician') {
                authButtons.innerHTML = `<a href="technician_dashboard.html" class="${btnClass}"><i class="fas fa-tachometer-alt"></i> ${t.dashboard || 'Dashboard'}</a><a href="login.html" class="${btnClass}" id="logout-btn"><i class="fas fa-sign-out-alt"></i> ${t.logout || 'Logout'}</a>`;
            } else if (user.role === 'admin' || user.role === 'sub_admin') {
                authButtons.innerHTML = `<a href="admin/index.html" class="${btnClass}"><i class="fas fa-cog"></i> ${t.admin_menu || 'Admin'}</a><a href="login.html" class="${btnClass}" id="logout-btn"><i class="fas fa-sign-out-alt"></i> ${t.logout || 'Logout'}</a>`;
            } else {
                authButtons.innerHTML = `<a href="dashboard.html" class="${btnClass}"><i class="fas fa-tachometer-alt"></i> ${t.dashboard || 'Dashboard'}</a><a href="login.html" class="${btnClass}" id="logout-btn"><i class="fas fa-sign-out-alt"></i> ${t.logout || 'Logout'}</a>`;
            }
            const logoutBtn = document.getElementById('logout-btn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', async (e) => {
                    e.preventDefault();
                    try { await fetch('api/auth.php?action=logout', { method: 'POST' }); } catch(e) {}
                    localStorage.removeItem('user');
                    window.location.href = 'login.html';
                });
            }
            initNotifications();
            initMessaging();
        } catch (e) { localStorage.removeItem('user'); }
    } else {
        authButtons.innerHTML = `<a href="login.html" class="btn btn-sm btn-accent"><i class="fas fa-sign-in-alt"></i> ${t.login || 'Login'}</a><a href="register.html" class="btn btn-sm btn-primary"><i class="fas fa-user-plus"></i> ${t.register || 'Register'}</a>`;
    }
}

function initNotifications() {
    const userData = localStorage.getItem('user');
    if (!userData) return;

    const authButtons = document.getElementById('auth-buttons');
    if (!authButtons) return;

    if (document.getElementById('notification-bell')) return;

    const notifContainer = document.createElement('div');
    notifContainer.className = 'notification-container';
    notifContainer.style.cssText = 'position:relative;display:inline-block;';

    const bellBtn = document.createElement('button');
    bellBtn.className = 'btn btn-sm btn-secondary';
    bellBtn.id = 'notification-bell';
    bellBtn.innerHTML = '<i class="fas fa-bell"></i> <span id="notif-count" class="notification-badge" style="display:none;background:#e74c3c;color:white;border-radius:50%;padding:1px 5px;font-size:0.7rem;position:absolute;top:-5px;right:-5px;">0</span>';

    const dropdown = document.createElement('div');
    dropdown.id = 'notification-dropdown';
    dropdown.className = 'notification-dropdown';
    dropdown.style.cssText = 'display:none;position:absolute;top:100%;right:0;width:320px;max-height:400px;overflow-y:auto;background:var(--bg-surface);border-radius:var(--border-radius);box-shadow:var(--shadow-lg);z-index:1000;border:1px solid var(--border-color);';

    notifContainer.appendChild(bellBtn);
    notifContainer.appendChild(dropdown);

    authButtons.insertBefore(notifContainer, authButtons.firstChild);

    bellBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const dd = document.getElementById('notification-dropdown');
        dd.style.display = dd.style.display === 'none' ? 'block' : 'none';
        if (dd.style.display === 'block') loadNotifications();
    });

    document.addEventListener('click', () => {
        const dd = document.getElementById('notification-dropdown');
        if (dd) dd.style.display = 'none';
    });

    setInterval(fetchUnreadCount, 30000);
    fetchUnreadCount();
}

function fetchUnreadCount() {
    fetch('api/notifications.php?action=unread_count')
        .then(r => r.json())
        .then(data => {
            const badge = document.getElementById('notif-count');
            if (badge) {
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.style.display = 'inline';
                } else {
                    badge.style.display = 'none';
                }
            }
        })
        .catch(() => {});
}

function loadNotifications() {
    const dd = document.getElementById('notification-dropdown');
    if (!dd) return;

    const t = typeof translations !== 'undefined' ? (translations[currentLang] || translations.sw) : {};

    dd.innerHTML = '<div style="padding:15px;text-align:center;"><i class="fas fa-spinner fa-spin"></i> ' + (t.loading || 'Loading...') + '</div>';

    fetch('api/notifications.php?action=list')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.notifications.length > 0) {
                let html = '<div style="padding:10px 15px;border-bottom:1px solid var(--border-color);display:flex;justify-content:space-between;align-items:center;"><strong>' + (t.notification_bell || 'Notifications') + '</strong><button onclick="markAllRead()" class="btn btn-sm" style="font-size:0.75rem;">' + (t.mark_all_read || 'Mark All Read') + '</button></div>';
                data.notifications.forEach(n => {
                    const timeAgo = getTimeAgo(n.created_at);
                    html += `<div class="notification-item ${n.is_read ? '' : 'unread'}" style="padding:12px 15px;border-bottom:1px solid var(--border-color);cursor:pointer;${n.is_read ? '' : 'background:var(--bg-surface-alt);font-weight:500;'}" onclick="markRead(${n.id})">
                        <div style="font-size:0.9rem;">${n.message}</div>
                        <div style="font-size:0.75rem;color:var(--text-light);margin-top:4px;">${timeAgo}</div>
                    </div>`;
                });
                dd.innerHTML = html;
            } else {
                dd.innerHTML = '<div style="padding:30px;text-align:center;color:var(--text-light);"><i class="fas fa-bell-slash" style="font-size:2rem;margin-bottom:10px;display:block;"></i>' + (t.no_notifications || 'No notifications') + '</div>';
            }
        })
        .catch(() => {
            dd.innerHTML = '<div style="padding:30px;text-align:center;color:var(--text-light);">' + (t.error_loading || 'Error loading') + '</div>';
        });
}

function markRead(id) {
    fetch('api/notifications.php?action=mark_read', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id})
    }).then(() => {
        fetchUnreadCount();
        loadNotifications();
    }).catch(() => {});
}

function markAllRead() {
    fetch('api/notifications.php?action=mark_read', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({})
    }).then(() => {
        fetchUnreadCount();
        loadNotifications();
    }).catch(() => {});
}

function createStarRating(container, currentRating, onChange) {
    container.innerHTML = '';
    for (let i = 1; i <= 5; i++) {
        const star = document.createElement('i');
        star.className = `fas fa-star${i <= currentRating ? '' : '-o'}`;
        star.style.cssText = 'cursor:pointer;font-size:1.5rem;color:#f39c12;margin-right:4px;';
        star.dataset.value = i;
        star.addEventListener('click', () => {
            createStarRating(container, i, onChange);
            if (onChange) onChange(i);
        });
        star.addEventListener('mouseenter', () => {
            container.querySelectorAll('i').forEach((s, idx) => {
                s.className = idx < i ? 'fas fa-star' : 'fas fa-star-o';
                s.style.color = '#f39c12';
            });
        });
        star.addEventListener('mouseleave', () => {
            container.querySelectorAll('i').forEach((s, idx) => {
                s.className = idx < currentRating ? 'fas fa-star' : 'fas fa-star-o';
                s.style.color = '#f39c12';
            });
        });
        container.appendChild(star);
    }
}

function initMessaging() {
    const userData = localStorage.getItem('user');
    if (!userData) return;

    const authButtons = document.getElementById('auth-buttons');
    if (!authButtons) return;

    if (document.getElementById('msg-btn')) return;

    const msgContainer = document.createElement('div');
    msgContainer.className = 'msg-container';
    msgContainer.style.cssText = 'position:relative;display:inline-block;';

    const msgBtn = document.createElement('a');
    msgBtn.className = 'btn btn-sm btn-secondary';
    msgBtn.id = 'msg-btn';
    msgBtn.href = 'messages.html';
    msgBtn.innerHTML = '<i class="fas fa-comment"></i> <span id="msg-count" class="notification-badge" style="display:none;background:#e74c3c;color:white;border-radius:50%;padding:1px 5px;font-size:0.7rem;position:absolute;top:-5px;right:-5px;">0</span>';

    msgContainer.appendChild(msgBtn);
    authButtons.insertBefore(msgContainer, authButtons.firstChild);

    setInterval(fetchUnreadMessageCount, 30000);
    fetchUnreadMessageCount();
}

function fetchUnreadMessageCount() {
    fetch('api/messages.php?action=unread_count')
        .then(r => r.json())
        .then(data => {
            const badge = document.getElementById('msg-count');
            if (badge) {
                if (data.count > 0) {
                    badge.textContent = data.count;
                    badge.style.display = 'inline';
                } else {
                    badge.style.display = 'none';
                }
            }
        })
        .catch(() => {});
}

function getTimeAgo(dateStr) {
    const now = new Date();
    const date = new Date(dateStr);
    const seconds = Math.floor((now - date) / 1000);
    if (seconds < 60) return 'just now';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return minutes + 'm ago';
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return hours + 'h ago';
    const days = Math.floor(hours / 24);
    return days + 'd ago';
}

function loadSiteSettings() {
    fetch('api/settings.php')
        .then(r => r.json())
        .then(data => {
            if (data.success && data.settings) {
                window.siteSettings = data.settings;
                applySettingsToTranslations();
                const s = data.settings;
                if (s.address) {
                    const el = document.getElementById('footer-address');
                    if (el) el.textContent = s.address;
                }
                if (s.contact_phone) {
                    const el = document.getElementById('footer-phone');
                    if (el) el.innerHTML = '<i class="fas fa-phone"></i> ' + s.contact_phone;
                }
                if (s.contact_email) {
                    const el = document.getElementById('footer-email');
                    if (el) el.innerHTML = '<i class="fas fa-envelope"></i> ' + s.contact_email;
                }
                if (s.site_name) {
                    document.querySelectorAll('[data-i18n="site_name"]').forEach(el => {
                        el.textContent = s.site_name;
                    });
                    document.title = document.title.replace(/FUNDI TZ/g, s.site_name);
                }
                if (typeof setLanguage === 'function') {
                    setLanguage(currentLang);
                } else {
                    document.dispatchEvent(new CustomEvent('languageChanged', { detail: { lang: currentLang } }));
                }
            }
        })
        .catch(() => {});
}

function applySettingsToTranslations() {
    if (!window.siteSettings) return;
    const s = window.siteSettings;
    try {
        Object.keys(translations).forEach(lang => {
            if (s.site_name) translations[lang].site_name = s.site_name;
            if (s.site_desc) {
                translations[lang].footer_about = s.site_desc;
                translations[lang].hero_subtitle = s.site_desc;
            }
        });
    } catch (e) {
        console.warn('Unable to apply settings to translations:', e);
    }
}
