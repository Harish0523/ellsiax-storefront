import { initBusinessChrome, renderAlertBanner } from '../core/components.js';
import { injectCsrfIntoForm } from '../core/csrf.js';
import { BusinessService } from '../services/business.service.js';

async function initBusinessProfile() {
  await initBusinessChrome('profile', 'Business Profile');

  const form = document.getElementById('business-profile-form');
  const feedbackHost = document.getElementById('profile-feedback');
  const statusLabel = document.getElementById('prof-status-label');
  const saveBtn = document.getElementById('prof-save-btn');
  injectCsrfIntoForm(form);

  try {
    const profile = await BusinessService.getProfile();
    statusLabel.textContent = `Status: ${profile.accountStatus || 'Active'}`;
    form.elements.businessName.value = profile.businessName || '';
    form.elements.registrationNumber.value = profile.registrationNumber || '';
    form.elements.contactPerson.value = profile.contactPerson || '';
    form.elements.businessType.value = profile.businessType || '';
    form.elements.email.value = profile.email || '';
    form.elements.phone.value = profile.phone || '';
    form.elements.country.value = profile.country || '';
    form.elements.city.value = profile.city || '';
    form.elements.postalCode.value = profile.postalCode || '';
    form.elements.address.value = profile.address || '';
  } catch (err) {
    renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to load business profile.');
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    form.classList.add('was-validated');
    if (!form.checkValidity()) return;

    const fd = new FormData(form);
    const payload = {
      businessName: String(fd.get('businessName') || '').trim(),
      contactPerson: String(fd.get('contactPerson') || '').trim(),
      phone: String(fd.get('phone') || '').trim(),
      country: String(fd.get('country') || '').trim(),
      city: String(fd.get('city') || '').trim(),
      postalCode: String(fd.get('postalCode') || '').trim(),
      address: String(fd.get('address') || '').trim(),
    };

    saveBtn.disabled = true;
    saveBtn.textContent = 'Saving...';
    try {
      const res = await BusinessService.updateProfile(payload);
      renderAlertBanner(feedbackHost, 'success', res.message || 'Profile updated successfully.');
    } catch (err) {
      renderAlertBanner(feedbackHost, 'danger', err.message || 'Could not update profile.');
    } finally {
      saveBtn.disabled = false;
      saveBtn.textContent = 'Save Changes';
    }
  });
}

initBusinessProfile();
