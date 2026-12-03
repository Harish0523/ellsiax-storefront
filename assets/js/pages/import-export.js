import { initPublicChrome, renderAlertBanner } from '../core/components.js';
import { clearElement, el, safeUrl } from '../core/sanitize.js';
import { updatePageSeo } from '../core/seo.js';
import { ContentService } from '../services/content.service.js';

async function initImportExportPage() {
  await initPublicChrome('import-export');

  const feedbackHost = document.getElementById('ie-feedback');
  const root = document.getElementById('ie-content-root');

  try {
    const content = await ContentService.getImportExportContent();
    if (content.pageTitle) {
      updatePageSeo({ title: content.pageTitle });
    }

    clearElement(root);

    const hero = content.hero || {};
    const heroImg = el('img', {
      src: safeUrl(hero.imageUrl, '/assets/img/import-export-logistics.jpg'),
      alt: hero.imageAlt || 'Food and grocery import/export warehouse',
      className: 'w-100 h-100',
      style: 'object-fit: cover;',
    });

    const heroSection = el('section', { className: 'row g-4 g-lg-5 align-items-center mb-5 ex-about-hero' }, [
      el('div', { className: 'col-12 col-lg-6' }, [
        el('p', { className: 'ex-kicker mb-2', text: hero.kicker || 'Switzerland & International' }),
        el('h1', { className: 'ex-about-title mb-3', text: hero.heading || 'Import & Export' }),
        el('p', { className: 'ex-hero-description mb-4', text: hero.summary || '' }),
        el('a', {
          href: '/pages/business-enquiry.html',
          className: 'btn btn-ex-primary px-4 py-2',
          text: 'Request Trade Consultation',
        }),
      ]),
      el('div', { className: 'col-12 col-lg-6' }, [
        el('div', { className: 'ex-pdp-main-img' }, heroImg),
      ]),
    ]);

    const pillarIcons = ['bi-globe2', 'bi-shield-check', 'bi-box-seam'];
    const pillarsRow = el(
      'section',
      { className: 'row g-4 mb-5' },
      (content.pillars || []).map((pillar, index) =>
        el('div', { className: 'col-12 col-md-4' }, [
          el('div', { className: 'ex-surface-card p-4 h-100' }, [
            el('span', { className: 'ex-feature-icon' }, [el('i', { className: `bi ${pillarIcons[index % pillarIcons.length]}`, 'aria-hidden': 'true' })]),
            el('h2', { className: 'h5 fw-semibold mb-2 mt-3', text: pillar.title }),
            el('p', { className: 'text-secondary mb-0 small', text: pillar.description }),
          ]),
        ])
      )
    );

    const corridorsCard = el('section', { className: 'ex-surface-card p-4 mb-5' }, [
      el('h2', { className: 'h4 mb-3', text: 'Active Trade Corridors' }),
      el(
        'div',
        { className: 'row g-3' },
        (content.corridors || []).map((corridor) =>
          el('div', { className: 'col-12 col-md-4' }, [
            el('div', { className: 'ex-corridor-item p-3 h-100' }, [
              el('h3', { className: 'h6 fw-semibold mb-1', text: corridor.region }),
              el('p', { className: 'small text-secondary mb-0', text: corridor.notes }),
            ]),
          ])
        )
      ),
      content.complianceNote
        ? el('p', { className: 'small text-secondary mt-3 mb-0 pt-3 border-top', text: content.complianceNote })
        : null,
    ]);

    const cta = content.cta || {};
    const ctaSection = el('section', { className: 'ex-trade-cta p-4 p-lg-5 d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3' }, [
      el('div', {}, [
        el('h2', { className: 'h4 mb-1', text: cta.heading || 'Business Trade Enquiry' }),
        el('p', { className: 'text-secondary mb-0', text: cta.description || '' }),
      ]),
      el('a', {
        href: safeUrl(cta.buttonHref, '/pages/business-enquiry.html'),
        className: 'btn btn-ex-primary px-4 py-2 text-nowrap',
        text: cta.buttonLabel || 'Submit Business Enquiry',
      }),
    ]);

    root.appendChild(heroSection);
    root.appendChild(pillarsRow);
    root.appendChild(corridorsCard);
    root.appendChild(ctaSection);
  } catch (err) {
    renderAlertBanner(feedbackHost, 'danger', err.message || 'Unable to load Import & Export content.');
  }
}

initImportExportPage();
