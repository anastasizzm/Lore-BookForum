/**
 * auth.js — общая точка входа форм авторизации.
 *
 * Конкретную форму выбирает data-атрибут контейнера страницы, поэтому
 * каждый init*Page() сам завершается, если его формы нет на странице.
 */
import '../features/auth/validators.js';
import '../features/auth/password-toggle.js';
import '../features/auth/login.js';
import '../features/auth/register.js';
import '../features/auth/password-email.js';
import '../features/auth/password-reset.js';
