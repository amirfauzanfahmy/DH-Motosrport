document.addEventListener('DOMContentLoaded', () => {
  const makeSelect = document.getElementById('make_id');
  const modelSelect = document.getElementById('model_id');
  const customMakeGroup = document.getElementById('customMakeGroup');
  const customModelGroup = document.getElementById('customModelGroup');
  const customMake = document.getElementById('custom_make');
  const customModel = document.getElementById('custom_model');

  if (!makeSelect || !modelSelect) return;

  let initialModel = String(modelSelect.dataset.selectedModel || '');

  const selectedMakeIsOther = () => makeSelect.selectedOptions[0]?.dataset.other === '1';

  const setGroupState = (group, input, visible, required) => {
    if (!group || !input) return;
    group.hidden = !visible;
    input.disabled = !visible;
    input.required = visible && required;
    input.setAttribute('aria-hidden', visible ? 'false' : 'true');
  };

  const updateCustomFields = () => {
    const otherMake = selectedMakeIsOther();
    const otherModel = !otherMake && modelSelect.value === 'other';

    setGroupState(customMakeGroup, customMake, otherMake, true);
    setGroupState(customModelGroup, customModel, otherMake || otherModel, true);

    modelSelect.disabled = otherMake || !makeSelect.value;
    modelSelect.required = !otherMake;
    if (otherMake) {
      modelSelect.innerHTML = '<option value="">Enter the model below</option>';
    }
  };

  const loadModels = async (keepInitial = false) => {
    const makeId = makeSelect.value;
    if (!makeId || selectedMakeIsOther()) {
      modelSelect.innerHTML = '<option value="">Choose a make first</option>';
      updateCustomFields();
      return;
    }

    modelSelect.disabled = true;
    modelSelect.innerHTML = '<option value="">Loading models…</option>';

    try {
      const response = await fetch(`${window.APP_BASE_URL}/api/get-models.php?make_id=${encodeURIComponent(makeId)}`, {
        headers: { Accept: 'application/json' }
      });
      if (!response.ok) throw new Error('Model request failed');
      const payload = await response.json();
      const models = Array.isArray(payload) ? payload : (Array.isArray(payload.models) ? payload.models : []);

      modelSelect.innerHTML = '';
      const first = document.createElement('option');
      first.value = '';
      first.textContent = 'Choose model';
      modelSelect.appendChild(first);

      for (const item of models) {
        const option = document.createElement('option');
        option.value = String(item.id);
        option.textContent = String(item.name);
        modelSelect.appendChild(option);
      }

      const other = document.createElement('option');
      other.value = 'other';
      other.textContent = 'Other — enter model manually';
      modelSelect.appendChild(other);

      if (keepInitial && initialModel) {
        modelSelect.value = initialModel;
        initialModel = '';
      }
    } catch (error) {
      modelSelect.innerHTML = '<option value="">Could not load models</option><option value="other">Other — enter model manually</option>';
      showToast('Models could not be loaded. You may choose Other and enter the model manually.', 'warning');
    } finally {
      modelSelect.disabled = false;
      updateCustomFields();
    }
  };

  makeSelect.addEventListener('change', () => {
    initialModel = '';
    if (customMake) customMake.value = '';
    if (customModel) customModel.value = '';
    loadModels(false);
  });
  modelSelect.addEventListener('change', updateCustomFields);

  loadModels(true);
});
