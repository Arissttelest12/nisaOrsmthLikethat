import * as bootstrap from 'bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.bootstrap = bootstrap;
window.Alpine = Alpine;
window.Chart = Chart;

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    // Auto-show Bootstrap Toasts
    document.querySelectorAll('.toast.siabon-toast').forEach((el) => {
        const toast = new bootstrap.Toast(el, { delay: 5000 });
        toast.show();
    });

    // Prevent double form submission only when form actually submits
    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (event.defaultPrevented || form.dataset.noDisable === 'true') {
                return;
            }
            const submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            submitBtns.forEach((btn) => {
                if (!btn.disabled) {
                    btn.dataset.originalHtml = btn.innerHTML;
                    btn.disabled = true;
                    if (btn.tagName === 'BUTTON' && !btn.dataset.keepLabel) {
                        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...';
                    }
                }
            });
        });
    });
});
