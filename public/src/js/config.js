// Centralized FlipPlay frontend configuration.
// Uses same-origin '/api' because the frontend is served from flipplay-api/public.
window.FLIPPLAY_CONFIG = Object.assign(
    {
        API_BASE_URL: '/api',
    },
    window.FLIPPLAY_CONFIG || {}
);
