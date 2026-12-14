'use strict';
document.querySelectorAll('[data-filters]').forEach((form) => {
    const from = form.querySelector('[name="from"]');
    const to = form.querySelector('[name="to"]');
    const update = () => {
        if (from && to) {
            to.min = from.value;
            from.max = to.value;
        }
    };
    from?.addEventListener('change', update);
    to?.addEventListener('change', update);
    update();
});
