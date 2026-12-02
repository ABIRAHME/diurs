document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('[data-notice-editor]');
  if (!form) return;
  const editor = form.querySelector('#notice-content');
  const content = form.querySelector('[data-notice-content]');
  const title = form.querySelector('#notice-title');
  const slug = form.querySelector('#notice-slug');
  const formSelect = form.querySelector('#notice-form-id');
  const linkInput = form.querySelector('#notice-button-url');
  const intent = form.querySelector('[data-notice-intent]');
  const sync = () => { content.value = editor.innerHTML; };
  editor.addEventListener('input', sync);
  form.addEventListener('submit', sync);
  form.querySelectorAll('[data-notice-submit]').forEach((button) => {
    button.addEventListener('click', () => { intent.value = button.dataset.noticeSubmit; });
  });
  form.querySelectorAll('[data-command]').forEach((button) => {
    button.addEventListener('mousedown', (event) => event.preventDefault());
    button.addEventListener('click', () => {
      editor.focus();
      const command = button.dataset.command;
      if (command === 'blockquote') document.execCommand('formatBlock', false, 'blockquote');
      else if (command === 'createLink') {
        const url = window.prompt('Enter a link (https://…)');
        if (url && /^(https?:\/\/|mailto:)/i.test(url)) document.execCommand('createLink', false, url);
      } else document.execCommand(command, false, button.dataset.value || null);
      sync();
    });
  });
  let slugWasEdited = Boolean(slug.value);
  slug.addEventListener('input', () => { slugWasEdited = true; });
  title.addEventListener('input', () => {
    if (!slugWasEdited) slug.value = title.value.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 180);
  });
  const updateActionChoice = () => {
    if (formSelect.value && linkInput.value) linkInput.value = '';
  };
  formSelect.addEventListener('change', updateActionChoice);
  linkInput.addEventListener('input', () => { if (linkInput.value) formSelect.value = ''; });
});
