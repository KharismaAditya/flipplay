// Centralized API & Auth client for FlipPlay backend (JWT Bearer).
(function () {
    const TOKEN_KEY = 'flipplay_token';
    const USER_KEY = 'flipplay_user';

    function getBaseUrl() {
        const raw = (window.FLIPPLAY_CONFIG && window.FLIPPLAY_CONFIG.API_BASE_URL) || '/api';
        return raw.replace(/\/+$/, '');
    }

    function getToken() {
        try {
            return localStorage.getItem(TOKEN_KEY);
        } catch {
            return null;
        }
    }

    function getUser() {
        try {
            const raw = localStorage.getItem(USER_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch {
            return null;
        }
    }

    function setAuth(token, user) {
        if (token) localStorage.setItem(TOKEN_KEY, token);
        if (user) localStorage.setItem(USER_KEY, JSON.stringify(user));
    }

    function clearAuth() {
        localStorage.removeItem(TOKEN_KEY);
        localStorage.removeItem(USER_KEY);
    }

    function isCreator(user = getUser()) {
        return Boolean(user && user.role === 'creator');
    }

    function esc(str) {
        const d = document.createElement('div');
        d.textContent = str == null ? '' : String(str);
        return d.innerHTML;
    }

    function formatApiError(data, status) {
        const errors = data && typeof data.errors === 'object' ? data.errors : {};
        const firstFieldMsg = Object.values(errors).flat().find(Boolean);
        return firstFieldMsg || (data && data.message) || `Request failed with status ${status}.`;
    }

    async function apiFetch(path, options = {}) {
        const url = path.startsWith('http') ? path : `${getBaseUrl()}${path.startsWith('/') ? '' : '/'}${path}`;
        const headers = new Headers(options.headers || {});
        if (!headers.has('Accept')) headers.set('Accept', 'application/json');

        const token = getToken();
        if (token && !options.skipAuth) {
            headers.set('Authorization', `Bearer ${token}`);
        }

        const isFormData = options.body instanceof FormData;
        if (options.body && !isFormData && typeof options.body === 'object' && !headers.has('Content-Type')) {
            headers.set('Content-Type', 'application/json');
        }

        const body =
            options.body && !isFormData && typeof options.body === 'object'
                ? JSON.stringify(options.body)
                : options.body;

        let res;
        try {
            res = await fetch(url, {
                ...options,
                headers,
                body,
            });
        } catch {
            const err = new Error('Cannot connect to FlipPlay API. Make sure the backend server is running.');
            err.status = 0;
            err.errors = {};
            throw err;
        }

        const text = await res.text();
        let data = null;
        if (text) {
            try {
                data = JSON.parse(text);
            } catch {
                data = { message: text };
            }
        }

        if (!res.ok) {
            const err = new Error(formatApiError(data, res.status));
            err.status = res.status;
            err.data = data;
            err.errors = (data && data.errors) || {};
            throw err;
        }

        return data;
    }

    async function logout(redirectTo = './login.html') {
        const token = getToken();
        try {
            if (token) {
                await apiFetch('/logout', { method: 'POST' });
            }
        } catch {
            // Token may already be expired/revoked; still clear local storage.
        } finally {
            clearAuth();
            if (redirectTo) {
                window.location.href = redirectTo;
            }
        }
    }

    async function syncUser() {
        if (!getToken()) return null;
        try {
            const res = await apiFetch('/me');
            const user = res && (res.data || res);
            if (user && user.id) {
                setAuth(getToken(), user);
                return user;
            }
            return null;
        } catch (err) {
            if (err.status === 401) {
                clearAuth();
            }
            return null;
        }
    }

    function showFieldErrors(form, errors = {}) {
        form.querySelectorAll('[data-field-error]').forEach((el) => {
            el.textContent = '';
            el.classList.add('hidden');
        });
        Object.entries(errors).forEach(([field, messages]) => {
            const target = form.querySelector(`[data-field-error="${field}"]`);
            if (target) {
                target.textContent = Array.isArray(messages) ? messages[0] : String(messages);
                target.classList.remove('hidden');
            }
        });
    }

    function setButtonLoading(btn, loading, loadingText = 'Loading...') {
        if (!btn) return;
        if (loading) {
            if (!btn.dataset.originalText) btn.dataset.originalText = btn.textContent;
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');
            btn.textContent = loadingText;
        } else {
            btn.disabled = false;
            btn.classList.remove('opacity-70', 'cursor-not-allowed');
            if (btn.dataset.originalText) btn.textContent = btn.dataset.originalText;
        }
    }

    window.FlipPlayAPI = {
        getBaseUrl,
        getToken,
        getUser,
        setAuth,
        clearAuth,
        isCreator,
        esc,
        apiFetch,
        logout,
        syncUser,
        showFieldErrors,
        setButtonLoading,
    };
})();
