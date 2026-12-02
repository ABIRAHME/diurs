(() => {
  const actionMenus = [...document.querySelectorAll('[data-form-actions]')];
  const closeMenu = (details) => {
    details.open = false;
    const menu = details.querySelector('[data-actions-popover]');
    if (menu) menu.removeAttribute('style');
  };

  actionMenus.forEach((details) => {
    const menu = details.querySelector('[data-actions-popover]');
    const trigger = details.querySelector('summary');
    if (!menu || !trigger) return;

    details.addEventListener('toggle', () => {
      if (!details.open) {
        menu.removeAttribute('style');
        return;
      }

      const triggerRect = trigger.getBoundingClientRect();
      menu.style.position = 'fixed';
      menu.style.zIndex = '50';
      menu.style.left = 'auto';
      menu.style.right = `${Math.max(8, window.innerWidth - triggerRect.right)}px`;
      menu.style.bottom = 'auto';
      const menuHeight = menu.getBoundingClientRect().height;
      const top = triggerRect.bottom + menuHeight + 8 > window.innerHeight - 8
        ? triggerRect.top - menuHeight - 8
        : triggerRect.bottom + 8;
      menu.style.top = `${Math.max(8, top)}px`;
    });
  });

  document.addEventListener('click', (event) => {
    const currentMenu = event.target.closest('[data-form-actions]');
    actionMenus.forEach((details) => {
      if (details.open && details !== currentMenu) closeMenu(details);
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const openMenu = actionMenus.find((details) => details.open);
    if (!openMenu) return;
    closeMenu(openMenu);
    openMenu.querySelector('summary')?.focus();
  });

  async function copyText(value) {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(value);
      return;
    }

    const input = document.createElement('textarea');
    input.value = value;
    input.setAttribute('readonly', '');
    input.style.position = 'fixed';
    input.style.opacity = '0';
    document.body.append(input);
    input.select();
    const copied = document.execCommand('copy');
    input.remove();
    if (!copied) throw new Error('Clipboard copy failed');
  }

  document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy-link]');
    if (!button) return;

    const originalLabel = button.dataset.originalLabel || button.textContent.trim();
    button.dataset.originalLabel = originalLabel;
    button.disabled = true;
    try {
      await copyText(button.dataset.copyLink);
      button.textContent = 'Copied!';
    } catch {
      button.textContent = 'Copy failed';
    }
    const actions = button.closest('[data-form-actions]');
    if (actions) closeMenu(actions);
    window.setTimeout(() => {
      button.textContent = originalLabel;
      button.disabled = false;
    }, 1800);
  });
})();
