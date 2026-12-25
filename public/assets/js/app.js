/**
 * LMS Client-Side JavaScript
 * --------------------------
 * Handles:
 *   1.  Progressive form validation with inline error feedback
 *   2.  Password show/hide toggle
 *   3.  Password strength meter
 *   4.  Confirmation dialogs for destructive actions
 *   5.  External link hardening (rel="noopener noreferrer")
 *
 * All functionality degrades gracefully — no JS means forms still work,
 * just without immediate client-side feedback. Server-side validation is
 * always the source of truth.
 */

(function () {
  'use strict';

  /* =========================================================
   * 1. Progressive form validation
   * ---------------------------------------------------------
   * Forms marked `novalidate` bypass the browser's built-in
   * validation UI. We render our own inline errors using each
   * input's native `validationMessage` — this keeps the visual
   * style consistent across browsers while reusing the browser's
   * rule set (`required`, `type`, `minlength`, `pattern`, etc.).
   *
   * Fields validate on blur, then on submit. First invalid field
   * receives focus so keyboard users don't have to search.
   * ========================================================= */

  const forms = document.querySelectorAll('form[novalidate]');

  forms.forEach(function (form) {
    const fields = Array.from(form.querySelectorAll('input, textarea, select'));

    function findErrorElement(field) {
      const describedBy = field.getAttribute('aria-describedby');
      if (!describedBy) {
        return null;
      }

      const ids = describedBy.split(/\s+/);
      for (const id of ids) {
        const el = document.getElementById(id);
        if (el && el.classList.contains('lms-error')) {
          return el;
        }
      }
      return null;
    }

    function validateField(field) {
      // Disabled fields never submit — skip them to avoid false errors
      if (field.disabled) {
        return true;
      }

      const valid = field.checkValidity();
      field.setAttribute('aria-invalid', valid ? 'false' : 'true');

      const errorEl = findErrorElement(field);
      if (errorEl) {
        errorEl.textContent = valid ? '' : (field.validationMessage || 'Please check this field.');
      }
      return valid;
    }

    fields.forEach(function (field) {
      // Don't validate on blur for empty optional fields — only after user has typed something
      field.addEventListener('blur', function () {
        if (field.value !== '' || field.hasAttribute('required')) {
          validateField(field);
        }
      });

      // Re-validate live once a field has been marked invalid — gives instant correction feedback
      field.addEventListener('input', function () {
        if (field.getAttribute('aria-invalid') === 'true') {
          validateField(field);
        }
      });
    });

    form.addEventListener('submit', function (event) {
      let allValid = true;

      fields.forEach(function (field) {
        if (!validateField(field)) {
          allValid = false;
        }
      });

      if (!allValid) {
        event.preventDefault();
        event.stopPropagation();

        const firstInvalid = form.querySelector('[aria-invalid="true"]');
        if (firstInvalid) {
          firstInvalid.focus();
          // Scroll into view — good for long forms
          firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }

      form.classList.add('was-validated');
    });
  });

  /* =========================================================
   * 2. Password visibility toggle
   * ---------------------------------------------------------
   * Buttons marked `[data-password-toggle]` target an input by ID.
   * Toggling updates:
   *   - input.type ('password' ↔ 'text')
   *   - button aria-pressed / aria-label for screen readers
   *   - icon class (bi-eye ↔ bi-eye-slash)
   * ========================================================= */

  document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    const targetId = button.getAttribute('data-password-toggle');
    const input = document.getElementById(targetId);
    if (!input) {
      return;
    }

    button.addEventListener('click', function () {
      const revealing = input.type === 'password';
      input.type = revealing ? 'text' : 'password';

      button.setAttribute('aria-pressed', String(revealing));
      button.setAttribute('aria-label', revealing ? 'Hide password' : 'Show password');

      const icon = button.querySelector('i');
      if (icon) {
        icon.classList.toggle('bi-eye', !revealing);
        icon.classList.toggle('bi-eye-slash', revealing);
      }

      input.focus();
    });
  });

  /* =========================================================
   * 3. Password strength meter
   * ---------------------------------------------------------
   * Clientside heuristic — purely informational. Server-side
   * validator is the real gate. Four bars light up as length,
   * mixed case, digits, and symbols are added.
   * ========================================================= */

  function passwordScore(value) {
    let score = 0;
    if (value.length >= 8) { score++; }
    if (/[a-z]/.test(value) && /[A-Z]/.test(value)) { score++; }
    if (/\d/.test(value)) { score++; }
    if (/[^A-Za-z0-9]/.test(value)) { score++; }
    return Math.min(score, 4);
  }

  document.querySelectorAll('[data-password-strength]').forEach(function (meter) {
    const targetId = meter.getAttribute('data-password-strength');
    const input = document.getElementById(targetId);
    if (!input) {
      return;
    }

    function update() {
      meter.setAttribute('data-score', String(passwordScore(input.value)));
    }

    input.addEventListener('input', update);
    update();
  });

  /* =========================================================
   * 4. Confirmation dialogs for destructive actions
   * ---------------------------------------------------------
   * Forms with `data-confirm="message"` require user confirmation
   * before submission. Used for delete actions where a mis-click
   * is irreversible.
   * ========================================================= */

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      const message = form.getAttribute('data-confirm');
      if (message && !window.confirm(message)) {
        event.preventDefault();
      }
    });
  });

  /* =========================================================
   * 5. External link hardening
   * ---------------------------------------------------------
   * Any link opening in a new tab gets `rel="noopener noreferrer"`
   * to prevent the target page from accessing `window.opener` —
   * a tabnabbing attack vector.
   * ========================================================= */

  document.querySelectorAll('a[target="_blank"]').forEach(function (link) {
    if (!link.hasAttribute('rel')) {
      link.setAttribute('rel', 'noopener noreferrer');
    } else {
      const rel = link.getAttribute('rel');
      if (!rel.includes('noopener') || !rel.includes('noreferrer')) {
        link.setAttribute('rel', rel + ' noopener noreferrer');
      }
    }
  });

  /* =========================================================
   * 6. Form submission guard
   * ---------------------------------------------------------
   * Disable the submit button after click to prevent duplicate
   * submissions from double-clicks or impatient users. Re-enable
   * after 3s in case the request is slow (user might want to
   * retry). This is a UX nicety, not a security control — the
   * server handles duplicate requests idempotently or via CSRF
   * token verification.
   * ========================================================= */

  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (event.defaultPrevented) {
        return;
      }

      const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
      if (!submitBtn || submitBtn.disabled) {
        return;
      }

      submitBtn.disabled = true;
      submitBtn.dataset.originalText = submitBtn.innerHTML;
      submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Please wait…';

      // Safety net — re-enable after 3s in case the server is slow
      setTimeout(function () {
        submitBtn.disabled = false;
        if (submitBtn.dataset.originalText) {
          submitBtn.innerHTML = submitBtn.dataset.originalText;
        }
      }, 3000);
    });
  });

})();/**
 * LMS Client-Side JavaScript
 * --------------------------
 * Handles:
 *   1.  Progressive form validation with inline error feedback
 *   2.  Password show/hide toggle
 *   3.  Password strength meter
 *   4.  Confirmation dialogs for destructive actions
 *   5.  External link hardening (rel="noopener noreferrer")
 *
 * All functionality degrades gracefully — no JS means forms still work,
 * just without immediate client-side feedback. Server-side validation is
 * always the source of truth.
 */

(function () {
  'use strict';

  /* =========================================================
   * 1. Progressive form validation
   * ---------------------------------------------------------
   * Forms marked `novalidate` bypass the browser's built-in
   * validation UI. We render our own inline errors using each
   * input's native `validationMessage` — this keeps the visual
   * style consistent across browsers while reusing the browser's
   * rule set (`required`, `type`, `minlength`, `pattern`, etc.).
   *
   * Fields validate on blur, then on submit. First invalid field
   * receives focus so keyboard users don't have to search.
   * ========================================================= */

  const forms = document.querySelectorAll('form[novalidate]');

  forms.forEach(function (form) {
    const fields = Array.from(form.querySelectorAll('input, textarea, select'));

    function findErrorElement(field) {
      const describedBy = field.getAttribute('aria-describedby');
      if (!describedBy) {
        return null;
      }

      const ids = describedBy.split(/\s+/);
      for (const id of ids) {
        const el = document.getElementById(id);
        if (el && el.classList.contains('lms-error')) {
          return el;
        }
      }
      return null;
    }

    function validateField(field) {
      // Disabled fields never submit — skip them to avoid false errors
      if (field.disabled) {
        return true;
      }

      const valid = field.checkValidity();
      field.setAttribute('aria-invalid', valid ? 'false' : 'true');

      const errorEl = findErrorElement(field);
      if (errorEl) {
        errorEl.textContent = valid ? '' : (field.validationMessage || 'Please check this field.');
      }
      return valid;
    }

    fields.forEach(function (field) {
      // Don't validate on blur for empty optional fields — only after user has typed something
      field.addEventListener('blur', function () {
        if (field.value !== '' || field.hasAttribute('required')) {
          validateField(field);
        }
      });

      // Re-validate live once a field has been marked invalid — gives instant correction feedback
      field.addEventListener('input', function () {
        if (field.getAttribute('aria-invalid') === 'true') {
          validateField(field);
        }
      });
    });

    form.addEventListener('submit', function (event) {
      let allValid = true;

      fields.forEach(function (field) {
        if (!validateField(field)) {
          allValid = false;
        }
      });

      if (!allValid) {
        event.preventDefault();
        event.stopPropagation();

        const firstInvalid = form.querySelector('[aria-invalid="true"]');
        if (firstInvalid) {
          firstInvalid.focus();
          // Scroll into view — good for long forms
          firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }

      form.classList.add('was-validated');
    });
  });

  /* =========================================================
   * 2. Password visibility toggle
   * ---------------------------------------------------------
   * Buttons marked `[data-password-toggle]` target an input by ID.
   * Toggling updates:
   *   - input.type ('password' ↔ 'text')
   *   - button aria-pressed / aria-label for screen readers
   *   - icon class (bi-eye ↔ bi-eye-slash)
   * ========================================================= */

  document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    const targetId = button.getAttribute('data-password-toggle');
    const input = document.getElementById(targetId);
    if (!input) {
      return;
    }

    button.addEventListener('click', function () {
      const revealing = input.type === 'password';
      input.type = revealing ? 'text' : 'password';

      button.setAttribute('aria-pressed', String(revealing));
      button.setAttribute('aria-label', revealing ? 'Hide password' : 'Show password');

      const icon = button.querySelector('i');
      if (icon) {
        icon.classList.toggle('bi-eye', !revealing);
        icon.classList.toggle('bi-eye-slash', revealing);
      }

      input.focus();
    });
  });

  /* =========================================================
   * 3. Password strength meter
   * ---------------------------------------------------------
   * Clientside heuristic — purely informational. Server-side
   * validator is the real gate. Four bars light up as length,
   * mixed case, digits, and symbols are added.
   * ========================================================= */

  function passwordScore(value) {
    let score = 0;
    if (value.length >= 8) { score++; }
    if (/[a-z]/.test(value) && /[A-Z]/.test(value)) { score++; }
    if (/\d/.test(value)) { score++; }
    if (/[^A-Za-z0-9]/.test(value)) { score++; }
    return Math.min(score, 4);
  }

  document.querySelectorAll('[data-password-strength]').forEach(function (meter) {
    const targetId = meter.getAttribute('data-password-strength');
    const input = document.getElementById(targetId);
    if (!input) {
      return;
    }

    function update() {
      meter.setAttribute('data-score', String(passwordScore(input.value)));
    }

    input.addEventListener('input', update);
    update();
  });

  /* =========================================================
   * 4. Confirmation dialogs for destructive actions
   * ---------------------------------------------------------
   * Forms with `data-confirm="message"` require user confirmation
   * before submission. Used for delete actions where a mis-click
   * is irreversible.
   * ========================================================= */

  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      const message = form.getAttribute('data-confirm');
      if (message && !window.confirm(message)) {
        event.preventDefault();
      }
    });
  });

  /* =========================================================
   * 5. External link hardening
   * ---------------------------------------------------------
   * Any link opening in a new tab gets `rel="noopener noreferrer"`
   * to prevent the target page from accessing `window.opener` —
   * a tabnabbing attack vector.
   * ========================================================= */

  document.querySelectorAll('a[target="_blank"]').forEach(function (link) {
    if (!link.hasAttribute('rel')) {
      link.setAttribute('rel', 'noopener noreferrer');
    } else {
      const rel = link.getAttribute('rel');
      if (!rel.includes('noopener') || !rel.includes('noreferrer')) {
        link.setAttribute('rel', rel + ' noopener noreferrer');
      }
    }
  });

  /* =========================================================
   * 6. Form submission guard
   * ---------------------------------------------------------
   * Disable the submit button after click to prevent duplicate
   * submissions from double-clicks or impatient users. Re-enable
   * after 3s in case the request is slow (user might want to
   * retry). This is a UX nicety, not a security control — the
   * server handles duplicate requests idempotently or via CSRF
   * token verification.
   * ========================================================= */

  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (event.defaultPrevented) {
        return;
      }

      const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
      if (!submitBtn || submitBtn.disabled) {
        return;
      }

      submitBtn.disabled = true;
      submitBtn.dataset.originalText = submitBtn.innerHTML;
      submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Please wait…';

      // Safety net — re-enable after 3s in case the server is slow
      setTimeout(function () {
        submitBtn.disabled = false;
        if (submitBtn.dataset.originalText) {
          submitBtn.innerHTML = submitBtn.dataset.originalText;
        }
      }, 3000);
    });
  });

})();