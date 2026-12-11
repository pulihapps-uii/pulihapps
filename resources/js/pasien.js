/* ==========================================================================
   PULIH v2.0 — Interaksi Ringan Portal Pasien (Vite Entry)
   ========================================================================== */

const FONT_KEY = 'pulih_v2_font_scale';

function applyFontScale(scale) {
    const chosen = scale === 'large' ? 'large' : 'normal';
    document.documentElement.setAttribute('data-font-scale', chosen);
    try {
        window.localStorage.setItem(FONT_KEY, chosen);
    } catch {
        // abaikan bila storage dibatasi
    }

    document.querySelectorAll('[data-set-font]').forEach((btn) => {
        const isMatch = btn.getAttribute('data-set-font') === chosen;
        btn.setAttribute('aria-pressed', isMatch ? 'true' : 'false');
    });
}

document.addEventListener('DOMContentLoaded', () => {
    let saved = 'normal';
    try {
        saved = window.localStorage.getItem(FONT_KEY) || 'normal';
    } catch {
        saved = 'normal';
    }
    applyFontScale(saved);

    document.querySelectorAll('[data-set-font]').forEach((btn) => {
        btn.addEventListener('click', () => {
            applyFontScale(btn.getAttribute('data-set-font'));
        });
    });

    document.querySelectorAll('[data-action="print"]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });

    const yearInput = document.getElementById('tgl-tahun');
    if (yearInput) {
        yearInput.addEventListener('input', () => {
            yearInput.value = yearInput.value.replace(/[^0-9]/g, '').slice(0, 4);
        });
    }

    // Drawer Navigasi Hamburger Mobile Pasien (Muncul dari Kanan)
    const menuBtn = document.getElementById('btn-pasien-menu');
    const drawer = document.getElementById('pasien-mobile-drawer');
    const closeBtn = document.getElementById('btn-pasien-drawer-close');
    const backdrop = document.getElementById('pasien-drawer-backdrop');

    if (menuBtn && drawer) {
        const setDrawerOpen = (open) => {
            drawer.classList.toggle('is-open', open);
            drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
            menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (backdrop) backdrop.hidden = !open;
            document.body.style.overflow = open ? 'hidden' : '';
        };

        menuBtn.addEventListener('click', () => {
            setDrawerOpen(!drawer.classList.contains('is-open'));
        });
        closeBtn?.addEventListener('click', () => setDrawerOpen(false));
        backdrop?.addEventListener('click', () => setDrawerOpen(false));
        window.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape' && drawer.classList.contains('is-open')) {
                setDrawerOpen(false);
                menuBtn.focus();
            }
        });
    }
});
