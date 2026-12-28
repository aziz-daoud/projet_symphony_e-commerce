import './stimulus_bootstrap.js';
import './styles/app.css';

document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('.menu-toggle');
    const nav = document.querySelector('.main-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const isOpen = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    const bagToggle = document.getElementById('bag-toggle');
    const bagDrawer = document.getElementById('bag-drawer');
    const bagBackdrop = document.getElementById('bag-backdrop');
    const bagClose = document.getElementById('bag-close');

    const openBag = () => {
        if (!bagDrawer || !bagBackdrop) return;
        bagDrawer.classList.add('open');
        bagDrawer.setAttribute('aria-hidden', 'false');
        bagBackdrop.hidden = false;
        bagToggle?.setAttribute('aria-expanded', 'true');
    };

    const closeBag = () => {
        if (!bagDrawer || !bagBackdrop) return;
        bagDrawer.classList.remove('open');
        bagDrawer.setAttribute('aria-hidden', 'true');
        bagBackdrop.hidden = true;
        bagToggle?.setAttribute('aria-expanded', 'false');
    };

    if (bagToggle && bagDrawer) {
        bagToggle.addEventListener('click', (e) => {
            e.preventDefault();
            openBag();
        });
        bagClose?.addEventListener('click', closeBag);
        bagBackdrop?.addEventListener('click', closeBag);
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && bagDrawer.classList.contains('open')) {
                closeBag();
            }
        });

        const params = new URLSearchParams(window.location.search);
        if (params.get('bag') === 'open') {
            openBag();
            params.delete('bag');
            const cleanUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
            window.history.replaceState({}, '', cleanUrl);
        }
    }
});
