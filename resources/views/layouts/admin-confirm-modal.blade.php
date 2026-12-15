<div class="checkout-confirm-modal" id="admin-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="admin-confirm-title" hidden>
    <div class="checkout-confirm-backdrop" data-admin-confirm-close></div>
    <div class="checkout-confirm-dialog">
        <div class="checkout-confirm-icon is-danger" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6h12ZM10 11v6M14 11v6"/></svg>
        </div>
        <span class="checkout-confirm-eyebrow" data-admin-confirm-eyebrow>CONFIRM DELETE</span>
        <h2 id="admin-confirm-title" data-admin-confirm-title>Delete listing?</h2>
        <p class="checkout-confirm-copy">
            You are about to remove <strong data-admin-confirm-item>this item</strong>. This action cannot be undone.
        </p>
        <div class="checkout-confirm-actions">
            <button class="checkout-confirm-cancel" type="button" data-admin-confirm-close>Cancel</button>
            <button class="checkout-confirm-submit is-danger" type="button" data-admin-confirm-submit>Yes, Delete</button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('admin-confirm-modal');
        if (!modal) {
            return;
        }

        const eyebrowEl = modal.querySelector('[data-admin-confirm-eyebrow]');
        const titleEl = modal.querySelector('[data-admin-confirm-title]');
        const itemEl = modal.querySelector('[data-admin-confirm-item]');
        const submitBtn = modal.querySelector('[data-admin-confirm-submit]');
        const cancelBtn = modal.querySelector('.checkout-confirm-cancel');
        let activeForm = null;

        function closeModal() {
            modal.hidden = true;
            document.body.style.overflow = '';
            activeForm = null;
        }

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-admin-confirm-form')) {
                return;
            }
            if (form.dataset.adminConfirmed === 'true') {
                return;
            }

            event.preventDefault();
            activeForm = form;
            if (eyebrowEl) {
                eyebrowEl.textContent = form.dataset.confirmEyebrow || 'CONFIRM DELETE';
            }
            if (titleEl) {
                titleEl.textContent = form.dataset.confirmTitle || 'Delete listing?';
            }
            if (itemEl) {
                itemEl.textContent = form.dataset.confirmItem || 'this item';
            }
            if (submitBtn) {
                submitBtn.textContent = form.dataset.confirmAction || 'Yes, Delete';
                submitBtn.disabled = false;
            }

            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            if (cancelBtn) {
                cancelBtn.focus();
            }
        });

        if (submitBtn) {
            submitBtn.addEventListener('click', function () {
                if (!activeForm) {
                    closeModal();
                    return;
                }
                submitBtn.disabled = true;
                activeForm.dataset.adminConfirmed = 'true';
                activeForm.submit();
            });
        }

        modal.querySelectorAll('[data-admin-confirm-close]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.hidden) {
                closeModal();
            }
        });
    });
</script>
