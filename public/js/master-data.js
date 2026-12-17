'use strict';

(() => {
    const dialog = document.getElementById('master-data-information');
    if (!dialog) return;

    let opener = null;
    const showInformation = (message, trigger = null) => {
        opener = trigger;
        if (typeof dialog.showModal !== 'function') {
            window.alert(message);
            return;
        }
        dialog.querySelector('#master-data-information-message').textContent = message;
        dialog.showModal();
        dialog.querySelector('[data-close-information]').focus();
    };

    document.querySelectorAll('.master-data-table [data-delete-blocked]').forEach((button) => {
        button.addEventListener('click', () => showInformation(button.dataset.deleteReason, button));
    });
    dialog.querySelector('[data-close-information]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        if (opener?.isConnected) opener.focus();
        opener = null;
    });
    if (dialog.dataset.autoInformation) showInformation(dialog.dataset.autoInformation);
})();
