import '@fontsource/fraunces/latin-400.css';
import '@fontsource/fraunces/latin-600.css';
import '@fontsource/nunito/latin-400.css';
import '@fontsource/nunito/latin-600.css';
import '@fontsource/nunito/latin-700.css';
import '@fontsource/nunito/latin-800.css';
import '../css/buku-resep.css';
import { PageFlip } from 'page-flip';

let pageFlipInstance = null;
let keydownHandler = null;

function initBukuResep() {
    const container = document.getElementById('bukuKanvas');
    if (!container) {
        return;
    }

    const pages = Array.from(container.querySelectorAll('.buku-halaman'));
    if (pages.length === 0) {
        return;
    }

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const prevBtn = document.getElementById('btnBukuPrev');
    const nextBtn = document.getElementById('btnBukuNext');
    const indicator = document.getElementById('bukuIndikator');

    container.classList.add('buku-js-aktif');

    // Tentukan halaman awal (jika rotasi baru, buka langsung ke "Hari Ini" kecuali mode rujukan)
    let startPage = 0;
    const startPageId = container.dataset.startPageId;
    if (startPageId && container.dataset.mode !== 'rujukan') {
        const foundIdx = pages.findIndex((el) => el.dataset.pageId === startPageId);
        if (foundIdx >= 0) {
            startPage = foundIdx;
        }
    }

    pageFlipInstance = new PageFlip(container, {
        width: 460,
        height: 620,
        size: 'stretch',
        minWidth: 280,
        maxWidth: 540,
        minHeight: 440,
        maxHeight: 740,
        maxShadowOpacity: prefersReducedMotion ? 0 : 0.35,
        drawShadow: !prefersReducedMotion,
        showPageCorners: !prefersReducedMotion,
        flippingTime: prefersReducedMotion ? 0 : 650,
        showCover: true,
        usePortrait: true,
        mobileScrollSupport: true,
        startPage,
    });

    pageFlipInstance.loadFromHTML(pages);

    const totalPages = pageFlipInstance.getPageCount();

    const updateUI = (currentIndex) => {
        const idx = typeof currentIndex === 'number'
            ? currentIndex
            : pageFlipInstance.getCurrentPageIndex();
        if (indicator) {
            indicator.textContent = `Halaman ${idx + 1} dari ${totalPages}`;
        }
        if (prevBtn) {
            prevBtn.disabled = idx <= 0;
        }
        if (nextBtn) {
            nextBtn.disabled = idx >= totalPages - 1;
        }
    };

    const goPrev = () => {
        if (!pageFlipInstance) return;
        if (prefersReducedMotion) {
            pageFlipInstance.turnToPrevPage();
            updateUI();
        } else {
            pageFlipInstance.flipPrev();
        }
    };

    const goNext = () => {
        if (!pageFlipInstance) return;
        if (prefersReducedMotion) {
            pageFlipInstance.turnToNextPage();
            updateUI();
        } else {
            pageFlipInstance.flipNext();
        }
    };

    const goToPage = (targetIdx) => {
        if (!pageFlipInstance) return;
        const clamped = Math.max(0, Math.min(totalPages - 1, targetIdx));
        if (prefersReducedMotion) {
            pageFlipInstance.turnToPage(clamped);
            updateUI(clamped);
        } else {
            pageFlipInstance.flip(clamped);
        }
    };

    pageFlipInstance.on('flip', (e) => {
        updateUI(e.data);
    });

    pageFlipInstance.on('init', (e) => {
        updateUI(e.data.page);
    });

    if (prevBtn) {
        prevBtn.addEventListener('click', goPrev);
    }
    if (nextBtn) {
        nextBtn.addEventListener('click', goNext);
    }

    // Lompat dari Daftar Isi
    container.addEventListener('click', (event) => {
        const btn = event.target.closest('[data-lompat-page-id]');
        if (!btn) return;
        const targetId = btn.dataset.lompatPageId;
        const targetIdx = pages.findIndex((el) => el.dataset.pageId === targetId);
        if (targetIdx >= 0) {
            goToPage(targetIdx);
        }
    });

    // Navigasi keyboard: Panah kiri/kanan, Home, End
    keydownHandler = (event) => {
        const tag = event.target?.tagName;
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
            return;
        }
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            goPrev();
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            goNext();
        } else if (event.key === 'Home') {
            event.preventDefault();
            goToPage(0);
        } else if (event.key === 'End') {
            event.preventDefault();
            goToPage(totalPages - 1);
        }
    };
    document.addEventListener('keydown', keydownHandler);

    updateUI(startPage);
}

function destroyBukuResep() {
    if (keydownHandler) {
        document.removeEventListener('keydown', keydownHandler);
        keydownHandler = null;
    }
    if (pageFlipInstance) {
        pageFlipInstance.destroy();
        pageFlipInstance = null;
    }
}

document.addEventListener('DOMContentLoaded', initBukuResep);
window.addEventListener('pagehide', destroyBukuResep);
window.addEventListener('beforeunload', destroyBukuResep);
