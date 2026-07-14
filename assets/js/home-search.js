document.addEventListener('DOMContentLoaded', () => {
  const button = document.getElementById('useLocation');
  const locationInput = document.getElementById('location');
  const latitudeInput = document.getElementById('lat');
  const longitudeInput = document.getElementById('lng');
  const status = document.getElementById('locationStatus');
  const serviceSelect = document.getElementById('service_id');
  const searchPanel = document.getElementById('mainSearch');
  const scrollBehavior = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

  const setStatus = (message) => {
    if (status) status.textContent = message;
  };

  locationInput?.addEventListener('input', () => {
    if (locationInput.value !== 'Current location') {
      if (latitudeInput) latitudeInput.value = '';
      if (longitudeInput) longitudeInput.value = '';
      setStatus('');
    }
  });

  button?.addEventListener('click', () => {
    if (!navigator.geolocation) {
      showToast('This browser cannot access your location. Enter a Malaysian city, area or postcode instead.', 'warning');
      return;
    }

    button.disabled = true;
    button.setAttribute('aria-busy', 'true');
    button.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Locating';
    setStatus('Requesting your current location…');

    navigator.geolocation.getCurrentPosition((position) => {
      if (latitudeInput) latitudeInput.value = String(position.coords.latitude);
      if (longitudeInput) longitudeInput.value = String(position.coords.longitude);
      if (locationInput) locationInput.value = 'Current location';
      setStatus('Current location selected. Your precise coordinates are used only for this search.');
      showToast('Current location selected.');
      button.disabled = false;
      button.removeAttribute('aria-busy');
      button.innerHTML = '<i class="bi bi-crosshair" aria-hidden="true"></i> Use current location';
      locationInput?.focus();
    }, (error) => {
      const message = error.code === 1
        ? 'Location permission was denied. Enter a Malaysian city, area or postcode instead.'
        : 'Your location could not be detected. Enter a Malaysian city, area or postcode instead.';
      setStatus(message);
      showToast(message, 'warning');
      button.disabled = false;
      button.removeAttribute('aria-busy');
      button.innerHTML = '<i class="bi bi-crosshair" aria-hidden="true"></i> Use current location';
    }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 });
  });

  document.querySelectorAll('[data-location-shortcut]').forEach((shortcut) => {
    shortcut.addEventListener('click', () => {
      if (!locationInput) return;
      locationInput.value = shortcut.dataset.locationShortcut || '';
      if (latitudeInput) latitudeInput.value = '';
      if (longitudeInput) longitudeInput.value = '';
      setStatus(`${locationInput.value} selected. You can edit it before searching.`);
      searchPanel?.scrollIntoView({ behavior: scrollBehavior, block: 'center' });
      window.setTimeout(() => locationInput.focus(), 350);
    });
  });

  document.querySelectorAll('[data-service-shortcut]').forEach((shortcut) => {
    shortcut.addEventListener('click', () => {
      if (!serviceSelect) return;
      serviceSelect.value = shortcut.dataset.serviceShortcut || '';
      serviceSelect.dispatchEvent(new Event('change', { bubbles: true }));
      searchPanel?.scrollIntoView({ behavior: scrollBehavior, block: 'center' });
      window.setTimeout(() => serviceSelect.focus(), 350);
      showToast('Service selected. Add your location to continue.', 'info');
    });
  });
});
