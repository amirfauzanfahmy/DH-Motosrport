document.addEventListener('DOMContentLoaded', () => {
  const workshop = document.getElementById('workshop_id');
  const service = document.getElementById('service_id');
  const date = document.getElementById('preferred_date');
  const time = document.getElementById('preferred_time');
  const price = document.getElementById('pricePreview');

  if (!workshop || !service || !date || !time) return;

  let selectedService = String(service.value || '');
  let selectedTime = String(time.dataset.selectedTime || time.value || '').slice(0, 5);

  const setBusy = (element, busy) => {
    element.disabled = Boolean(busy);
    element.setAttribute('aria-busy', busy ? 'true' : 'false');
  };

  const setSingleOption = (element, label, value = '') => {
    element.replaceChildren(new Option(label, value));
  };

  const updatePrice = () => {
    const option = service.options[service.selectedIndex];
    if (!price) return;

    if (!option?.value || !option.dataset.priceMin) {
      price.textContent = 'Choose a service to see its estimated price range.';
      return;
    }

    const minimum = Number(option.dataset.priceMin || 0);
    const maximum = Number(option.dataset.priceMax || minimum);
    price.textContent = `Workshop estimate: RM ${minimum.toFixed(2)}–RM ${maximum.toFixed(2)}. The final amount may change after inspection.`;
  };

  const loadServices = async ({ preserveSelection = true } = {}) => {
    if (!workshop.value) {
      setSingleOption(service, 'Choose workshop first');
      updatePrice();
      return;
    }

    const selectionToRestore = preserveSelection ? selectedService : '';
    setBusy(service, true);
    setSingleOption(service, 'Loading services…');
    if (price) price.textContent = 'Loading workshop services…';

    try {
      const endpoint = `${window.APP_BASE_URL}/api/workshop-services.php?workshop_id=${encodeURIComponent(workshop.value)}`;
      const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('The workshop services could not be loaded.');

      const payload = await response.json();
      const services = Array.isArray(payload.services) ? payload.services : [];
      service.replaceChildren(new Option('Choose service', ''));

      services.forEach((item) => {
        const minimum = Number(item.price_min || 0);
        const maximum = Number(item.price_max || minimum);
        const option = new Option(
          `${String(item.name || 'Service')} · RM ${minimum.toFixed(2)}–RM ${maximum.toFixed(2)}`,
          String(item.id || '')
        );
        option.dataset.priceMin = String(minimum);
        option.dataset.priceMax = String(maximum);
        service.add(option);
      });

      if (selectionToRestore && services.some((item) => String(item.id) === selectionToRestore)) {
        service.value = selectionToRestore;
      } else {
        selectedService = '';
      }

      if (!services.length) {
        setSingleOption(service, 'No active services available');
      }
      updatePrice();
    } catch (error) {
      setSingleOption(service, 'Unable to load services');
      if (price) price.textContent = 'Services are temporarily unavailable. Try again or choose another workshop.';
      window.showToast?.(error.message || 'Unable to load services.', 'danger');
    } finally {
      setBusy(service, false);
    }
  };

  const loadSlots = async ({ preserveSelection = true } = {}) => {
    if (!workshop.value || !date.value) {
      setSingleOption(time, date.value ? 'Choose workshop first' : 'Choose date first');
      return;
    }

    const selectionToRestore = preserveSelection ? selectedTime : '';
    setBusy(time, true);
    setSingleOption(time, 'Loading available times…');

    try {
      const endpoint = `${window.APP_BASE_URL}/api/workshop-slots.php?workshop_id=${encodeURIComponent(workshop.value)}&date=${encodeURIComponent(date.value)}`;
      const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error('The available times could not be loaded.');

      const payload = await response.json();
      const slots = Array.isArray(payload.slots) ? payload.slots : [];
      time.replaceChildren(new Option('Choose time', ''));

      slots.forEach((slot) => {
        time.add(new Option(String(slot.label || slot.time || ''), String(slot.time || '').slice(0, 5)));
      });

      if (selectionToRestore && slots.some((slot) => String(slot.time || '').slice(0, 5) === selectionToRestore)) {
        time.value = selectionToRestore;
      } else {
        selectedTime = '';
      }

      if (!slots.length) {
        setSingleOption(time, 'No available times for this date');
      }
    } catch (error) {
      setSingleOption(time, 'Unable to load available times');
      window.showToast?.(error.message || 'Unable to load appointment times.', 'danger');
    } finally {
      setBusy(time, false);
    }
  };

  workshop.addEventListener('change', () => {
    selectedService = '';
    selectedTime = '';
    loadServices({ preserveSelection: false });
    setSingleOption(time, date.value ? 'Loading available times…' : 'Choose date first');
    if (date.value) loadSlots({ preserveSelection: false });
  });

  date.addEventListener('change', () => {
    selectedTime = '';
    loadSlots({ preserveSelection: false });
  });

  service.addEventListener('change', () => {
    selectedService = String(service.value || '');
    updatePrice();
  });

  time.addEventListener('change', () => {
    selectedTime = String(time.value || '').slice(0, 5);
  });

  updatePrice();
  if (date.value) loadSlots();
});
