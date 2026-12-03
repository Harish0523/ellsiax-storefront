import { initPublicChrome, renderAlertBanner } from '../core/components.js';
import { injectCsrfIntoForm } from '../core/csrf.js';
import { EnquiryService } from '../services/enquiry.service.js';

async function initBusinessEnquiryPage() {
  await initPublicChrome('wholesale');

  const form = document.getElementById('business-enquiry-form');
  const feedbackHost = document.getElementById('enquiry-feedback');
  const submitBtn = document.getElementById('enq-submit-btn');

  injectCsrfIntoForm(form);

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    form.classList.add('was-validated');
    if (!form.checkValidity()) {
      renderAlertBanner(feedbackHost, 'warning', 'Please correct the highlighted fields before submitting.');
      return;
    }

    const fd = new FormData(form);
    const payload = {
      businessName: String(fd.get('businessName') || '').trim(),
      contactPerson: String(fd.get('contactPerson') || '').trim(),
      email: String(fd.get('email') || '').trim(),
      telephone: String(fd.get('telephone') || '').trim(),
      country: String(fd.get('country') || '').trim(),
      requiredProducts: String(fd.get('requiredProducts') || '').trim(),
      estimatedQuantity: String(fd.get('estimatedQuantity') || '').trim(),
      message: String(fd.get('message') || '').trim(),
    };

    submitBtn.disabled = true;
    submitBtn.textContent = 'Sending...';
    try {
      const res = await EnquiryService.submitBusinessEnquiry(payload);
      renderAlertBanner(
        feedbackHost,
        'success',
        `${res.message || 'Enquiry submitted.'} Reference: ${res.referenceId || 'Pending'}.`
      );
      form.reset();
      form.classList.remove('was-validated');
    } catch (err) {
      renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to submit enquiry.');
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Submit Enquiry';
    }
  });
}

initBusinessEnquiryPage();
