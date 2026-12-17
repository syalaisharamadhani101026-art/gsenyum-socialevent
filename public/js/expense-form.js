'use strict';

document.querySelectorAll('[data-account-search]').forEach((search) => {
    const select = document.getElementById(search.dataset.accountSearch);
    if (!select) return;

    const placeholder = select.options[0];
    const options = Array.from(select.options).slice(1);

    search.addEventListener('input', () => {
        const term = search.value.trim().toLocaleLowerCase('id-ID');
        const selected = select.value;
        const matches = options.filter((option) => !term || option.textContent.toLocaleLowerCase('id-ID').includes(term) || option.value === selected);
        select.replaceChildren(placeholder, ...matches);
        if (!matches.length) {
            const empty = document.createElement('option');
            empty.disabled = true;
            empty.textContent = 'Tidak ada akun yang cocok';
            select.append(empty);
        }
        select.value = selected && matches.some((option) => option.value === selected) ? selected : '';
    });
});
