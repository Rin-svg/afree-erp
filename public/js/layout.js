// Navigation dropdowns: keep only one open, close on outside click or Escape.
(() => {
    const groups = Array.from(document.querySelectorAll('.nav-group'));
    const closeGroups = (except = null) => groups.forEach((group) => {
        if (group !== except) group.open = false;
    });

    groups.forEach((group) => group.addEventListener('toggle', () => {
        if (group.open) closeGroups(group);
    }));

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element) || !event.target.closest('.nav-group')) closeGroups();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;

        const openGroup = groups.find((group) => group.open);
        if (!openGroup) return;

        closeGroups();
        openGroup.querySelector('summary')?.focus();
    });
})();
