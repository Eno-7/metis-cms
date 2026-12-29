(() => {
    const dialog = document.querySelector('#newtype');
    document.querySelector('#plugin-create').onclick = () => dialog.showModal();
    dialog.querySelector('.close').onclick = () => dialog.close();
    if (dialog.querySelector('[role="alert"]') || location.hash === '#newtype') dialog.showModal();

    document.querySelectorAll('a[href="?page=plugins&tab=content#newtype"]').forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            dialog.showModal();
        });
    });

    const search = document.querySelector('#plugin-search');
    const normalize = value => value.toLocaleLowerCase('tr').replace(/ı/g, 'i')
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
    const cards = [...document.querySelectorAll('.plugin-card')];
    function filterPlugins() {
        const query = normalize(search.value);
        for (const card of cards) card.hidden = !normalize(card.textContent).includes(query);
        document.querySelector('#plugin-empty').hidden = cards.some(card => !card.hidden);
    }
    search.addEventListener('input', filterPlugins);
    filterPlugins();
})();
