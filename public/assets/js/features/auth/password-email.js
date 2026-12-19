"use strict";

import { t } from '../../core/i18n.js';
import { createSubmitLock } from '../../core/submit-lock.js';
import { LoreValidators } from './validators.js';

function initPasswordEmailPage() {
  const form = document.getElementById("passwordEmailForm");
  if (!form) return;
  const submitLock = createSubmitLock(form);

  const email = document.getElementById("passwordEmail");
  let submitAttempted = false;
  const errors = {};

  function setError(input, messageId, text) {
    const invalid = text !== "";
    input.classList.toggle("form-field__input--invalid", invalid);
    input.setAttribute("aria-invalid", String(invalid));
    errors[messageId] = text;
    document.getElementById(messageId).textContent = window.Messages ? "" : text;
  }

  function showErrors() {
    const list = Object.values(errors).filter(Boolean);
    if (list.length && window.Messages) {
      window.Messages.show(list.join("\n"), { type: "error" });
    }
  }

  function validateEmail() {
    const ok = LoreValidators.isEmail(email.value);
    setError(email, "passwordEmailError", ok ? "" : t("errors.validation.invalid_email"));
    return ok;
  }

  email.addEventListener("input", () => { if (submitAttempted) validateEmail(); });

  form.addEventListener("submit", (event) => {
    if (submitLock.isLocked()) {
      event.preventDefault();
      return;
    }
    submitAttempted = true;
    if (!validateEmail()) {
      event.preventDefault();
      showErrors();
      return;
    }
    if (!submitLock.lock()) event.preventDefault();
  });
}

document.addEventListener("DOMContentLoaded", initPasswordEmailPage);