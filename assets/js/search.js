document.addEventListener('DOMContentLoaded', () => {
  const storageKey = 'compareGooglePlaces';
  const compareForm = document.querySelector('[data-compare-form]');
  const inputs = Array.from(document.querySelectorAll('[data-compare-input]'));
  const compareCount = document.getElementById('compareCount');
  const compareSubmit = document.getElementById('compareSelected');
  const dock = document.getElementById('compareDock');
  const dockCount = document.getElementById('compareDockCount');
  const dockPlural = document.getElementById('compareDockPlural');
  const dockNames = document.getElementById('compareDockNames');
  const dockSubmit = document.getElementById('compareDockSubmit');
  const clearButton = document.getElementById('clearCompare');

  const readStoredIds = () => {
    try {
      const parsed = JSON.parse(localStorage.getItem(storageKey) || '[]');
      return Array.isArray(parsed)
        ? parsed.filter((value) => typeof value === 'string' && value.length > 0).slice(0, 3)
        : [];
    } catch {
      return [];
    }
  };

  const selectedInputs = () => inputs.filter((input) => input.checked);
  const selectedIds = () => selectedInputs().map((input) => input.value).slice(0, 3);

  const persistSelection = () => {
    try {
      localStorage.setItem(storageKey, JSON.stringify(selectedIds()));
    } catch {
      // Native form submission still works when browser storage is unavailable.
    }
    window.dispatchEvent(new CustomEvent('dh:compare-updated', { detail: { ids: selectedIds() } }));
  };

  const updateUi = () => {
    const selected = selectedInputs();
    const count = selected.length;
    const names = selected.map((input) => input.dataset.compareName || 'Workshop');

    inputs.forEach((input) => {
      const label = document.querySelector(`label[for="${input.id}"]`);
      const text = label?.querySelector('[data-compare-label]');
      label?.classList.toggle('is-selected', input.checked);
      label?.setAttribute('aria-label', input.checked
        ? `Remove ${input.dataset.compareName || 'workshop'} from comparison`
        : `Add ${input.dataset.compareName || 'workshop'} to comparison`);
      if (text) text.textContent = input.checked ? 'Selected' : 'Compare';
      input.closest('[data-workshop-result]')?.classList.toggle('is-comparing', input.checked);
    });

    if (compareCount) compareCount.textContent = String(count);
    if (dockCount) dockCount.textContent = String(count);
    if (dockPlural) dockPlural.textContent = count === 1 ? '' : 's';
    if (dockNames) {
      dockNames.textContent = count === 0
        ? 'Choose at least two workshops to compare.'
        : count === 1
          ? `${names[0]} selected · choose one more.`
          : names.join(' · ');
    }

    [compareSubmit, dockSubmit].forEach((button) => {
      if (!button) return;
      button.disabled = count < 2;
      button.setAttribute('aria-disabled', count < 2 ? 'true' : 'false');
      button.title = count < 2 ? 'Select at least two workshops' : `Compare ${count} workshops`;
    });

    if (dock) {
      dock.hidden = count === 0;
      dock.classList.toggle('is-visible', count > 0);
    }
  };

  const enforceMaximum = (changedInput) => {
    const selected = selectedInputs();
    if (selected.length <= 3) return true;
    changedInput.checked = false;
    showToast('You can compare up to three workshops.', 'warning');
    return false;
  };

  inputs.forEach((input) => {
    input.addEventListener('change', () => {
      enforceMaximum(input);
      persistSelection();
      updateUi();
      showToast(input.checked ? 'Workshop added to comparison.' : 'Workshop removed from comparison.', 'info');
    });
  });

  compareForm?.addEventListener('submit', (event) => {
    const count = selectedInputs().length;
    if (count < 2) {
      event.preventDefault();
      showToast('Select at least two workshops to compare.', 'warning');
      return;
    }
    persistSelection();
  });

  clearButton?.addEventListener('click', () => {
    inputs.forEach((input) => { input.checked = false; });
    persistSelection();
    updateUi();
    showToast('Comparison selection cleared.', 'secondary');
  });

  // Restore only workshops that are present on this result page. The native
  // checkbox form remains the source of truth, so comparison works without storage.
  const storedIds = readStoredIds();
  inputs.forEach((input) => { input.checked = storedIds.includes(input.value); });
  updateUi();

  const filterPanel = document.getElementById('filterPanel');
  const filterToggle = document.querySelector('[data-filter-toggle]');
  filterPanel?.addEventListener('shown.bs.collapse', () => filterToggle?.setAttribute('aria-expanded', 'true'));
  filterPanel?.addEventListener('hidden.bs.collapse', () => filterToggle?.setAttribute('aria-expanded', 'false'));
});
