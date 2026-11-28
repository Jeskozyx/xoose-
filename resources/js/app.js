import { createClient } from '@supabase/supabase-js';
import { initLiveSync } from './live-sync';

// Inisialisasi Supabase Client murni dari meta config server (tanpa URL/key hardcoded)
const supabaseUrl = (document.querySelector('meta[name="supabase-url"]')?.getAttribute('content') || '').trim();
const supabaseKey = (document.querySelector('meta[name="supabase-key"]')?.getAttribute('content') || '').trim();

if (supabaseUrl && supabaseKey) {
    try {
        window.supabase = createClient(supabaseUrl, supabaseKey);
    } catch (err) {
        console.warn('Inisialisasi Supabase client dilewati:', err);
        window.supabase = null;
    }
} else {
    window.supabase = null;
}

const safeStorageGet = (key) => {
    try {
        return localStorage.getItem(key);
    } catch (_) {
        return null;
    }
};

const safeStorageSet = (key, value) => {
    try {
        localStorage.setItem(key, value);
    } catch (_) {
        // Abaikan jika penyimpanan dibatasi browser
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('app-sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const closeBtn = document.getElementById('sidebar-close-btn');
    const fallbackBtn = document.getElementById('shell-sidebar-fallback-btn');
    const mainEl = document.getElementById('main-content');

    // Aktifkan tombol fallback shell hanya untuk halaman tanpa tombol toggle sendiri di dalam <main>
    if (fallbackBtn && mainEl) {
        const hasPageToggle = Array.from(mainEl.querySelectorAll('[data-sidebar-toggle]'))
            .some((el) => el !== fallbackBtn);
        if (hasPageToggle) {
            fallbackBtn.remove();
        } else {
            fallbackBtn.classList.remove('hidden');
            fallbackBtn.classList.add('inline-flex');
            fallbackBtn.setAttribute('data-sidebar-reopen', '');
        }
    }

    const getToggleButtons = () => Array.from(document.querySelectorAll('[data-sidebar-toggle]'));
    const isDesktop = () => window.innerWidth >= 1024;
    let lastMobileTrigger = null;

    const getSidebarFocusables = () => {
        if (!sidebar) return [];
        return Array.from(
            sidebar.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')
        ).filter((el) => {
            const style = window.getComputedStyle(el);
            return style.display !== 'none' && style.visibility !== 'hidden' && el.offsetParent !== null;
        });
    };

    const syncAriaExpanded = (expanded) => {
        getToggleButtons().forEach((btn) => {
            btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        });
    };

    const isMobileSidebarOpen = () => {
        if (!sidebar || isDesktop()) return false;
        return !sidebar.classList.contains('-translate-x-full');
    };

    const applyDesktopState = (collapsed) => {
        if (!sidebar) return;
        sidebar.classList.toggle('sidebar-collapsed', collapsed);
        sidebar.classList.remove('-translate-x-full');
        if (overlay) overlay.classList.add('hidden');

        if (collapsed) {
            sidebar.setAttribute('inert', '');
            sidebar.setAttribute('aria-hidden', 'true');
            document.documentElement.dataset.sidebarCollapsed = 'true';
        } else {
            sidebar.removeAttribute('inert');
            sidebar.removeAttribute('aria-hidden');
            document.documentElement.dataset.sidebarCollapsed = 'false';
        }

        syncAriaExpanded(!collapsed);
    };

    const openMobileSidebar = (triggerEl = null) => {
        if (!sidebar || isDesktop()) return;
        lastMobileTrigger = triggerEl || document.activeElement;
        sidebar.classList.remove('sidebar-collapsed');
        sidebar.classList.remove('-translate-x-full');
        sidebar.removeAttribute('inert');
        sidebar.removeAttribute('aria-hidden');
        if (overlay) overlay.classList.remove('hidden');
        syncAriaExpanded(true);

        requestAnimationFrame(() => {
            if (closeBtn && closeBtn.offsetParent !== null) {
                closeBtn.focus();
            } else {
                const focusables = getSidebarFocusables();
                if (focusables[0]) focusables[0].focus();
            }
        });
    };

    const closeMobileSidebar = (restoreFocus = true) => {
        if (!sidebar || isDesktop()) return;
        const wasOpen = isMobileSidebarOpen();
        sidebar.classList.add('-translate-x-full');
        sidebar.setAttribute('inert', '');
        sidebar.setAttribute('aria-hidden', 'true');
        if (overlay) overlay.classList.add('hidden');
        syncAriaExpanded(false);

        if (restoreFocus && wasOpen && lastMobileTrigger && typeof lastMobileTrigger.focus === 'function') {
            lastMobileTrigger.focus();
            lastMobileTrigger = null;
        }
    };

    const syncViewportState = () => {
        if (!sidebar) return;
        if (isDesktop()) {
            const savedCollapsed = safeStorageGet('xoose_sidebar_collapsed') === 'true';
            applyDesktopState(savedCollapsed);
        } else {
            document.documentElement.dataset.sidebarCollapsed = 'false';
            sidebar.classList.remove('sidebar-collapsed');
            sidebar.classList.add('-translate-x-full');
            sidebar.setAttribute('inert', '');
            sidebar.setAttribute('aria-hidden', 'true');
            if (overlay) overlay.classList.add('hidden');
            syncAriaExpanded(false);
        }
    };

    const toggleSidebar = (triggerEl = null) => {
        if (!sidebar) return;
        if (isDesktop()) {
            const nextCollapsed = !sidebar.classList.contains('sidebar-collapsed');
            safeStorageSet('xoose_sidebar_collapsed', nextCollapsed ? 'true' : 'false');
            applyDesktopState(nextCollapsed);

            if (nextCollapsed) {
                const focusReopen = () => {
                    const reopenBtn = Array.from(document.querySelectorAll('[data-sidebar-toggle]'))
                        .find((el) => !sidebar.contains(el) && el.offsetParent !== null);
                    if (reopenBtn) {
                        reopenBtn.focus();
                    }
                };
                focusReopen();
                requestAnimationFrame(() => {
                    if (!document.activeElement || document.activeElement === document.body) {
                        focusReopen();
                    }
                });
            } else {
                const focusInside = () => {
                    const insideToggle = sidebar.querySelector('[data-sidebar-toggle]');
                    if (insideToggle && insideToggle.offsetParent !== null) {
                        insideToggle.focus();
                    }
                };
                focusInside();
                requestAnimationFrame(() => {
                    if (!document.activeElement || document.activeElement === document.body) {
                        focusInside();
                    }
                });
            }
        } else if (isMobileSidebarOpen()) {
            closeMobileSidebar(true);
        } else {
            openMobileSidebar(triggerEl);
        }
    };

    // Inisialisasi kondisi awal sidebar sesuai ukuran layar
    syncViewportState();

    getToggleButtons().forEach((btn) => {
        btn.addEventListener('click', () => toggleSidebar(btn));
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', () => closeMobileSidebar(true));
    }

    if (overlay) {
        overlay.addEventListener('click', () => closeMobileSidebar(true));
    }

    // Sinkronkan ulang saat ukuran layar berpindah melewati breakpoint desktop
    let wasDesktopViewport = isDesktop();
    window.addEventListener('resize', () => {
        const nowDesktop = isDesktop();
        if (nowDesktop !== wasDesktopViewport) {
            wasDesktopViewport = nowDesktop;
            syncViewportState();
        }
    });

    // Keyboard: Escape tutup drawer mobile, Tab focus trap di drawer mobile, Ctrl+B toggle sidebar
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && isMobileSidebarOpen()) {
            e.preventDefault();
            closeMobileSidebar(true);
            return;
        }

        if (e.key === 'Tab' && isMobileSidebarOpen()) {
            const focusables = getSidebarFocusables();
            if (focusables.length > 0) {
                const first = focusables[0];
                const last = focusables[focusables.length - 1];
                if (e.shiftKey && document.activeElement === first) {
                    e.preventDefault();
                    last.focus();
                } else if (!e.shiftKey && document.activeElement === last) {
                    e.preventDefault();
                    first.focus();
                }
            }
            return;
        }

        if ((e.metaKey || e.ctrlKey) && !e.altKey && !e.shiftKey && e.key.toLowerCase() === 'b') {
            const activeTag = (document.activeElement?.tagName || '').toLowerCase();
            if (document.activeElement?.isContentEditable || activeTag === 'textarea') {
                return;
            }
            e.preventDefault();
            toggleSidebar();
        }
    });

    // Grup collapsible pada sidebar (mis. Remote Manager) dengan state tersimpan
    const groups = document.querySelectorAll('.sidebar-group');
    groups.forEach((group) => {
        const toggle = group.querySelector('.sidebar-toggle');
        const panel = group.querySelector('.submenu-panel');
        const groupKey = group.dataset.group;
        if (!toggle || !panel) return;

        const hasActiveChild = group.dataset.activeGroup === 'true';
        const storageKey = groupKey ? `xoose_sidebar_group_${groupKey}` : null;
        const savedState = storageKey ? safeStorageGet(storageKey) : null;

        if (!hasActiveChild && savedState === 'collapsed') {
            group.classList.remove('is-expanded');
            panel.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle.addEventListener('click', () => {
            const isExpanded = group.classList.toggle('is-expanded');
            panel.classList.toggle('is-open', isExpanded);
            toggle.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
            if (storageKey) {
                safeStorageSet(storageKey, isExpanded ? 'expanded' : 'collapsed');
            }
        });
    });

    // Inisialisasi Xoose Live Sync (polling revisi ringan & pembaruan selektif)
    initLiveSync();
});
