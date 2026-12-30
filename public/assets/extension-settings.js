(() => {
  const root = document.querySelector('.ext-settings');
  if (!root) return;
  const content = root.querySelector('.ext-content');
  const preview = content.querySelector('.ext-preview');
  if (preview) {
    const wrapper = document.createElement('div');
    wrapper.className = 'ext-preview-wrapper';
    wrapper.append(preview);
    root.querySelector('.ext-side').prepend(wrapper);
  }
  for (const button of root.querySelectorAll('.ext-tag button')) {
    const code = button.previousElementSibling;
    button.hidden = false;
    button.onclick = async () => {
      try {
        await navigator.clipboard.writeText(code.textContent);
        button.textContent = 'Kopyalandı';
      } catch {
        getSelection().selectAllChildren(code);
        button.textContent = 'Seçili etiketi kopyalayın';
      }
    };
  }
  // Legacy packages printed their own template hints above the form.
  const hint = content.querySelector(':scope > p:has(code)');
  if (hint && ['faq','whatsapp-support'].includes(root.dataset.plugin) && root.querySelector('.ext-tag')) hint.remove();
  const el = (name, text, cls) => {
    const node = document.createElement(name);
    node.textContent = text;
    if (cls) node.className = cls;
    return node;
  };
  for (const field of content.querySelectorAll('form.ext-box > :is(input,textarea,select)[aria-label]')) {
    if (field.type === 'hidden' || field.labels.length) continue;
    const label = el('label',field.getAttribute('aria-label'));
    field.before(label);
    label.append(field);
  }
  if (root.dataset.plugin !== 'faq') return;
  const forms = [...content.querySelectorAll('form.ext-box')];
  const records = [];
  for (const form of forms) {
    const question = form.elements.namedItem('question');
    if (!question) continue;
    const actions = el('div','','ext-actions');
    actions.append(...form.querySelectorAll(':scope > button'));
    form.append(actions);
    if (!form.querySelector('button[name=delete]')) {
      form.prepend(el('h2','Yeni soru'));
      continue;
    }
    const row = el('details','','ext-box ext-record');
    const title = el('summary',question.value);
    form.before(row);
    row.append(title,form);
    records.push(row);
  }
  if (!records.length) return;
  const bar = el('div','','ext-list-title');
  const search = el('input','','ext-find');
  search.type = 'search';
  search.placeholder = 'Sorularda ara';
  search.setAttribute('aria-label',search.placeholder);
  const counter = el('h2','');
  counter.setAttribute('aria-live','polite');
  bar.append(counter,search);
  records[0].before(bar);
  search.oninput = () => {
    let count = 0;
    for (const row of records) {
      row.hidden = !row.querySelector('summary').textContent.toLocaleLowerCase('tr').includes(search.value.trim().toLocaleLowerCase('tr'));
      if (!row.hidden) count++;
    }
    counter.textContent = count ? 'Sorular ('+count+')' : 'Eşleşen soru yok';
  };
  search.oninput();
})();
