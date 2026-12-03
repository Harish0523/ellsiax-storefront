import { initPublicChrome, renderAlertBanner } from '../core/components.js';
import { injectCsrfIntoForm } from '../core/csrf.js';
import { EnquiryService } from '../services/enquiry.service.js';

async function initContactPage() {
  await initPublicChrome('contact');

  const form = document.getElementById('contact-form');
  const feedbackHost = document.getElementById('contact-feedback');
  const submitBtn = document.getElementById('cnt-submit-btn');

  injectCsrfIntoForm(form);

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    form.classList.add('was-validated');
    if (!form.checkValidity()) {
      renderAlertBanner(feedbackHost, 'warning', 'Please fill out all required fields.');
      return;
    }

    const fd = new FormData(form);
    const payload = {
      name: String(fd.get('name') || '').trim(),
      email: String(fd.get('email') || '').trim(),
      phone: String(fd.get('phone') || '').trim(),
      subject: String(fd.get('subject') || '').trim(),
      message: String(fd.get('message') || '').trim(),
    };

    submitBtn.disabled = true;
    submitBtn.textContent = 'Sending...';
    try {
      const res = await EnquiryService.submitContactForm(payload);
      renderAlertBanner(feedbackHost, 'success', `${res.message || 'Message sent.'} Reference: ${res.referenceId || ''}`);
      form.reset();
      form.classList.remove('was-validated');
    } catch (err) {
      renderAlertBanner(feedbackHost, 'danger', err.message || 'Could not send message.');
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = 'Send Message';
    }
  });
}

initContactPage();
