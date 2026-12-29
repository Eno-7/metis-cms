(() => {
    const modal = document.getElementById('themeUpload');
    const form = modal.querySelector('form');
    const input = form.elements.zip;
    const drop = input.closest('label');
    const error = modal.querySelector('.tu-error');
    const fileInfo = modal.querySelector('.tu-file');
    const submit = form.querySelector('.primary');
    submit.disabled = true;
    if (error.textContent) modal.showModal();

    function refresh() {
        const file = input.files[0];
        fileInfo.hidden = !file;
        fileInfo.querySelector('span').textContent = file
            ? file.name + ' · ' + Math.ceil(file.size / 1024).toLocaleString('tr') + ' KB' : '';
        error.textContent = '';
        if (file && (!/\.zip$/i.test(file.name) || !file.size)) {
            error.textContent = 'Boş olmayan bir ZIP dosyası seçin.';
        } else if (file && file.size > Number(modal.dataset.limit)) {
            error.textContent = 'Dosya yükleme sınırını aşıyor. Daha küçük bir paket seçin.';
        }
        submit.disabled = !file || !!error.textContent;
    }
    input.addEventListener('change', refresh);
    input.addEventListener('dragenter', () => drop.classList.add('over'));
    for (const event of ['drop', 'dragleave']) {
        input.addEventListener(event, () => drop.classList.remove('over'));
    }
    modal.querySelector('#tu-clear').onclick = () => {
        input.value = '';
        refresh();
        input.focus();
    };
    form.addEventListener('submit', event => {
        if (submit.disabled) return event.preventDefault();
        submit.disabled = true;
        submit.textContent = 'Yükleniyor…';
    });
    modal.addEventListener('close', () => {
        form.reset();
        refresh();
        submit.textContent = 'Temayı yükle';
    });

    const search = document.getElementById('themeSearch');
    if (!search) return;
    search.hidden = false;
    search.oninput = () => {
        const query = search.value.trim().toLocaleLowerCase('tr');
        let visible = 0;
        for (const card of document.querySelectorAll('.themeCard')) {
            card.hidden = !card.querySelector('strong').textContent.toLocaleLowerCase('tr').includes(query);
            if (!card.hidden) visible++;
        }
        document.getElementById('themeEmpty').hidden = visible > 0;
    };
})();
