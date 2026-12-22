// Shared media detail popup (<dialog>) for Catalog and Dashboard cards.
(function () {
    const api = window.FlipPlayAPI;
    const STYLE_ID = 'fp-modal-style';
    let dialog = null;

    function ensureStyle() {
        if (document.getElementById(STYLE_ID)) return;
        const s = document.createElement('style');
        s.id = STYLE_ID;
        s.textContent = `
            .fp-dialog {
                padding: 0; border: 0; border-radius: 20px; width: min(92vw, 760px);
                max-height: 88vh; overflow: hidden; background: #fff; color: #1f2937;
                box-shadow: 0 25px 50px -12px rgba(0,0,0,.35); margin: auto;
            }
            .fp-dialog::backdrop { background: rgba(17,24,39,.65); backdrop-filter: blur(3px); }
            .fp-dialog-body { display: flex; flex-direction: column; max-height: 88vh; overflow-y: auto; }
            .fp-dialog-media { background: #f3f4f6; flex-shrink: 0; }
            .fp-dialog-media img { width: 100%; height: 260px; object-fit: cover; display: block; }
            .fp-dialog-info { padding: 1.5rem; display: flex; flex-direction: column; gap: .75rem; flex: 1; min-width: 0; }
            .fp-dialog-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 1rem; }
            .fp-dialog-title { font-size: 1.5rem; font-weight: 700; line-height: 1.25; color: #1f2937; margin: 0; }
            .fp-dialog-close {
                border: 0; background: #f3f4f6; color: #374151; width: 36px; height: 36px;
                border-radius: 9999px; font-size: 1.25rem; line-height: 1; cursor: pointer; flex-shrink: 0;
            }
            .fp-dialog-close:hover { background: #e5e7eb; }
            .fp-dialog-meta { font-size: .875rem; font-weight: 700; text-transform: uppercase; color: var(--color-header, #F2765E); margin: 0; }
            .fp-dialog-desc { font-size: .975rem; line-height: 1.65; color: #374151; white-space: pre-line; margin: 0; }
            .fp-dialog-actions { margin-top: auto; padding-top: .75rem; display: flex; flex-wrap: wrap; gap: .75rem; align-items: center; }
            @media (min-width: 640px) {
                .fp-dialog-body { flex-direction: row; }
                .fp-dialog-media { width: 42%; }
                .fp-dialog-media img { height: 100%; min-height: 360px; max-height: 88vh; }
                .fp-dialog-info { overflow-y: auto; max-height: 88vh; }
            }
        `;
        document.head.appendChild(s);
    }

    function ensureDialog() {
        if (dialog) return dialog;
        ensureStyle();
        dialog = document.createElement('dialog');
        dialog.className = 'fp-dialog';
        dialog.setAttribute('aria-labelledby', 'fp-modal-title');
        dialog.addEventListener('click', (e) => {
            if (e.target === dialog || e.target.closest('[data-fp-close]')) dialog.close();
        });
        document.body.appendChild(dialog);
        return dialog;
    }

    function open(item, action) {
        if (!item) return;
        const d = ensureDialog();
        const imgSrc = item.thumbnail_url || '/icons/logo.webp';
        const desc = item.description
            ? `<p class="fp-dialog-desc">${api.esc(item.description)}</p>`
            : `<p class="fp-dialog-desc" style="font-style:italic;color:#6b7280;">No description available.</p>`;

        d.innerHTML = `
            <div class="fp-dialog-body">
                <div class="fp-dialog-media">
                    <img src="${api.esc(imgSrc)}"
                         alt="Cover of ${api.esc(item.title)}"
                         onerror="this.onerror=null;this.src='/icons/logo.webp';">
                </div>
                <div class="fp-dialog-info">
                    <div class="fp-dialog-head">
                        <h2 id="fp-modal-title" class="fp-dialog-title">${api.esc(item.title)}</h2>
                        <button type="button" class="fp-dialog-close" data-fp-close aria-label="Close">&times;</button>
                    </div>
                    <p class="fp-dialog-meta">${api.esc(item.type)} &middot; ${api.esc(item.genre)}</p>
                    ${desc}
                    <div class="fp-dialog-actions" data-fp-actions></div>
                </div>
            </div>
        `;

        if (action) {
            const wrap = d.querySelector('[data-fp-actions]');
            const el = document.createElement(action.href ? 'a' : 'button');
            if (action.href) {
                el.href = action.href;
            } else {
                el.type = 'button';
                el.addEventListener('click', () => action.onClick && action.onClick(el, d));
            }
            el.className = action.className || 'px-4 py-2 rounded-xl text-sm font-bold text-white bg-card hover:brightness-110 cursor-pointer';
            el.textContent = action.label;
            wrap.appendChild(el);
        }

        if (!d.open) d.showModal();
    }

    function close() {
        if (dialog && dialog.open) dialog.close();
    }

    window.FlipPlayModal = { open, close };
})();
