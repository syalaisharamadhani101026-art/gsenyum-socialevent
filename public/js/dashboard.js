(() => {
    const form = document.querySelector('[data-dashboard-period]');
    if (!form) return;
    const period = form.querySelector('[name="period"]');
    const dates = form.querySelector('[data-dashboard-dates]');
    const update = () => {
        const manual = period.value === 'custom';
        dates.hidden = !manual;
        dates.querySelectorAll('input').forEach(input => { input.disabled = !manual; });
    };
    period.addEventListener('change', update);
    update();
})();
