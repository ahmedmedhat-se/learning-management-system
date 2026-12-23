(function () {
    'use strict';

    document.querySelectorAll('form[novalidate]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    document.querySelectorAll('a[target="_blank"]').forEach(function (link) {
        link.setAttribute('rel', 'noopener noreferrer');
    });
})();

(function () {
  'use strict';

  document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    var targetId = button.getAttribute('data-password-toggle');
    var input = document.getElementById(targetId);
    if (!input) return;

    button.addEventListener('click', function () {
      var reveal = input.type === 'password';
      input.type = reveal ? 'text' : 'password';
      button.setAttribute('aria-pressed', String(reveal));
      button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
      var icon = button.querySelector('i');
      if (icon) {
        icon.classList.toggle('bi-eye', !reveal);
        icon.classList.toggle('bi-eye-slash', reveal);
      }
      input.focus();
    });
  });

  document.querySelectorAll('[data-password-strength]').forEach(function (meter) {
    var input = document.getElementById(meter.getAttribute('data-password-strength'));
    if (!input) return;

    function score(value) {
      var s = 0;
      if (value.length >= 8) s++;
      if (/[A-Z]/.test(value) && /[a-z]/.test(value)) s++;
      if (/\d/.test(value)) s++;
      if (/[^A-Za-z0-9]/.test(value)) s++;
      return Math.min(s, 4);
    }

    input.addEventListener('input', function () {
      var s = score(input.value);
      meter.setAttribute('data-score', String(s));
    });

    input.dispatchEvent(new Event('input'));
  });

  document.querySelectorAll('form[novalidate]').forEach(function (form) {
    var fields = form.querySelectorAll('input, textarea, select');

    function validateField(field) {
      var errorEl = field.getAttribute('aria-describedby')
        ? document.getElementById(field.getAttribute('aria-describedby').split(' ')[0])
        : null;

      var valid = field.checkValidity();
      field.setAttribute('aria-invalid', String(!valid));

      if (errorEl && errorEl.classList.contains('lms-error')) {
        errorEl.textContent = valid ? '' : (field.validationMessage || 'Please check this field.');
      }
      return valid;
    }

    fields.forEach(function (field) {
      field.addEventListener('blur', function () {
        if (field.value !== '' || field.hasAttribute('required')) {
          validateField(field);
        }
      });
    });

    form.addEventListener('submit', function (event) {
      var allValid = true;
      fields.forEach(function (field) {
        if (!validateField(field)) allValid = false;
      });

      if (!allValid) {
        event.preventDefault();
        event.stopPropagation();
        var firstInvalid = form.querySelector('[aria-invalid="true"]');
        if (firstInvalid) firstInvalid.focus();
      }

      form.classList.add('was-validated');
    });
  });
})();