import { initMotion } from './motion';

document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const openBtn = document.getElementById('openSidebarBtn');
    const closeBtn = document.getElementById('closeSidebarBtn');

    const toggleSidebar = (open) => {
        if (!sidebar || !overlay) return;
        sidebar.classList.toggle('-translate-x-full', !open);
        overlay.classList.toggle('hidden', !open);
        document.body.classList.toggle('overflow-hidden', open);
        openBtn?.setAttribute('aria-expanded', String(open));
        if (!open && sidebar.contains(document.activeElement)) openBtn?.focus();
    };

    if (openBtn) openBtn.addEventListener('click', () => toggleSidebar(true));
    if (closeBtn) closeBtn.addEventListener('click', () => toggleSidebar(false));
    if (overlay) overlay.addEventListener('click', () => toggleSidebar(false));

    const userMenuBtn = document.getElementById('userMenuBtn');
    const userMenu = document.getElementById('userMenu');
    const setUserMenu = (open) => {
        userMenu.classList.toggle('hidden', !open);
        userMenuBtn.setAttribute('aria-expanded', String(open));
    };
    if (userMenuBtn && userMenu) {
        userMenuBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            setUserMenu(userMenu.classList.contains('hidden'));
        });
        userMenu.addEventListener('click', (e) => e.stopPropagation());
        document.addEventListener('click', () => setUserMenu(false));
    }

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (userMenu && !userMenu.classList.contains('hidden')) {
            setUserMenu(false);
            userMenuBtn.focus();
        }
        if (sidebar && overlay && !overlay.classList.contains('hidden')) toggleSidebar(false);
    });

    initMotion();
});
