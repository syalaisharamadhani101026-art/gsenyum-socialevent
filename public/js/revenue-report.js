document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-report-dialog]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            const dialog = document.getElementById(trigger.dataset.reportDialog);
            if (!dialog) {
                return;
            }
            dialog.showModal();
            dialog.querySelector('[data-dialog-close]')?.focus();
            dialog.addEventListener('close', () => trigger.focus(), { once: true });
        });
    });

    document.querySelectorAll('.revenue-dialog [data-dialog-close]').forEach((button) => {
        button.addEventListener('click', () => button.closest('dialog').close());
    });
});
