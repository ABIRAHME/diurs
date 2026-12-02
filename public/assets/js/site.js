(() => {
  const toggle = document.querySelector('.menu-toggle');
  const nav = document.querySelector('.primary-nav');
  const header = document.querySelector('.site-header');
  const dropdown = document.querySelector('.nav-dropdown');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const open = toggle.getAttribute('aria-expanded') === 'true';
      toggle.setAttribute('aria-expanded', String(!open));
      toggle.setAttribute('aria-label', open ? 'Open navigation menu' : 'Close navigation menu');
      nav.classList.toggle('is-open', !open);
    });
    nav.addEventListener('click', event => {
      if (event.target.closest('a')) {
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open navigation menu');
        nav.classList.remove('is-open');
        if (dropdown) dropdown.open = false;
      }
    });
  }
  const updateHeader = () => header?.classList.toggle('is-scrolled', window.scrollY > 8);
  updateHeader();
  window.addEventListener('scroll', updateHeader, { passive: true });

  const revealItems = document.querySelectorAll('[data-scroll-reveal]');
  if (revealItems.length) {
    const showAll = window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window);
    if (showAll) {
      revealItems.forEach(item => item.classList.add('is-visible'));
    } else {
      const revealObserver = new IntersectionObserver(entries => {
        entries.forEach(entry => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            revealObserver.unobserve(entry.target);
          }
        });
      }, { threshold: 0.2 });
      revealItems.forEach(item => revealObserver.observe(item));
    }
  }

  const galleryTrack = document.querySelector('#about-gallery-track');
  if (galleryTrack) {
    const gallerySlides = [...galleryTrack.querySelectorAll('.about-gallery-slide')];
    const galleryPrev = document.querySelector('[data-gallery-prev]');
    const galleryNext = document.querySelector('[data-gallery-next]');
    const galleryCurrent = document.querySelector('[data-gallery-current]');
    const galleryProgress = document.querySelector('[data-gallery-progress]');
    const reduceGalleryMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

    const updateGallery = () => {
      if (!gallerySlides.length) return;
      const trackCenter = galleryTrack.scrollLeft + galleryTrack.clientWidth / 2;
      const currentIndex = gallerySlides.reduce((closestIndex, slide, index) => {
        const slideCenter = slide.offsetLeft + slide.offsetWidth / 2;
        const closestCenter = gallerySlides[closestIndex].offsetLeft + gallerySlides[closestIndex].offsetWidth / 2;
        return Math.abs(slideCenter - trackCenter) < Math.abs(closestCenter - trackCenter) ? index : closestIndex;
      }, 0);
      const atStart = galleryTrack.scrollLeft <= 2;
      const atEnd = galleryTrack.scrollLeft + galleryTrack.clientWidth >= galleryTrack.scrollWidth - 2;
      if (galleryCurrent) galleryCurrent.textContent = String(currentIndex + 1).padStart(2, '0');
      if (galleryProgress) galleryProgress.style.width = `${((currentIndex + 1) / gallerySlides.length) * 100}%`;
      if (galleryPrev) galleryPrev.disabled = atStart;
      if (galleryNext) galleryNext.disabled = atEnd;
    };

    const moveGallery = direction => {
      const gap = parseFloat(getComputedStyle(galleryTrack).columnGap) || 0;
      const step = gallerySlides[0].getBoundingClientRect().width + gap;
      galleryTrack.scrollBy({ left: direction * step, behavior: reduceGalleryMotion.matches ? 'auto' : 'smooth' });
    };

    galleryPrev?.addEventListener('click', () => moveGallery(-1));
    galleryNext?.addEventListener('click', () => moveGallery(1));
    galleryTrack.addEventListener('scroll', updateGallery, { passive: true });
    window.addEventListener('resize', updateGallery, { passive: true });
    updateGallery();
  }
})();
