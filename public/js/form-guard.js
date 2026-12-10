(function () {
  'use strict';

  function resetSubmittingState(form) {
    delete form.dataset.submitting;

    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
      btn.disabled = false;

      if (btn.tagName === 'BUTTON' && btn.dataset.originalHtml !== undefined) {
        btn.innerHTML = btn.dataset.originalHtml;
      } else if (btn.tagName === 'INPUT' && btn.dataset.originalValue !== undefined) {
        btn.value = btn.dataset.originalValue;
      }
    });
  }

  document.addEventListener('submit', function (e) {
    const form = e.target;

    if (!form || form.tagName !== 'FORM') {
      return;
    }

    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
      e.preventDefault();
      return;
    }

    if (e.defaultPrevented) {
      return;
    }

    const method = (form.getAttribute('method') || 'GET').toUpperCase();

    if (method === 'GET') {
      return;
    }

    if (form.dataset.submitting === 'true') {
      e.preventDefault();
      return;
    }

    form.dataset.submitting = 'true';

    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (btn) {
      btn.disabled = true;

      if (btn.tagName === 'BUTTON') {
        if (btn.dataset.originalHtml === undefined) {
          btn.dataset.originalHtml = btn.innerHTML;
        }

        if (btn.textContent.trim().length > 0) {
          btn.textContent = btn.dataset.loadingText || 'Memproses...';
        }
      } else if (btn.tagName === 'INPUT') {
        if (btn.dataset.originalValue === undefined) {
          btn.dataset.originalValue = btn.value;
        }

        btn.value = btn.dataset.loadingText || 'Memproses...';
      }
    });
  });

  window.addEventListener('pageshow', function (event) {
    if (!event.persisted) {
      return;
    }

    document.querySelectorAll('form[data-submitting="true"]').forEach(function (form) {
      resetSubmittingState(form);
    });
  });

  function initCooldownBanners() {
    document.querySelectorAll('[data-cooldown-seconds]').forEach(function (banner) {
      let remaining = parseInt(banner.dataset.cooldownSeconds || '0', 10);

      if (!Number.isFinite(remaining) || remaining <= 0) {
        return;
      }

      const textEl = banner.querySelector('[data-cooldown-text]') || banner;

      const timer = window.setInterval(function () {
        remaining -= 1;

        if (remaining <= 0) {
          window.clearInterval(timer);
          textEl.textContent = 'Cooldown selesai. Anda dapat mengirim data kembali.';
          return;
        }

        textEl.textContent = `Data yang sama baru saja dikirim. Silakan tunggu ${remaining} detik sebelum mengirim ulang.`;
      }, 1000);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCooldownBanners);
  } else {
    initCooldownBanners();
  }
})();
