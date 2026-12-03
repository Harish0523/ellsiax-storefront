import { initBusinessChrome, renderAlertBanner } from '../core/components.js';
import { injectCsrfIntoForm } from '../core/csrf.js';
import { BusinessService } from '../services/business.service.js';

async function initAccountSettings() {
  await initBusinessChrome('settings', 'Account Settings');

  const feedbackHost = document.getElementById('settings-feedback');
  const pwdForm = document.getElementById('settings-password-form');
  const prefsForm = document.getElementById('settings-prefs-form');
  const newPwd = document.getElementById('set-new-pwd');
  const confirmPwd = document.getElementById('set-confirm-pwd');

  injectCsrfIntoForm(pwdForm);
  injectCsrfIntoForm(prefsForm);

  const checkMatch = () => {
    if (newPwd.value !== confirmPwd.value) {
      confirmPwd.setCustomValidity('Passwords do not match.');
    } else {
      confirmPwd.setCustomValidity('');
    }
  };
  newPwd.addEventListener('input', checkMatch);
  confirmPwd.addEventListener('input', checkMatch);

  pwdForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    checkMatch();
    pwdForm.classList.add('was-validated');
    if (!pwdForm.checkValidity()) return;

    const fd = new FormData(pwdForm);
    try {
      const res = await BusinessService.updatePassword({
        currentPassword: String(fd.get('currentPassword') || ''),
        newPassword: String(fd.get('newPassword') || ''),
        confirmPassword: String(fd.get('confirmPassword') || ''),
      });
      renderAlertBanner(feedbackHost, 'success', res.message || 'Password updated.');
      pwdForm.reset();
      pwdForm.classList.remove('was-validated');
    } catch (err) {
      renderAlertBanner(feedbackHost, 'danger', err.message || 'Could not update password.');
    }
  });

  prefsForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    try {
      const res = await BusinessService.updatePreferences({
        orderEmails: Boolean(prefsForm.elements.orderEmails.checked),
        priceEmails: Boolean(prefsForm.elements.priceEmails.checked),
      });
      renderAlertBanner(feedbackHost, 'success', res.message || 'Preferences saved.');
    } catch (err) {
      renderAlertBanner(feedbackHost, 'danger', err.message || 'Could not save preferences.');
    }
  });
}

initAccountSettings();
