document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-delete-form]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const name = form.dataset.studentName || 'this student';
      if (!window.confirm(`Delete the account for ${name}? This action cannot be undone.`)) event.preventDefault();
    });
  });

  document.querySelectorAll('[data-toast]').forEach((toast) => {
    const close = () => toast.remove();
    toast.querySelector('[data-toast-close]')?.addEventListener('click', close);
    window.setTimeout(close, 5000);
  });
});
