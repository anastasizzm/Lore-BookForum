"use strict";

import { t } from '../../core/i18n.js';
import { createSubmitLock } from '../../core/submit-lock.js';
import { LoreValidators } from './validators.js';

function initRegisterPage() {
  const form = document.getElementById("registerForm");
  if (!form) return;
  const submitLock = createSubmitLock(form);
  const email = document.getElementById("registerEmail");
  const username = document.getElementById("registerUsername");
  const name = document.getElementById("registerName");
  const surname = document.getElementById("registerSurname");
  const password = document.getElementById("registerPassword");
  const passwordConfirm = document.getElementById("registerPasswordConfirm");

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
    setError(email, "registerEmailError", ok ? "" : t("errors.validation.invalid_email"));
    return ok;
  }

  function validateUsername() {
    const ok = LoreValidators.isUsername(username.value);
    let message = "";
    if (!ok) {
      const v = username.value.trim();
      if (v.length < LoreValidators.USERNAME_MIN_LENGTH) {
        message = t("errors.validation.username_min", { min: LoreValidators.USERNAME_MIN_LENGTH });
      } else if (v.length > LoreValidators.USERNAME_MAX_LENGTH) {
        message = t("errors.validation.username_max", { max: LoreValidators.USERNAME_MAX_LENGTH });
      } else if (!/^[A-Za-z0-9_]+$/.test(v)) {
        message = t("errors.validation.username_chars");
      } else {
        message = t("errors.validation.invalid_username");
      }
    }
    setError(username, "registerUsernameError", message);
    return ok;
  }

  function validateName() {
    const ok = name.value.trim().length > 0;
    setError(name, "registerNameError", ok ? "" : t("errors.validation.name_required"));
    return ok;
  }

  function validateSurname() {
    const ok = surname.value.trim().length > 0;
    setError(surname, "registerSurnameError", ok ? "" : t("errors.validation.surname_required"));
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
    setError(password, "registerPasswordError", message);
    return ok;
  }

  function validatePasswordConfirm() {
    const ok = passwordConfirm.value !== "" && passwordConfirm.value === password.value;
    setError(passwordConfirm, "registerPasswordConfirmError", ok ? "" : t("errors.validation.passwords_different"));
    return ok;
  }

  email.addEventListener("input", () => { if (submitAttempted) validateEmail(); });
  username.addEventListener("input", () => { if (submitAttempted) validateUsername(); });
  name.addEventListener("input", () => { if (submitAttempted) validateName(); });
  surname.addEventListener("input", () => { if (submitAttempted) validateSurname(); });
  password.addEventListener("input", () => {
    if (submitAttempted) {
      validatePassword();
      if (passwordConfirm.value !== "") validatePasswordConfirm();
    }
  });
  passwordConfirm.addEventListener("input", () => { if (submitAttempted) validatePasswordConfirm(); });

  form.addEventListener("submit", (event) => {
    if (submitLock.isLocked()) {
      event.preventDefault();
      return;
    }
    submitAttempted = true;
    const emailOk    = validateEmail();
    const usernameOk = validateUsername();
    const nameOk     = validateName();
    const surnameOk  = validateSurname();
    const passwordOk = validatePassword();
    const confirmOk  = validatePasswordConfirm();
    if (!emailOk || !usernameOk || !nameOk || !surnameOk || !passwordOk || !confirmOk) {
      event.preventDefault();
      showErrors();
      return;
    }
    if (!submitLock.lock()) event.preventDefault();
  });
}

document.addEventListener("DOMContentLoaded", initRegisterPage);