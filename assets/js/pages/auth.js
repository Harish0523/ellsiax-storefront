import { initPublicChrome, renderAlertBanner } from '../core/components.js';
import { injectCsrfIntoForm } from '../core/csrf.js';
import { getQueryParam } from '../core/format.js';
import { AuthService } from '../services/auth.service.js';

function validatePasswordMatch(pwdInput, confirmInput) {
  if (!pwdInput || !confirmInput) return true;
  if (pwdInput.value !== confirmInput.value) {
    confirmInput.setCustomValidity('Passwords do not match.');
    return false;
  }
  confirmInput.setCustomValidity('');
  return true;
}

async function initAuthPage() {
  await initPublicChrome('');

  const mode = document.body.dataset.authMode;
  const feedbackHost = document.getElementById('auth-feedback');
  const submitBtn = document.getElementById('auth-submit-btn');

  if (mode === 'register') {
    const form = document.getElementById('business-register-form');
    const pwd = document.getElementById('reg-password');
    const confirm = document.getElementById('reg-confirm-password');
    const docInput = document.getElementById('reg-document');
    injectCsrfIntoForm(form);

    confirm.addEventListener('input', () => validatePasswordMatch(pwd, confirm));
    pwd.addEventListener('input', () => validatePasswordMatch(pwd, confirm));

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      validatePasswordMatch(pwd, confirm);

      if (docInput && docInput.files && docInput.files[0]) {
        const file = docInput.files[0];
        if (file.size > 5 * 1024 * 1024) {
          renderAlertBanner(feedbackHost, 'warning', 'Uploaded document must be 5 MB or smaller.');
          return;
        }
      }

      form.classList.add('was-validated');
      if (!form.checkValidity()) {
        renderAlertBanner(feedbackHost, 'warning', 'Please complete all required registration fields.');
        return;
      }

      const formData = new FormData(form);
      submitBtn.disabled = true;
      submitBtn.textContent = 'Submitting...';
      try {
        const res = await AuthService.register(formData);
        renderAlertBanner(
          feedbackHost,
          'success',
          res.message || 'Registration submitted. Your business account is pending review.'
        );
        form.reset();
        form.classList.remove('was-validated');
      } catch (err) {
        renderAlertBanner(feedbackHost, 'danger', err.message || 'Registration failed.');
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Submit Business Registration';
      }
    });
  }

  if (mode === 'login') {
    if (getQueryParam('loggedOut') === '1') {
      renderAlertBanner(feedbackHost, 'success', 'You have been logged out securely.');
    }
    const form = document.getElementById('business-login-form');
    injectCsrfIntoForm(form);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      form.classList.add('was-validated');
      if (!form.checkValidity()) {
        renderAlertBanner(feedbackHost, 'warning', 'Please enter your email and password.');
        return;
      }

      const fd = new FormData(form);
      submitBtn.disabled = true;
      submitBtn.textContent = 'Signing in...';
      try {
        await AuthService.login({
          email: String(fd.get('email') || '').trim(),
          password: String(fd.get('password') || ''),
        });
        window.location.href = '/business/index.html';
      } catch (err) {
        renderAlertBanner(feedbackHost, 'danger', err.message || 'Invalid credentials.');
        submitBtn.disabled = false;
        submitBtn.textContent = 'Sign In';
      }
    });
  }

  if (mode === 'forgot') {
    const form = document.getElementById('forgot-password-form');
    injectCsrfIntoForm(form);

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      form.classList.add('was-validated');
      if (!form.checkValidity()) return;

      const email = String(new FormData(form).get('email') || '').trim();
      submitBtn.disabled = true;
      submitBtn.textContent = 'Sending...';
      try {
        const res = await AuthService.forgotPassword(email);
        renderAlertBanner(feedbackHost, 'success', res.message || 'Reset link sent if account exists.');
        form.reset();
        form.classList.remove('was-validated');
      } catch (err) {
        renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to process request.');
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Send Reset Link';
      }
    });
  }

  if (mode === 'reset') {
    const form = document.getElementById('reset-password-form');
    const tokenInput = document.getElementById('reset-token');
    const emailInput = document.getElementById('reset-email');
    const pwd = document.getElementById('reset-password');
    const confirm = document.getElementById('reset-confirm-password');
    injectCsrfIntoForm(form);

    tokenInput.value = getQueryParam('token');
    if (getQueryParam('email')) {
      emailInput.value = getQueryParam('email');
    }

    confirm.addEventListener('input', () => validatePasswordMatch(pwd, confirm));
    pwd.addEventListener('input', () => validatePasswordMatch(pwd, confirm));

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      validatePasswordMatch(pwd, confirm);
      form.classList.add('was-validated');
      if (!form.checkValidity()) return;

      const fd = new FormData(form);
      submitBtn.disabled = true;
      submitBtn.textContent = 'Updating...';
      try {
        const res = await AuthService.resetPassword({
          token: String(fd.get('token') || ''),
          email: String(fd.get('email') || '').trim(),
          password: String(fd.get('password') || ''),
          passwordConfirmation: String(fd.get('passwordConfirmation') || ''),
        });
        renderAlertBanner(feedbackHost, 'success', res.message || 'Password updated. You may now log in.');
        form.reset();
        form.classList.remove('was-validated');
      } catch (err) {
        renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to reset password.');
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = 'Update Password';
      }
    });
  }
}

initAuthPage();
