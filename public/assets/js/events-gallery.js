const lightbox = document.querySelector('[data-event-lightbox]');
const lightboxImage = lightbox?.querySelector('[data-lightbox-image]');

if (lightbox && lightboxImage) {
  document.querySelectorAll('[data-gallery-image]').forEach((link) => {
    link.addEventListener('click', (event) => {
      event.preventDefault();
      const image = link.querySelector('img');
      lightboxImage.src = link.href;
      lightboxImage.alt = image?.alt || '';
      lightbox.showModal();
    });
  });

  lightbox.querySelector('[data-lightbox-close]')?.addEventListener('click', () => lightbox.close());
  lightbox.addEventListener('click', (event) => {
    if (event.target === lightbox) lightbox.close();
  });
  lightbox.addEventListener('close', () => { lightboxImage.removeAttribute('src'); });
}
