document.addEventListener('DOMContentLoaded', () => {
  const toastContainer = document.getElementById('toastContainer');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const showToast = (message, type = 'success') => {
    if (!toastContainer) return;
    const allowed = ['success', 'danger', 'warning', 'info', 'secondary'];
    const safeType = allowed.includes(type) ? type : 'success';
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-bg-${safeType} border-0`;
    toast.setAttribute('role', safeType === 'danger' ? 'alert' : 'status');
    toast.setAttribute('aria-live', safeType === 'danger' ? 'assertive' : 'polite');

    const row = document.createElement('div');
    row.className = 'd-flex';
    const body = document.createElement('div');
    body.className = 'toast-body';
    body.textContent = String(message ?? '');
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close btn-close-white me-2 m-auto';
    close.setAttribute('data-bs-dismiss', 'toast');
    close.setAttribute('aria-label', 'Dismiss notification');
    row.append(body, close);
    toast.append(row);
    toastContainer.append(toast);

    const instance = new bootstrap.Toast(toast, { delay: 4500 });
    toast.addEventListener('hidden.bs.toast', () => toast.remove());
    instance.show();
  };
  window.showToast = showToast;

  document.querySelectorAll('[data-confirm]').forEach((element) => {
    element.addEventListener('click', (event) => {
      if (!window.confirm(element.dataset.confirm || 'Are you sure you want to continue?')) {
        event.preventDefault();
        event.stopImmediatePropagation();
      }
    });
  });

  document.querySelectorAll('form').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
      }
      if (!form.checkValidity()) return;

      form.dataset.submitting = 'true';
      const button = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
      if (button && !button.hasAttribute('data-keep-label')) {
        button.dataset.originalLabel = button.innerHTML;
        button.disabled = true;
        button.setAttribute('aria-disabled', 'true');
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span> Please wait';
      }

      const overlay = document.getElementById('loadingOverlay');
      if (overlay && form.dataset.noOverlay !== 'true') {
        overlay.classList.add('show');
        overlay.removeAttribute('hidden');
        overlay.setAttribute('aria-hidden', 'false');
      }
    });
  });

  document.querySelectorAll('[data-auto-submit]').forEach((field) => {
    field.addEventListener('change', () => {
      if (!field.form) return;
      const overlay = document.getElementById('loadingOverlay');
      if (overlay) {
        overlay.classList.add('show');
        overlay.removeAttribute('hidden');
        overlay.setAttribute('aria-hidden', 'false');
      }
      field.form.requestSubmit();
    });
  });

  document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    const input = document.getElementById(button.dataset.passwordToggle || '');
    if (!input) return;
    button.setAttribute('aria-controls', input.id);
    button.setAttribute('aria-pressed', 'false');
    button.addEventListener('click', () => {
      const isVisible = input.type === 'text';
      input.type = isVisible ? 'password' : 'text';
      button.setAttribute('aria-pressed', isVisible ? 'false' : 'true');
      button.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
      const icon = button.querySelector('i');
      if (icon) {
        icon.classList.toggle('bi-eye', isVisible);
        icon.classList.toggle('bi-eye-slash', !isVisible);
      }
      input.focus();
    });
  });

  document.querySelectorAll('[data-payment-method]').forEach((methodSelect) => {
    const form = methodSelect.form;
    const details = form?.querySelector('[data-card-details]');
    const lastFour = form?.querySelector('#card_last_four');
    if (!details || !lastFour) return;

    const updateCardFields = () => {
      const cardSelected = methodSelect.value === 'Card';
      details.classList.toggle('d-none', !cardSelected);
      details.setAttribute('aria-hidden', cardSelected ? 'false' : 'true');
      lastFour.required = cardSelected;
      lastFour.disabled = !cardSelected;
      if (!cardSelected) lastFour.setCustomValidity('');
    };

    methodSelect.addEventListener('change', updateCardFields);
    updateCardFields();
  });

  document.querySelectorAll('.alert-danger, .is-invalid').forEach((element, index) => {
    if (index === 0) {
      element.setAttribute('tabindex', '-1');
      requestAnimationFrame(() => element.focus({ preventScroll: false }));
    }
  });

  const params = new URLSearchParams(window.location.search);
  if (params.get('message')) showToast(params.get('message'));

  // Keep the global comparison link useful on every page. The result page also
  // submits native checkboxes, so this enhancement is never the only path.
  const updateGlobalCompareLink = (event) => {
    const navLink = document.querySelector('[data-compare-nav]');
    const navCount = document.getElementById('navCompareCount');
    if (!navLink) return;

    let ids = Array.isArray(event?.detail?.ids) ? event.detail.ids : [];
    if (!ids.length) {
      try {
        const stored = JSON.parse(localStorage.getItem('compareGooglePlaces') || '[]');
        ids = Array.isArray(stored) ? stored.filter((value) => typeof value === 'string').slice(0, 3) : [];
      } catch {
        ids = [];
      }
    }

    const base = `${window.APP_BASE_URL}/compare.php`;
    navLink.href = ids.length ? `${base}?place_ids=${encodeURIComponent(ids.join(','))}` : base;
    if (navCount) {
      navCount.textContent = String(ids.length);
      navCount.hidden = ids.length === 0;
    }
  };
  updateGlobalCompareLink();
  window.addEventListener('dh:compare-updated', updateGlobalCompareLink);

  // Once a customer chooses the workshop they want and starts the appointment
  // flow, the previous comparison is no longer useful. Clear it immediately so
  // the comparison dock and account counter start fresh on the next search.
  const clearComparisonSelection = () => {
    try {
      localStorage.removeItem('compareGooglePlaces');
    } catch {
      // The appointment link must still work when storage is unavailable.
    }
    window.dispatchEvent(new CustomEvent('dh:compare-updated', { detail: { ids: [] } }));
  };
  document.querySelectorAll('[data-clear-compare]').forEach((link) => {
    link.addEventListener('click', clearComparisonSelection);
  });

  // A slim reading-progress line and back-to-top control add orientation on
  // long public, customer and administration pages.
  const progress = document.getElementById('scrollProgress');
  const backToTop = document.getElementById('backToTop');
  const updateScrollUi = () => {
    const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
    const ratio = Math.min(1, Math.max(0, window.scrollY / max));
    if (progress) progress.style.transform = `scaleX(${ratio})`;
    backToTop?.classList.toggle('is-visible', window.scrollY > 520);
  };
  window.addEventListener('scroll', updateScrollUi, { passive: true });
  window.addEventListener('resize', updateScrollUi);
  backToTop?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' }));
  updateScrollUi();

  // Progressive reveal: content remains visible without JavaScript, and only
  // receives motion when the browser and user preference allow it.
  const revealTargets = Array.from(document.querySelectorAll([
    '[data-reveal]',
    '.page-header',
    '.page-heading',
    '.stat-card',
    '.form-card',
    '.table-card',
    '.quick-action',
    '.workshop-card'
  ].join(',')));

  if (!reduceMotion && 'IntersectionObserver' in window) {
    revealTargets.forEach((element, index) => {
      element.classList.add('reveal-ready');
      const explicitDelay = Number(element.dataset.revealDelay || 0);
      element.style.setProperty('--reveal-delay', `${Math.min(320, explicitDelay || (index % 4) * 45)}ms`);
    });
    const revealObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-revealed');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -24px' });
    revealTargets.forEach((element) => revealObserver.observe(element));
  }

  // Subtle pointer spotlight on major surfaces. It is visual only and is
  // disabled for touch devices and reduced-motion users.
  if (!reduceMotion && window.matchMedia('(pointer: fine)').matches) {
    document.querySelectorAll('.feature-card, .stat-card, .form-card, .table-card, .workshop-card, .experience-card').forEach((surface) => {
      surface.classList.add('interactive-surface');
      surface.addEventListener('pointermove', (event) => {
        const rect = surface.getBoundingClientRect();
        surface.style.setProperty('--spot-x', `${event.clientX - rect.left}px`);
        surface.style.setProperty('--spot-y', `${event.clientY - rect.top}px`);
      });
    });
  }
});
