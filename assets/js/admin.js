/**
 * Astha Grocery - Admin Panel UI Helpers (Alerts, Confirmations, Live Image Preview)
 */
(function () {
    'use strict';

    document.addEventListener('click', (event) => {
        const closeBtn = event.target.closest('.alert-close');
        if (closeBtn) {
            const alert = closeBtn.closest('.alert');
            if (alert) alert.remove();
        }

        const confirmBtn = event.target.closest('[data-confirm]');
        if (confirmBtn && !window.confirm(confirmBtn.getAttribute('data-confirm') || 'Confirm action?')) {
            event.preventDefault();
        }
    });

    // Live image upload & URL preview on admin/product-form.php
    const fileInput = document.getElementById('image_file');
    const urlInput = document.getElementById('image_url');
    if (fileInput || urlInput) {
        const host = (fileInput || urlInput).closest('.form-group');
        const preview = document.createElement('div');
        preview.className = 'admin-img-preview';
        preview.style.cssText = 'margin-top:0.65rem;display:none;align-items:center;gap:0.75rem;padding:0.6rem;border:1px solid #d7e4dc;border-radius:8px;background:#f8faf9;';
        const img = document.createElement('img');
        img.alt = 'Product preview';
        img.style.cssText = 'width:76px;height:76px;object-fit:cover;border-radius:8px;background:#fff;border:1px solid #e2e8f0;';
        const label = document.createElement('small');
        label.style.color = '#475569';
        preview.appendChild(img);
        preview.appendChild(label);
        if (host) host.appendChild(preview);

        const showUrl = (src, text) => {
            if (!src) {
                preview.style.display = 'none';
                return;
            }
            img.src = src;
            label.textContent = text;
            preview.style.display = 'flex';
        };

        if (fileInput) {
            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0];
                if (!file) {
                    preview.style.display = 'none';
                    return;
                }
                const kb = Math.round(file.size / 1024);
                const reader = new FileReader();
                reader.onload = (e) => showUrl(String(e.target.result || ''), `${file.name} (${kb} KB)`);
                reader.readAsDataURL(file);
            });
        }

        if (urlInput && urlInput.value.trim()) {
            const raw = urlInput.value.trim();
            showUrl(/^https?:\/\//i.test(raw) ? raw : '/' + raw.replace(/^\/+/, ''), 'Current image');
        }
        if (urlInput) {
            urlInput.addEventListener('blur', () => {
                if (fileInput && fileInput.files && fileInput.files.length > 0) return;
                const raw = urlInput.value.trim();
                showUrl(raw ? (/^https?:\/\//i.test(raw) ? raw : '/' + raw.replace(/^\/+/, '')) : '', 'URL preview');
            });
        }
    }
})();
