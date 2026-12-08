import { PageFlip } from 'page-flip';
import '../css/resep-buku.css';

function initShoppingPersistence() {
    const checkboxes = document.querySelectorAll('.shop-check[data-shop-key]');
    checkboxes.forEach((cb) => {
        const key = `suapsehat_shop:${cb.dataset.shopKey}`;
        try {
            if (localStorage.getItem(key) === '1') {
                cb.checked = true;
            }
            cb.addEventListener('change', () => {
                if (cb.checked) {
                    localStorage.setItem(key, '1');
                } else {
                    localStorage.removeItem(key);
                }
            });
        } catch {
            // Abaikan jika localStorage diblokir browser
        }
    });
}

function initBudgetPeriodSync() {
    const select = document.getElementById('budgetPeriodeSelect');
    const input = document.getElementById('bd');
    if (!select || !input) {
        return;
    }

    let lastPeriode = select.value;
    select.addEventListener('change', () => {
        const current = parseFloat(input.value || '0');
        if (Number.isFinite(current) && current > 0) {
            if (lastPeriode === 'harian' && select.value === 'mingguan') {
                input.value = String(Math.round(current * 7));
            } else if (lastPeriode === 'mingguan' && select.value === 'harian') {
                input.value = String(Math.round(current / 7));
            }
        }
        lastPeriode = select.value;
    });
}

function initResepBook() {
    initShoppingPersistence();
    initBudgetPeriodSync();

    const container = document.getElementById('recipeBookContainer');
    const bookEl = document.getElementById('resepFlipBook');
    if (!container || !bookEl) {
        return;
    }

    const pages = Array.from(bookEl.querySelectorAll('.stf-page'));
    if (pages.length === 0) {
        return;
    }

    const prevBtn = document.getElementById('btnBukuPrev');
    const nextBtn = document.getElementById('btnBukuNext');
    const indicator = document.getElementById('resepPageIndicator');
    const tabs = Array.from(document.querySelectorAll('[data-page-tab]'));
    const toggleAllBtn = document.getElementById('btnToggleAll');

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isMobile = () => window.innerWidth < 768;

    let pageFlip = null;
    let showAllPages = false;
    let currentBookPage = 0;

    const updateUI = (pageIndex) => {
        const total = pages.length;
        const current = Math.max(0, Math.min(pageIndex, total - 1));
        currentBookPage = current;

        if (indicator) {
            indicator.textContent = `Halaman ${current + 1} dari ${total}`;
        }
        if (prevBtn) {
            prevBtn.disabled = current <= 0;
        }
        if (nextBtn) {
            nextBtn.disabled = current >= total - 1;
        }

        const activePage = pages[current];
        const activeTabIdx = activePage?.dataset.menuTab;
        tabs.forEach((tab) => {
            tab.classList.toggle('active', tab.dataset.pageTab === activeTabIdx);
        });
    };

    const mountPageFlip = () => {
        if (pageFlip) {
            pageFlip.destroy();
            pageFlip = null;
        }

        container.classList.remove('no-js', 'book-all-mode');
        const width = isMobile() ? Math.min(440, Math.max(280, container.clientWidth - 16)) : 440;
        const height = isMobile() ? 560 : 580;

        pageFlip = new PageFlip(bookEl, {
            width,
            height,
            size: 'stretch',
            minWidth: 280,
            maxWidth: 480,
            minHeight: 460,
            maxHeight: 680,
            showCover: false,
            usePortrait: isMobile(),
            mobileScrollSupport: true,
            flippingTime: prefersReducedMotion ? 0 : 750,
            drawShadow: true,
            maxShadowOpacity: 0.45,
            showPageCorners: true,
            useMouseEvents: true,
            swipeDistance: 30,
        });

        pageFlip.loadFromHTML(pages);

        pageFlip.on('flip', (e) => {
            updateUI(e.data);
        });

        let startPage = 0;
        try {
            const saved = sessionStorage.getItem('suapsehat_book_page');
            if (saved !== null) {
                const parsed = parseInt(saved, 10);
                if (Number.isFinite(parsed) && parsed >= 0 && parsed < pages.length) {
                    startPage = parsed;
                }
                sessionStorage.removeItem('suapsehat_book_page');
            }
        } catch {
            // Abaikan
        }

        if (startPage > 0) {
            pageFlip.flip(startPage);
        } else {
            updateUI(0);
        }
    };

    bookEl.querySelectorAll('form').forEach((f) => {
        f.addEventListener('submit', () => {
            try {
                sessionStorage.setItem('suapsehat_book_page', String(currentBookPage));
            } catch {
                // Abaikan
            }
        });
    });

    window.copyShoppingList = async (cardSelector, headingText) => {
        const card = document.querySelector(cardSelector);
        if (!card) return;
        const rows = Array.from(card.querySelectorAll('.shop-row'));
        const lines = [headingText];
        rows.forEach((row) => {
            const cb = row.querySelector('.shop-check');
            const titleEl = row.querySelector('.shop-row-title');
            const priceEl = row.querySelector('.shop-price');
            const mark = cb?.checked ? '[x]' : '[ ]';
            const text = (titleEl?.innerText || '').replace(/\s+/g, ' ').trim();
            const price = (priceEl?.innerText || '').trim();
            lines.push(`${mark} ${text} (${price})`);
        });
        try {
            await navigator.clipboard.writeText(lines.join('\n'));
            if (typeof window.toast === 'function') {
                window.toast('Daftar belanja disalin ke clipboard!');
            }
        } catch {
            if (typeof window.toast === 'function') {
                window.toast('Gagal menyalin otomatis. Silakan salin manual.');
            }
        }
    };

    window.resetShoppingList = (cardSelector) => {
        const card = document.querySelector(cardSelector);
        if (!card) return;
        card.querySelectorAll('.shop-check[data-shop-key]').forEach((cb) => {
            cb.checked = false;
            try {
                localStorage.removeItem(`suapsehat_shop:${cb.dataset.shopKey}`);
            } catch {
                // Abaikan
            }
        });
        if (typeof window.toast === 'function') {
            window.toast('Centangan daftar belanja direset.');
        }
    };

    window.openBookPage = (menuIdx) => {
        if (showAllPages && toggleAllBtn) {
            window.toggleAllBookPages();
        }
        const targetIdx = pages.findIndex((p) => p.dataset.menuTab === String(menuIdx));
        if (targetIdx !== -1 && pageFlip) {
            pageFlip.flip(targetIdx);
        }
    };

    window.toggleAllBookPages = () => {
        showAllPages = !showAllPages;
        container.classList.toggle('book-all-mode', showAllPages);
        if (toggleAllBtn) {
            toggleAllBtn.textContent = showAllPages ? 'Tampilan 1 Halaman Buku' : 'Lihat Semua Halaman';
        }

        if (showAllPages) {
            if (pageFlip) {
                pageFlip.destroy();
                pageFlip = null;
            }
            pages.forEach((p) => {
                p.style.display = '';
            });
        } else {
            mountPageFlip();
        }
    };

    prevBtn?.addEventListener('click', () => pageFlip?.flipPrev());
    nextBtn?.addEventListener('click', () => pageFlip?.flipNext());

    container.addEventListener('keydown', (e) => {
        if (showAllPages || !pageFlip) {
            return;
        }
        if (e.key === 'ArrowRight') {
            e.preventDefault();
            pageFlip.flipNext();
        } else if (e.key === 'ArrowLeft') {
            e.preventDefault();
            pageFlip.flipPrev();
        } else if (e.key === 'Home') {
            e.preventDefault();
            pageFlip.flip(0);
        } else if (e.key === 'End') {
            e.preventDefault();
            pageFlip.flip(pages.length - 1);
        }
    });

    mountPageFlip();

    const container7 = document.getElementById('recipe7BookContainer');
    const book7El = document.getElementById('resep7HariFlipBook');
    const prev7Btn = document.getElementById('btn7Prev');
    const next7Btn = document.getElementById('btn7Next');
    const indicator7 = document.getElementById('resep7PageIndicator');
    const dayTabs = Array.from(document.querySelectorAll('[data-day-tab]'));
    let pageFlip7 = null;

    const update7UI = (pageIndex, total7) => {
        const current = Math.max(0, Math.min(pageIndex, total7 - 1));
        if (indicator7) {
            indicator7.textContent = `Halaman ${current + 1} dari ${total7}`;
        }
        if (prev7Btn) {
            prev7Btn.disabled = current <= 0;
        }
        if (next7Btn) {
            next7Btn.disabled = current >= total7 - 1;
        }
        dayTabs.forEach((tab) => {
            tab.classList.toggle('active', Number(tab.dataset.dayTab) === current);
        });
    };

    window.mount7HariBook = () => {
        if (!book7El || pageFlip7) {
            return;
        }
        const pages7 = Array.from(book7El.querySelectorAll('.stf-page'));
        if (pages7.length === 0) {
            return;
        }
        container7?.classList.remove('no-js');
        const parentW = book7El.parentElement?.clientWidth || 880;
        const width = isMobile() ? Math.min(440, Math.max(280, parentW - 16)) : 440;
        const height = isMobile() ? 560 : 580;
        pageFlip7 = new PageFlip(book7El, {
            width,
            height,
            size: 'stretch',
            minWidth: 280,
            maxWidth: 480,
            minHeight: 460,
            maxHeight: 680,
            showCover: false,
            usePortrait: isMobile(),
            mobileScrollSupport: true,
            flippingTime: prefersReducedMotion ? 0 : 750,
            drawShadow: true,
            maxShadowOpacity: 0.45,
            showPageCorners: true,
            useMouseEvents: true,
            swipeDistance: 30,
        });
        pageFlip7.loadFromHTML(pages7);
        pageFlip7.on('flip', (e) => update7UI(e.data, pages7.length));
        update7UI(0, pages7.length);

        prev7Btn?.addEventListener('click', () => pageFlip7?.flipPrev());
        next7Btn?.addEventListener('click', () => pageFlip7?.flipNext());
        dayTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const idx = Number(tab.dataset.dayTab);
                if (Number.isFinite(idx)) {
                    pageFlip7?.flip(idx);
                }
            });
        });
    };

    window.addEventListener('pagehide', () => {
        pageFlip?.destroy();
        pageFlip7?.destroy();
    });
}

document.addEventListener('DOMContentLoaded', initResepBook);
