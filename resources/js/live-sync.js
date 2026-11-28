/**
 * Xoose Live Sync Engine
 * Lightweight revision-polling & selective DOM patcher with form protection.
 */

const PAUSE_STORAGE_KEY = 'xoose_live_sync_paused';
const DEFAULT_INTERVAL_MS = 4000;
const MIN_INTERVAL_MS = 1000;
const MAX_BACKOFF_MS = 30000;

const STATUS_STYLES = {
    live: {
        pill: 'bg-[#ECF7F1] border-[#A7D9BF] text-[#0D5636]',
        dot: 'bg-[#127448]',
        label: null,
    },
    paused: {
        pill: 'bg-[#FEF7E6] border-[#E7C87E] text-[#8A4B08]',
        dot: 'bg-[#A65F0A]',
        label: 'Jeda',
    },
    offline: {
        pill: 'bg-[#FFF1F4] border-[#F2B6C6] text-[#B5143E]',
        dot: 'bg-[#B5143E]',
        label: 'Terputus',
    },
    expired: {
        pill: 'bg-[#FFF1F4] border-[#F2B6C6] text-[#B5143E]',
        dot: 'bg-[#B5143E]',
        label: 'Sesi berakhir',
    },
    forbidden: {
        pill: 'bg-[#FFF1F4] border-[#F2B6C6] text-[#B5143E]',
        dot: 'bg-[#B5143E]',
        label: 'Akses ditolak',
    },
    missing: {
        pill: 'bg-[#FFF1F4] border-[#F2B6C6] text-[#B5143E]',
        dot: 'bg-[#B5143E]',
        label: 'Data tidak tersedia',
    },
};

const ALL_STATUS_PILL_CLASSES = [
    'bg-[#ECF7F1]', 'border-[#A7D9BF]', 'text-[#0D5636]',
    'bg-[#FEF7E6]', 'border-[#E7C87E]', 'text-[#8A4B08]',
    'bg-[#FFF1F4]', 'border-[#F2B6C6]', 'text-[#B5143E]',
];

const ALL_STATUS_DOT_CLASSES = [
    'bg-[#127448]',
    'bg-[#A65F0A]',
    'bg-[#B5143E]',
];

const safeStorageGet = (key) => {
    try {
        return window.localStorage.getItem(key);
    } catch (_) {
        return null;
    }
};

const safeStorageSet = (key, value) => {
    try {
        window.localStorage.setItem(key, value);
    } catch (_) {
        // Ignore storage quota or privacy restrictions
    }
};

const escapeSelectorValue = (value) => {
    if (typeof window.CSS !== 'undefined' && typeof window.CSS.escape === 'function') {
        return window.CSS.escape(String(value));
    }
    return String(value).replace(/["\\]/g, '\\$&');
};

const formatSyncTime = (date = new Date()) => {
    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
};

const stripFlashClassFromHtml = (html) => {
    return String(html || '').replace(/\blive-sync-flash\b/g, '').replace(/\s{2,}/g, ' ').trim();
};

const parseJsonParams = (raw) => {
    if (!raw || typeof raw !== 'string') return {};
    try {
        const parsed = JSON.parse(raw);
        return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
    } catch (_) {
        return {};
    }
};

const isLoginPath = (urlString) => {
    try {
        const parsed = new URL(urlString, window.location.origin);
        return parsed.pathname === '/login' && window.location.pathname !== '/login';
    } catch (_) {
        return false;
    }
};

const triggerFlash = (el) => {
    if (!el) return;
    el.classList.remove('live-sync-flash');
    void el.offsetWidth;
    el.classList.add('live-sync-flash');

    const cleanup = () => {
        el.classList.remove('live-sync-flash');
    };
    el.addEventListener('animationend', cleanup, { once: true });
    window.setTimeout(cleanup, 1050);
};

const isUserEditingInside = (regionEl) => {
    const active = document.activeElement;
    if (active && regionEl.contains(active)) {
        const tag = (active.tagName || '').toUpperCase();
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || active.isContentEditable) {
            return true;
        }
    }
    return Boolean(regionEl.querySelector('[role="dialog"]:not(.hidden), dialog[open]'));
};

const findBannerInsertionTarget = () => {
    const main = document.getElementById('main-content');
    if (main) {
        const innerContainer = main.querySelector('.overflow-y-auto > div');
        if (innerContainer) return innerContainer;
        return main;
    }
    return document.body;
};

const showPoliteBanner = ({ kind = 'update', regionId = null, message, showReload = true }) => {
    if (kind === 'update') {
        const specificBanner = regionId
            ? document.querySelector(`[data-live-update-banner="${escapeSelectorValue(regionId)}"]`)
            : null;
        const existingBanner = specificBanner || document.querySelector('[data-live-update-banner]');

        if (existingBanner) {
            existingBanner.classList.remove('hidden');
            existingBanner.removeAttribute('hidden');
            existingBanner.setAttribute('aria-hidden', 'false');
            const msgEl = existingBanner.querySelector('[data-live-update-message]');
            if (msgEl && !msgEl.textContent.trim() && message) {
                msgEl.textContent = message;
            }
            return existingBanner;
        }
    }

    const bannerAttr = kind === 'missing' ? 'data-live-missing-banner' : 'data-live-update-banner';
    let banner = document.querySelector(`[${bannerAttr}]`);
    if (banner) {
        banner.classList.remove('hidden');
        banner.removeAttribute('hidden');
        return banner;
    }

    const isError = kind === 'missing';
    banner = document.createElement('div');
    banner.setAttribute(bannerAttr, regionId || 'auto');
    banner.setAttribute('role', isError ? 'alert' : 'status');
    banner.setAttribute('aria-live', isError ? 'assertive' : 'polite');
    banner.className = isError
        ? 'mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-2xl border border-[#F2B6C6] bg-[#FFF1F4] text-[#8F0F32] px-4 py-3.5 sm:px-5 shadow-[0_2px_10px_-4px_rgba(17,22,28,0.12)]'
        : 'mb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-2xl border border-[#A7D9BF] bg-[#ECF7F1] text-[#0D5636] px-4 py-3.5 sm:px-5 shadow-[0_2px_10px_-4px_rgba(17,22,28,0.12)]';

    const contentWrap = document.createElement('div');
    contentWrap.className = 'flex items-start gap-2.5 min-w-0';

    const dot = document.createElement('span');
    dot.className = `mt-1.5 w-2 h-2 rounded-full shrink-0 ${isError ? 'bg-[#B5143E]' : 'bg-[#127448]'}`;
    dot.setAttribute('aria-hidden', 'true');

    const textEl = document.createElement('p');
    textEl.setAttribute('data-live-update-message', '');
    textEl.className = 'text-[13px] font-medium leading-relaxed';
    textEl.textContent = message;

    contentWrap.appendChild(dot);
    contentWrap.appendChild(textEl);

    const actionsWrap = document.createElement('div');
    actionsWrap.className = 'flex items-center gap-2 shrink-0';

    if (showReload) {
        const reloadBtn = document.createElement('button');
        reloadBtn.type = 'button';
        reloadBtn.setAttribute('data-live-reload-btn', '');
        reloadBtn.className = 'inline-flex items-center justify-center gap-1.5 min-h-[44px] sm:min-h-[36px] px-4 rounded-xl bg-[#146C43] hover:bg-[#0E5636] active:bg-[#0A4229] text-white text-[13px] font-semibold transition-colors';
        reloadBtn.textContent = 'Muat Ulang';
        actionsWrap.appendChild(reloadBtn);
    }

    const dismissBtn = document.createElement('button');
    dismissBtn.type = 'button';
    dismissBtn.setAttribute('data-live-dismiss-btn', '');
    dismissBtn.className = 'inline-flex items-center justify-center min-h-[44px] sm:min-h-[36px] px-3 rounded-xl border border-[#7C8794] bg-white hover:bg-[#F6F8FA] active:bg-[#E8EDF2] text-[#11161C] text-[12.5px] font-semibold transition-colors';
    dismissBtn.textContent = 'Tutup';
    actionsWrap.appendChild(dismissBtn);

    banner.appendChild(contentWrap);
    banner.appendChild(actionsWrap);

    const target = findBannerInsertionTarget();
    target.insertBefore(banner, target.firstChild);
    return banner;
};

export function initLiveSync() {
    const root = document.querySelector('[data-live-sync]');

    if (!root) {
        window.XooseLiveSync = {
            refreshNow: async () => false,
            setPaused: () => {},
            isPaused: () => false,
        };
        return null;
    }

    const endpoint = (root.dataset.liveEndpoint || '').trim();
    const channel = (root.dataset.liveChannel || '').trim();
    if (!endpoint || !channel) {
        window.XooseLiveSync = {
            refreshNow: async () => false,
            setPaused: () => {},
            isPaused: () => false,
        };
        return null;
    }

    const params = parseJsonParams(root.dataset.liveParams || '');
    const parsedInterval = parseInt(root.dataset.liveInterval || String(DEFAULT_INTERVAL_MS), 10);
    const baseInterval = Number.isFinite(parsedInterval)
        ? Math.max(MIN_INTERVAL_MS, parsedInterval)
        : DEFAULT_INTERVAL_MS;

    let lastRevision = null;
    let lastMeta = {};
    let paused = safeStorageGet(PAUSE_STORAGE_KEY) === 'true';
    let stopped = false;
    let inFlight = false;
    let queuedManualRefresh = false;
    let timerId = null;
    let consecutiveErrors = 0;
    let currentStatus = paused ? 'paused' : 'live';
    let lastSyncTimeText = '';
    const deferredRegions = new Set();

    const setRefreshSpinning = (spinning) => {
        document.querySelectorAll('[data-live-refresh-btn]').forEach((btn) => {
            btn.setAttribute('aria-busy', spinning ? 'true' : 'false');
        });
        document.querySelectorAll('[data-live-refresh-icon]').forEach((icon) => {
            icon.classList.toggle('live-sync-spinning', spinning);
        });
    };

    const renderBadges = () => {
        const cfg = STATUS_STYLES[currentStatus] || STATUS_STYLES.live;

        document.querySelectorAll('[data-live-status-pill]').forEach((pill) => {
            pill.classList.remove(...ALL_STATUS_PILL_CLASSES);
            pill.classList.add(...cfg.pill.split(' '));
            pill.dataset.liveState = currentStatus;
        });

        document.querySelectorAll('[data-live-status-dot]').forEach((dot) => {
            dot.classList.remove(...ALL_STATUS_DOT_CLASSES);
            dot.classList.add(cfg.dot);
        });

        document.querySelectorAll('[data-live-status-label]').forEach((labelEl) => {
            if (!labelEl.dataset.liveDefaultLabel) {
                labelEl.dataset.liveDefaultLabel = labelEl.textContent.trim() || 'Live';
            }
            labelEl.textContent = cfg.label !== null ? cfg.label : labelEl.dataset.liveDefaultLabel;
        });

        if (lastSyncTimeText) {
            document.querySelectorAll('[data-live-status-time]').forEach((timeEl) => {
                timeEl.textContent = lastSyncTimeText;
            });
        }

        document.querySelectorAll('[data-live-toggle-btn]').forEach((btn) => {
            btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
            btn.setAttribute(
                'aria-label',
                paused ? 'Lanjutkan sinkronisasi langsung' : 'Jeda sinkronisasi langsung'
            );
            btn.setAttribute(
                'title',
                paused ? 'Lanjutkan pembaruan otomatis' : 'Jeda pembaruan otomatis'
            );

            btn.classList.toggle('border-[#146C43]', paused);
            btn.classList.toggle('bg-[#ECF7F1]', paused);
            btn.classList.toggle('text-[#0D5636]', paused);
            btn.classList.toggle('hover:bg-[#DCF0E5]', paused);

            btn.classList.toggle('border-[#7C8794]', !paused);
            btn.classList.toggle('bg-white', !paused);
            btn.classList.toggle('text-[#11161C]', !paused);
            btn.classList.toggle('hover:bg-[#F6F8FA]', !paused);

            const pauseIcon = btn.querySelector('[data-live-icon-pause]');
            const resumeIcon = btn.querySelector('[data-live-icon-resume]');
            const labelSpan = btn.querySelector('[data-live-toggle-label]');
            if (pauseIcon) pauseIcon.classList.toggle('hidden', paused);
            if (resumeIcon) resumeIcon.classList.toggle('hidden', !paused);
            if (labelSpan) labelSpan.textContent = paused ? 'Lanjut' : 'Jeda';
        });
    };

    const clearTimer = () => {
        if (timerId !== null) {
            window.clearTimeout(timerId);
            timerId = null;
        }
    };

    const scheduleNext = () => {
        clearTimer();
        if (paused || stopped || document.hidden) return;
        const delay = consecutiveErrors > 0
            ? Math.min(baseInterval * Math.pow(2, consecutiveErrors), MAX_BACKOFF_MS)
            : baseInterval;
        timerId = window.setTimeout(() => {
            tick({ manual: false });
        }, delay);
    };

    const stopWithStatus = (status, missingNotice = false) => {
        stopped = true;
        clearTimer();
        currentStatus = status;
        renderBadges();
        if (missingNotice) {
            showPoliteBanner({
                kind: 'missing',
                message: 'Data tidak lagi tersedia. Halaman ini mungkin telah dihapus dari sesi lain.',
                showReload: true,
            });
        }
    };

    const buildRevisionUrl = (includeSince = true) => {
        const url = new URL(endpoint, window.location.origin);
        url.searchParams.set('channel', channel);
        Object.entries(params).forEach(([key, value]) => {
            if (value !== null && value !== undefined && String(value) !== '') {
                url.searchParams.set(key, String(value));
            }
        });
        if (includeSince && lastRevision !== null) {
            url.searchParams.set('since', lastRevision);
        }
        return url.toString();
    };

    const syncRegions = async (revisionPayload, onlyRegionIds = null) => {
        const allRegions = Array.from(document.querySelectorAll('[data-live-region]'));
        const targetRegions = onlyRegionIds
            ? allRegions.filter((el) => onlyRegionIds.has(el.dataset.liveRegion))
            : allRegions;

        if (targetRegions.length === 0) {
            return { ok: true, patchedCount: 0 };
        }

        const response = await fetch(window.location.href, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'X-Xoose-Live-Sync': '1',
                'Accept': 'text/html,application/xhtml+xml',
            },
        });

        if (response.status === 401 || response.status === 419 || isLoginPath(response.url)) {
            stopWithStatus('expired');
            return { ok: false, patchedCount: 0 };
        }

        if (response.status === 403) {
            stopWithStatus('forbidden');
            return { ok: false, patchedCount: 0 };
        }

        if (response.status === 404) {
            stopWithStatus('missing', true);
            return { ok: false, patchedCount: 0 };
        }

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const html = await response.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');

        if (
            doc.querySelector('form[action*="/login"]') &&
            !document.querySelector('form[action*="/login"]')
        ) {
            stopWithStatus('expired');
            return { ok: false, patchedCount: 0 };
        }

        let patchedCount = 0;

        targetRegions.forEach((el) => {
            const regionId = el.dataset.liveRegion;
            if (!regionId) return;

            const freshEl = doc.querySelector(`[data-live-region="${escapeSelectorValue(regionId)}"]`);
            if (!freshEl) return;

            const mode = (el.dataset.liveMode || 'replace').toLowerCase();

            if (mode === 'notify') {
                const usesVersion = el.hasAttribute('data-live-version') || freshEl.hasAttribute('data-live-version');
                let changed = false;

                if (usesVersion) {
                    const currentVersion = el.dataset.liveVersion || '';
                    const freshVersion = freshEl.dataset.liveVersion || '';
                    changed = currentVersion !== freshVersion;
                } else {
                    const currentHtml = stripFlashClassFromHtml(el.innerHTML);
                    const freshHtml = stripFlashClassFromHtml(freshEl.innerHTML);
                    changed = currentHtml !== freshHtml || (currentHtml === '' && freshHtml === '');
                }

                if (changed) {
                    showPoliteBanner({
                        kind: 'update',
                        regionId,
                        message: 'Data pada halaman ini telah berubah di latar belakang. Muat ulang agar perubahan terbaru tampil tanpa menimpa suntingan Anda.',
                        showReload: true,
                    });
                }
                return;
            }

            // Replace mode: protect active inputs and open dialogs inside region
            if (isUserEditingInside(el)) {
                deferredRegions.add(regionId);
                return;
            }

            deferredRegions.delete(regionId);

            const prevHtml = stripFlashClassFromHtml(el.innerHTML);
            const nextHtml = stripFlashClassFromHtml(freshEl.innerHTML);
            if (prevHtml === nextHtml) {
                return;
            }

            // Snapshot item contents & horizontal scroll positions before patching
            const prevItems = new Map();
            el.querySelectorAll('[data-live-item]').forEach((item) => {
                const key = item.dataset.liveItem;
                if (key) {
                    prevItems.set(key, stripFlashClassFromHtml(item.innerHTML));
                }
            });

            const scrollSnapshots = Array.from(el.querySelectorAll('.overflow-x-auto')).map((node) => ({
                left: node.scrollLeft,
                top: node.scrollTop,
            }));

            el.innerHTML = freshEl.innerHTML;
            patchedCount++;

            if (scrollSnapshots.length > 0) {
                const freshScrollables = el.querySelectorAll('.overflow-x-auto');
                scrollSnapshots.forEach((snap, idx) => {
                    if (freshScrollables[idx]) {
                        freshScrollables[idx].scrollLeft = snap.left;
                        freshScrollables[idx].scrollTop = snap.top;
                    }
                });
            }

            const updatedItems = Array.from(el.querySelectorAll('[data-live-item]'));
            if (updatedItems.length > 0 && prevItems.size > 0) {
                const changedItems = updatedItems.filter((item) => {
                    const key = item.dataset.liveItem;
                    if (!key) return false;
                    return !prevItems.has(key) || prevItems.get(key) !== stripFlashClassFromHtml(item.innerHTML);
                });

                if (changedItems.length > 0) {
                    changedItems.forEach((item) => triggerFlash(item));
                } else {
                    triggerFlash(el);
                }
            } else {
                triggerFlash(el);
            }
        });

        window.dispatchEvent(new CustomEvent('xoose:live-updated', {
            detail: {
                channel,
                revision: lastRevision,
                patchedCount,
                meta: revisionPayload?.meta || lastMeta || {},
            },
        }));

        return { ok: true, patchedCount };
    };

    const tick = async ({ manual = false } = {}) => {
        if (stopped && !manual) return false;
        if (paused && !manual) return false;
        if (document.hidden && !manual) return false;

        if (inFlight) {
            if (manual) {
                queuedManualRefresh = true;
            }
            return false;
        }

        clearTimer();
        inFlight = true;
        if (manual) {
            setRefreshSpinning(true);
        }

        try {
            const isBaselineFetch = lastRevision === null;
            const url = buildRevisionUrl(!isBaselineFetch);
            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-Xoose-Live-Sync': '1',
                },
            });

            if (response.status === 401 || response.status === 419 || isLoginPath(response.url)) {
                stopWithStatus('expired');
                return false;
            }

            if (response.status === 403) {
                stopWithStatus('forbidden');
                return false;
            }

            if (response.status === 404) {
                stopWithStatus('missing', true);
                return false;
            }

            if (response.status === 422) {
                stopWithStatus('offline');
                return false;
            }

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const contentType = (response.headers.get('content-type') || '').toLowerCase();
            if (!contentType.includes('application/json')) {
                stopWithStatus('expired');
                return false;
            }

            const data = await response.json();
            if (!data || typeof data !== 'object' || typeof data.revision !== 'string') {
                throw new Error('Invalid revision payload');
            }

            stopped = false;
            consecutiveErrors = 0;
            lastSyncTimeText = formatSyncTime(new Date());
            currentStatus = paused ? 'paused' : 'live';

            if (isBaselineFetch) {
                lastRevision = data.revision;
                lastMeta = data.meta || {};
                renderBadges();

                // If user manually clicked Refresh while paused before baseline existed, sync DOM too
                if (manual) {
                    window.dispatchEvent(new CustomEvent('xoose:live-revision', { detail: data }));
                    await syncRegions(data);
                }
                return true;
            }

            renderBadges();

            if (data.changed === true || data.revision !== lastRevision) {
                lastRevision = data.revision;
                lastMeta = data.meta || {};
                window.dispatchEvent(new CustomEvent('xoose:live-revision', { detail: data }));
                await syncRegions(data);
            } else if (deferredRegions.size > 0) {
                await syncRegions(data, new Set(deferredRegions));
            }

            return true;
        } catch (_) {
            consecutiveErrors += 1;
            if (!stopped) {
                currentStatus = paused ? 'paused' : 'offline';
                renderBadges();
            }
            return false;
        } finally {
            inFlight = false;
            if (manual) {
                setRefreshSpinning(false);
            }
            if (queuedManualRefresh) {
                queuedManualRefresh = false;
                window.setTimeout(() => tick({ manual: true }), 50);
            } else {
                scheduleNext();
            }
        }
    };

    const setPaused = (nextPaused) => {
        paused = Boolean(nextPaused);
        safeStorageSet(PAUSE_STORAGE_KEY, paused ? 'true' : 'false');

        if (paused) {
            clearTimer();
            if (!stopped) {
                currentStatus = 'paused';
            }
            renderBadges();
            return;
        }

        if (!stopped) {
            currentStatus = 'live';
            consecutiveErrors = 0;
            renderBadges();
            tick({ manual: false });
        } else {
            renderBadges();
        }
    };

    // Delegated button controls (works even if badge/banner is rendered multiple times)
    document.addEventListener('click', (event) => {
        const toggleBtn = event.target.closest('[data-live-toggle-btn]');
        if (toggleBtn) {
            event.preventDefault();
            setPaused(!paused);
            return;
        }

        const refreshBtn = event.target.closest('[data-live-refresh-btn]');
        if (refreshBtn) {
            event.preventDefault();
            tick({ manual: true });
            return;
        }

        const reloadBtn = event.target.closest('[data-live-reload-btn]');
        if (reloadBtn) {
            event.preventDefault();
            reloadBtn.disabled = true;
            reloadBtn.textContent = 'Memuat ulang...';
            window.location.reload();
            return;
        }

        const dismissBtn = event.target.closest('[data-live-dismiss-btn]');
        if (dismissBtn) {
            event.preventDefault();
            const banner = dismissBtn.closest('[data-live-update-banner], [data-live-missing-banner]');
            if (banner) {
                banner.classList.add('hidden');
                banner.setAttribute('aria-hidden', 'true');
            }
        }
    });

    // Retry any deferred region patch once focus leaves the active form field inside it
    document.addEventListener('focusout', () => {
        if (deferredRegions.size === 0 || inFlight || stopped) return;
        window.setTimeout(() => {
            if (deferredRegions.size === 0 || inFlight || stopped) return;
            const readyIds = new Set();
            deferredRegions.forEach((regionId) => {
                const el = document.querySelector(`[data-live-region="${escapeSelectorValue(regionId)}"]`);
                if (el && !el.contains(document.activeElement) && !isUserEditingInside(el)) {
                    readyIds.add(regionId);
                }
            });
            if (readyIds.size > 0) {
                syncRegions({ revision: lastRevision, meta: lastMeta }, readyIds).catch(() => {});
            }
        }, 150);
    });

    // Auto-pause when tab is hidden; immediate catch-up when visible again
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            clearTimer();
        } else if (!paused && !stopped) {
            tick({ manual: false });
        }
    });

    window.addEventListener('pagehide', clearTimer);

    const api = {
        refreshNow: () => tick({ manual: true }),
        setPaused,
        isPaused: () => paused,
    };

    window.XooseLiveSync = api;

    renderBadges();
    if (!paused && !document.hidden) {
        tick({ manual: false });
    }

    return api;
}
