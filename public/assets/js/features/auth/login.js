"use strict";

import { t } from '../../core/i18n.js';
import { createSubmitLock } from '../../core/submit-lock.js';
import { LoreValidators } from './validators.js';

function initLoginPage() {
  const form = document.getElementById("loginForm");
  if (!form) return;
  const submitLock = createSubmitLock(form);
  const login = document.getElementById("loginLogin");
  const password = document.getElementById("loginPassword");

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

  function validateLogin() {
    const ok = LoreValidators.isLogin(login.value);
    setError(login, "loginLoginError", ok ? "" : t("errors.validation.invalid_login"));
    return ok;
  }

  function validatePassword() {
    const ok = LoreValidators.isPassword(password.value);
    let message = "";
    if (!ok) {
      message = password.value.length < LoreValidators.PASSWORD_MIN_LENGTH
        ? t("errors.validation.password_min", { min: LoreValidators.PASSWORD_MIN_LENGTH })
        : t("errors.validation.invalid_password");
    }
    setError(password, "loginPasswordError", message);
    return ok;
  }

  login.addEventListener("input", () => { if (submitAttempted) validateLogin(); });
  password.addEventListener("input", () => { if (submitAttempted) validatePassword(); });

  form.addEventListener("submit", (event) => {
    if (submitLock.isLocked()) {
      event.preventDefault();
      return;
    }
    submitAttempted = true;
    const loginOk = validateLogin();
    const passwordOk = validatePassword();
    if (!loginOk || !passwordOk) {
      event.preventDefault();
      showErrors();
      return;
    }
    if (!submitLock.lock()) event.preventDefault();
  });
}

document.addEventListener("DOMContentLoaded", initLoginPage);