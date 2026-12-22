// Shared header navigation controller: toggles mobile menu & adapts links by auth role.
(function () {
    const api = window.FlipPlayAPI;

    function initMobileMenu() {
        const btn = document.getElementById('menu-btn');
        const menu = document.getElementById('menu');
        if (!btn || !menu) return;

        btn.addEventListener('click', () => {
            const open = menu.classList.toggle('hidden') === false;
            btn.setAttribute('aria-expanded', open);
        });

        menu.addEventListener('click', (e) => {
            if (e.target.closest('a')) {
                menu.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
            }
        });
    }

    function renderAuthNav() {
        const menu = document.getElementById('menu');
        if (!menu || !api) return;

        const nav = menu.closest('nav');
        const logoLink = nav ? nav.querySelector('a') : null;
        const currentPage = document.body.dataset.page || '';
        const token = api.getToken();
        const user = api.getUser();

        // Remove previously injected dynamic items
        menu.querySelectorAll('[data-auth-nav]').forEach((el) => el.remove());
        if (nav) nav.querySelectorAll('[data-auth-badge]').forEach((el) => el.remove());

        const addItem = (html) => {
            const li = document.createElement('li');
            li.setAttribute('data-auth-nav', 'true');
            li.innerHTML = html;
            menu.appendChild(li);
        };

        if (token && user) {
            // Show username & role badge on the left side next to the logo
            if (nav && logoLink) {
                const roleBadge = user.role === 'creator'
                    ? 'bg-button text-white'
                    : 'bg-card text-white';
                const badgeEl = document.createElement('div');
                badgeEl.setAttribute('data-auth-badge', 'true');
                badgeEl.className = 'flex items-center gap-2 mr-auto ml-3 md:ml-4 text-sm font-semibold text-white min-w-0';
                badgeEl.innerHTML = `
                    <span class="truncate max-w-[140px] sm:max-w-[200px]" title="${api.esc(user.name)}">${api.esc(user.name)}</span>
                    <span class="shrink-0 px-2 py-0.5 rounded-full text-xs uppercase tracking-wide ${roleBadge}">${api.esc(user.role)}</span>
                `;
                logoLink.insertAdjacentElement('afterend', badgeEl);
            }

            const dashCls = currentPage === 'dashboard' ? 'text-white underline underline-offset-4 font-bold' : 'text-white/95 font-semibold';
            addItem(
                `<a href="./dashboard.html" class="block py-2 md:py-0 transition-colors hover:text-white ${dashCls}">Dashboard</a>`
            );

            if (api.isCreator(user)) {
                const activeCls = currentPage === 'creator-studio' ? 'text-white underline underline-offset-4 font-bold' : 'text-yellow-100 font-semibold';
                addItem(
                    `<a href="./creator-studio.html" class="block py-2 md:py-0 transition-colors hover:text-white ${activeCls}">Creator Studio</a>`
                );
            }

            addItem(
                `<button type="button" id="nav-logout-btn" class="block py-2 md:py-0 font-semibold text-white/90 hover:text-white underline-offset-4 hover:underline cursor-pointer">
                    Logout
                </button>`
            );

            const logoutBtn = document.getElementById('nav-logout-btn');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', async () => {
                    api.setButtonLoading(logoutBtn, true, 'Logging out...');
                    await api.logout('./login.html');
                });
            }
        } else {
            const loginCls = currentPage === 'login' ? 'text-white underline underline-offset-4 font-bold' : 'text-blue-100';
            const registerCls = currentPage === 'register' ? 'text-white underline underline-offset-4 font-bold' : 'text-blue-100';

            addItem(
                `<a href="./login.html" class="block py-2 md:py-0 transition-colors hover:text-white ${loginCls}">Login</a>`
            );
            addItem(
                `<a href="./register.html" class="block py-2 md:py-0 transition-colors hover:text-white ${registerCls}">Sign Up</a>`
            );
        }
    }

    initMobileMenu();
    renderAuthNav();

    // Verify stored token against /api/me in background and update nav if changed
    if (api && api.getToken()) {
        api.syncUser().then(() => {
            renderAuthNav();
            document.dispatchEvent(new CustomEvent('flipplay:auth-synced', { detail: { user: api.getUser() } }));
        });
    }

    window.FlipPlayNav = { renderAuthNav };
})();
