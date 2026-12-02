(() => {
  const selectAll = document.querySelector('#select-all-messages');
  const selections = [...document.querySelectorAll('.message-selection')];
  const form = document.querySelector('#bulk-message-form');
  const action = document.querySelector('#bulk-action');

  if (selectAll) {
    const syncSelectAll = () => {
      const selectedCount = selections.filter(item => item.checked).length;
      selectAll.checked = selections.length > 0 && selectedCount === selections.length;
      selectAll.indeterminate = selectedCount > 0 && selectedCount < selections.length;
    };
    selectAll.addEventListener('change', () => {
      selections.forEach(item => { item.checked = selectAll.checked; });
      syncSelectAll();
    });
    selections.forEach(item => item.addEventListener('change', syncSelectAll));
  }

  form?.addEventListener('submit', event => {
    if (!selections.some(item => item.checked)) {
      event.preventDefault();
      window.alert('Select at least one message first.');
      return;
    }
    if (action?.value === 'delete' && !window.confirm('Delete the selected messages permanently?')) {
      event.preventDefault();
    }
  });
})();
