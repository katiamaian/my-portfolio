<div class="checkout-confirm-modal" id="checkout-confirm-modal" role="dialog" aria-modal="true" aria-labelledby="checkout-confirm-title" hidden>
    <div class="checkout-confirm-backdrop" data-checkout-close></div>
    <div class="checkout-confirm-dialog">
        <div class="checkout-confirm-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
        </div>
        <span class="checkout-confirm-eyebrow">CONFIRM CHECK-OUT</span>
        <h2 id="checkout-confirm-title">Check out now?</h2>
        <p class="checkout-confirm-copy">
            You are checking out of <strong data-checkout-item-name>this booking</strong>. This marks your stay as completed and cannot be undone.
        </p>
        <div class="checkout-confirm-actions">
            <button class="checkout-confirm-cancel" type="button" data-checkout-close>Cancel</button>
            <button class="checkout-confirm-submit" type="button" data-checkout-confirm>Yes, Check Out</button>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('checkout-confirm-modal');
        if (!modal) {
            return;
        }

        const itemLabel = modal.querySelector('[data-checkout-item-name]');
        const confirmBtn = modal.querySelector('[data-checkout-confirm]');
        const cancelBtn = modal.querySelector('.checkout-confirm-cancel');
        let activeForm = null;

        function closeModal() {
            modal.hidden = true;
            document.body.style.overflow = '';
            activeForm = null;
        }

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-checkout-form')) {
                return;
            }
            if (form.dataset.checkoutConfirmed === 'true') {
                return;
            }

            event.preventDefault();
            activeForm = form;
            if (itemLabel) {
                itemLabel.textContent = form.dataset.checkoutItem || 'this booking';
            }
            modal.hidden = false;
            document.body.style.overflow = 'hidden';
            if (cancelBtn) {
                cancelBtn.focus();
            }
        });

        if (confirmBtn) {
            confirmBtn.addEventListener('click', function () {
                if (!activeForm) {
                    closeModal();
                    return;
                }
                confirmBtn.disabled = true;
                activeForm.dataset.checkoutConfirmed = 'true';
                activeForm.submit();
            });
        }

        modal.querySelectorAll('[data-checkout-close]').forEach(function (el) {
            el.addEventListener('click', closeModal);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.hidden) {
                closeModal();
            }
        });
    });
</script>
