<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="theme-color" content="#f7f9fb">
  <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= $asset('css/site.css') ?>?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/css/site.css') ?>">
  <?php if (in_array($page, ['events', 'event-detail'], true)): ?><link rel="stylesheet" href="<?= $asset('css/events.css') ?>?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/css/events.css') ?>"><?php endif; ?>
  <?php if ($page === 'dynamic-form'): ?><link rel="stylesheet" href="<?= $asset('css/admin.css') ?>?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/css/admin.css') ?>"><?php endif; ?>
  <?php if ($page === 'contact'): ?><link rel="stylesheet" href="<?= $asset('css/contact.css') ?>?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/css/contact.css') ?>"><?php endif; ?>
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>
  <header class="site-header" id="top">
    <div class="header-inner">
      <a class="brand" href="<?= $url('/') ?>" aria-label="DIURS home">
        <img src="<?= $asset('images/site-logo.jpg') ?>" alt="DIU Research Society logo" width="52" height="52">
        <span class="brand-copy"><strong>DIU Research Society</strong><small>DAFFODIL INTERNATIONAL UNIVERSITY</small></span>
      </a>
      <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Open navigation menu">
        <span></span><span></span><span></span>
      </button>
      <nav class="primary-nav" id="primary-nav" aria-label="Main navigation">
        <a class="nav-link <?= $page === 'home' ? 'is-active' : '' ?>" href="<?= $url('/') ?>" <?= $page === 'home' ? 'aria-current="page"' : '' ?>>Home</a>
        <a class="nav-link <?= $page === 'about' ? 'is-active' : '' ?>" href="<?= $url('/about-us') ?>" <?= $page === 'about' ? 'aria-current="page"' : '' ?>>About</a>
        <details class="nav-dropdown">
          <summary class="nav-link nav-dropdown-toggle <?= in_array($page, ['founder-advisor', 'convener', 'advisory-panel'], true) ? 'is-active' : '' ?>">Advisory Body</summary>
          <div class="nav-dropdown-menu">
            <a href="<?= $url('/advisory-body/founder-advisor') ?>" <?= $page === 'founder-advisor' ? 'aria-current="page"' : '' ?>>Founder &amp; Advisor</a>
            <a href="<?= $url('/advisory-body/convener') ?>" <?= $page === 'convener' ? 'aria-current="page"' : '' ?>>Convener</a>
            <a href="<?= $url('/advisory-body/advisory-panel') ?>" <?= $page === 'advisory-panel' ? 'aria-current="page"' : '' ?>>Advisory Panel</a>
          </div>
        </details>
        <a class="nav-link <?= $page === 'executive-committee' ? 'is-active' : '' ?>" href="<?= $url('/executive-committee') ?>" <?= $page === 'executive-committee' ? 'aria-current="page"' : '' ?>>Executive Committee</a>
        <a class="nav-link <?= in_array($page, ['events', 'event-detail'], true) ? 'is-active' : '' ?>" href="<?= $url('/events') ?>" <?= in_array($page, ['events', 'event-detail'], true) ? 'aria-current="page"' : '' ?>>Events</a>
        <a class="nav-link <?= $page === 'contact' ? 'is-active' : '' ?>" href="<?= $url('/contact-us') ?>" <?= $page === 'contact' ? 'aria-current="page"' : '' ?>>Contact</a>
        <a class="button button-small nav-cta" href="<?= $url('/student/login') ?>">Student Portal <span aria-hidden="true">↗</span></a>
      </nav>
    </div>
  </header>

  <main id="main">
    <?php if ($page === 'home'): ?>
      <?php require __DIR__ . '/../public/home.php'; ?>
    <?php elseif ($page === 'research-summary'): ?>
      <?php require __DIR__ . '/../public/research-summary.php'; ?>
    <?php elseif ($page === 'notice'): ?>
      <?php require __DIR__ . '/../public/notice.php'; ?>
    <?php elseif ($page === 'notices'): ?>
      <?php require __DIR__ . '/../public/notices.php'; ?>
    <?php elseif ($page === 'events'): ?>
      <?php require __DIR__ . '/../public/events.php'; ?>
    <?php elseif ($page === 'event-detail'): ?>
      <?php require __DIR__ . '/../public/event-detail.php'; ?>
    <?php elseif ($page === 'about'): ?>
      <?php require __DIR__ . '/../public/about.php'; ?>
    <?php elseif ($page === 'founder-advisor'): ?>
      <?php require __DIR__ . '/../public/founder-advisor.php'; ?>
    <?php elseif ($page === 'convener'): ?>
      <?php require __DIR__ . '/../public/convener.php'; ?>
    <?php elseif ($page === 'advisory-panel'): ?>
      <?php require __DIR__ . '/../public/advisory-panel.php'; ?>
    <?php elseif ($page === 'executive-committee'): ?>
      <?php require __DIR__ . '/../public/executive-committee.php'; ?>
    <?php elseif ($page === 'contact'): ?>
      <?php require __DIR__ . '/../public/contact.php'; ?>
    <?php elseif ($page === 'dynamic-form'): ?>
      <?php require __DIR__ . '/../public/dynamic-form.php'; ?>
    <?php else: ?>
      <section class="not-found wrap"><span class="eyebrow">404 · PAGE NOT FOUND</span><h1>This page is still being researched.</h1><p>That address doesn’t lead to a page on the DIURS site.</p><a class="button" href="<?= $url('/') ?>">Back to home <span aria-hidden="true">→</span></a></section>
    <?php endif; ?>
  </main>

  <footer class="site-footer" id="contact">
    <div class="footer-main wrap">
      <div class="footer-about">
        <a class="footer-brand" href="<?= $url('/') ?>"><img src="<?= $asset('images/site-logo.jpg') ?>" alt="" width="50" height="50"><span>DIU Research Society</span></a>
        <p>A student community making research more engaging, accessible and collaborative at Daffodil International University.</p>
      </div>
      <div class="footer-links"><h2>Explore</h2><a href="<?= $url('/') ?>">Home</a><a href="<?= $url('/about-us') ?>">About DIURS</a><a href="<?= $url('/') ?>#objectives">Our objectives</a></div>
      <div class="footer-links"><h2>Get involved</h2><p>Interested in learning, collaborating or sharing an idea?</p><a class="footer-join" href="https://www.facebook.com/diuresearch" target="_blank" rel="noopener noreferrer">Join DIURS <span aria-hidden="true">↗</span></a></div>
    </div>
    <div class="footer-bottom wrap"><span>© <?= date('Y') ?> DIU Research Society</span><span>Daffodil International University · Dhaka, Bangladesh</span><span>Developer: <a class="footer-developer-link" href="https://ahmedabir.me/" target="_blank" rel="noopener noreferrer">ahmedabir.me</a></span></div>
  </footer>
  <script src="<?= $asset('js/site.js') ?>?v=<?= filemtime(dirname(__DIR__, 2) . '/public/assets/js/site.js') ?>" defer></script>
</body>
</html>
