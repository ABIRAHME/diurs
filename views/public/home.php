<?php
$_SESSION['_research_challenges'] = array_filter(
    $_SESSION['_research_challenges'] ?? [],
    static fn(array $challenge): bool => ($challenge['issued_at'] ?? 0) >= time() - 1800
);
if (count($_SESSION['_research_challenges']) >= 8) {
    array_shift($_SESSION['_research_challenges']);
}
$researchLeft = random_int(3, 9);
$researchRight = random_int(3, 9);
$researchChallenge = ['id' => bin2hex(random_bytes(16)), 'question' => $researchLeft . ' + ' . $researchRight];
$_SESSION['_research_challenges'][$researchChallenge['id']] = [
    'answer' => (string) ($researchLeft + $researchRight),
    'issued_at' => time(),
];
?>
<section class="home-hero">
  <div class="hero-grid wrap">
    <div class="hero-copy">
      <p class="eyebrow"><span class="eyebrow-mark"></span> DAFFODIL INTERNATIONAL UNIVERSITY</p>
      <h1>Research begins<br>with <span>curiosity.</span></h1>
      <p class="hero-lede">A place for DIU students to learn how research works, find collaborators and turn thoughtful questions into meaningful work.</p>
      <div class="hero-actions"><a class="button" href="#introduction">Explore DIURS <span aria-hidden="true">↓</span></a><button class="button button-quiet" type="button" id="open-research-upload" aria-controls="research-upload" aria-expanded="false">Summarize a paper <span aria-hidden="true">↑</span></button></div>
      <div class="hero-note"><span class="note-rule"></span><span>Student-led · Multidisciplinary · Research-focused</span></div>
    </div>
    <div class="hero-art" aria-hidden="true">
      <div class="art-orbit orbit-one"></div><div class="art-orbit orbit-two"></div>
      <div class="art-cross cross-one"></div><div class="art-cross cross-two"></div>
      <article class="art-card art-card-back">
        <span class="art-label">FIELD NOTES / 01</span>
        <div class="art-lines"><i></i><i></i><i></i></div>
        <div class="art-chart" aria-hidden="true"><b></b><b></b><b></b><b></b><b></b><b></b><b></b></div>
      </article>
      <article class="art-card art-card-front">
        <h2 class="art-index">A QUESTION<br>CAN CHANGE<br><em>EVERYTHING.</em></h2>
        <div class="art-card-foot"><i></i>FOLLOW THE EVIDENCE</div>
      </article>
      <span class="art-dot dot-blue"></span><span class="art-dot dot-green"></span>
      <span class="art-caption">IDEAS → INQUIRY → IMPACT</span>
    </div>
    <div class="hero-bottom"><span>ESTABLISHED 2024</span><span class="hero-scroll">SCROLL TO DISCOVER <span aria-hidden="true">↓</span></span></div>
  </div>
</section>

<section class="research-upload-section" id="research-upload" aria-labelledby="research-upload-title" hidden>
  <div class="wrap research-upload-wrap">
    <div class="research-upload-card">
      <button class="research-upload-close" type="button" id="close-research-upload" aria-label="Close upload form">×</button>
      <span class="eyebrow">RESEARCH, MADE CLEARER</span>
      <h2 id="research-upload-title">Upload a paper or thesis.</h2>
      <p class="research-upload-intro">Get a plain-language summary with the purpose, methods, findings and key takeaways. Files are processed for this request and then removed.</p>
      <form id="research-upload-form" action="<?= h($url('/api/research/summarize')) ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="challenge_id" value="<?= h($researchChallenge['id']) ?>">
        <label class="research-file-drop" for="research-paper-file"><span class="research-file-icon" aria-hidden="true">↑</span><strong>Choose your research file</strong><span>PDF or TXT · maximum 10 MB</span><input id="research-paper-file" name="research_file" type="file" accept=".pdf,.txt,application/pdf,text/plain" required></label>
        <div class="research-upload-meta"><span id="research-file-name">No file selected</span><label for="research-challenge-answer">Quick check: <?= h($researchChallenge['question']) ?> =</label><input id="research-challenge-answer" name="challenge_answer" inputmode="numeric" pattern="[0-9]{1,3}" maxlength="3" required aria-label="Answer the addition question"></div>
        <div class="research-honeypot" aria-hidden="true"><label for="research-website">Leave this field empty</label><input id="research-website" name="website" tabindex="-1" autocomplete="off"></div>
        <button class="button research-submit" type="submit"><span class="research-submit-label">Summarize my file</span><span class="research-spinner" aria-hidden="true"></span></button>
      </form>
      <div class="research-result" id="research-feedback" aria-live="polite" hidden></div>
      <p class="research-privacy">Please don’t upload confidential, personal or unpublished material unless you have permission to share it with Google’s Gemini API.</p>
    </div>
  </div>
</section>
<script>
(() => {
  const section = document.getElementById('research-upload');
  const form = document.getElementById('research-upload-form');
  if (!section || !form) return;
  const open = document.getElementById('open-research-upload');
  const close = document.getElementById('close-research-upload');
  const fileInput = document.getElementById('research-paper-file');
  const fileName = document.getElementById('research-file-name');
  const result = document.getElementById('research-feedback');
  const submit = form.querySelector('.research-submit');
  const submitLabel = form.querySelector('.research-submit-label');
  open.addEventListener('click', () => { section.hidden = false; open.setAttribute('aria-expanded', 'true'); section.scrollIntoView({behavior:'smooth', block:'center'}); fileInput.focus({preventScroll:true}); });
  close.addEventListener('click', () => { section.hidden = true; open.setAttribute('aria-expanded', 'false'); open.focus(); });
  fileInput.addEventListener('change', () => { fileName.textContent = fileInput.files[0]?.name || 'No file selected'; result.hidden = true; });
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    result.hidden = true; result.className = 'research-result';
    const selectedFile = fileInput.files[0];
    if (selectedFile && selectedFile.size > 10 * 1024 * 1024) {
      result.textContent = 'This file is larger than the 10 MiB upload limit. Choose a smaller PDF or TXT file.';
      result.classList.add('is-error'); result.hidden = false; return;
    }
    submit.disabled = true; form.classList.add('is-loading'); submitLabel.textContent = 'Reading your file…';
    try {
      const response = await fetch(form.action, {method:'POST', body:new FormData(form), headers:{'Accept':'application/json'}, credentials:'same-origin'});
      let payload;
      try { payload = JSON.parse(await response.text()); }
      catch { throw new Error(`The upload server returned HTTP ${response.status} instead of JSON. If your file is under 10 MiB, check the PHP/Apache upload limits and timeout.`); }
      if (!response.ok || !payload.ok) throw new Error(payload.message || 'We couldn’t summarize this file. Please try again.');
      if (!payload.redirect_url) throw new Error('The analysis is ready, but its results page could not be opened. Please refresh and try again.');
      window.location.assign(payload.redirect_url);
      return;
    } catch (error) {
      result.textContent = error instanceof Error ? error.message : 'A network error occurred. Please try again.';
      result.classList.add('is-error');
    } finally { result.hidden = false; submit.disabled = false; form.classList.remove('is-loading'); submitLabel.textContent = 'Summarize my file'; }
  });
})();
</script>

<?php if (!empty($publishedNotices)): ?>
<section class="notices-section section-pad" id="notices" aria-labelledby="notices-title">
  <div class="wrap"><div class="notices-heading"><div><span class="eyebrow">LATEST FROM DIURS</span><h2 id="notices-title">Notices &amp; <span>announcements.</span></h2></div><span class="notices-heading-note">Updates, opportunities and ways to get involved.</span></div>
    <div class="notices-grid"><?php foreach ($publishedNotices as $notice): ?><article class="notice-card"><div class="notice-card-meta"><span><i class="notice-live-dot"></i> NOTICE</span><time datetime="<?= h(date(DATE_ATOM, strtotime((string)$notice['published_at']))) ?>"><?= h(date('M j, Y', strtotime((string)$notice['published_at']))) ?></time></div><h3><?= h($notice['title']) ?></h3><p><?= h(mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags((string)$notice['content_html'])) ?? ''), 0, 180)) ?><?= mb_strlen(trim(strip_tags((string)$notice['content_html']))) > 180 ? '…' : '' ?></p><div class="notice-card-actions"><a class="notice-read-link" href="<?= $url('/notices/'.rawurlencode((string)$notice['slug'])) ?>">Read full notice <span aria-hidden="true">→</span></a><?php if (!empty($notice['form_slug']) && !empty($notice['button_label'])): ?><a class="notice-action-link" href="<?= $url('/forms/'.rawurlencode((string)$notice['form_slug'])) ?>"><?= h($notice['button_label']) ?></a><?php elseif (!empty($notice['button_url']) && !empty($notice['button_label'])): ?><a class="notice-action-link" href="<?= h($notice['button_url']) ?>" rel="noopener noreferrer"><?= h($notice['button_label']) ?></a><?php endif; ?></div></article><?php endforeach; ?></div>
    <div class="notices-all-link-wrap"><a class="button" href="<?= $url('/notices') ?>">Show all notices <span aria-hidden="true">→</span></a></div>
  </div>
</section>
<?php endif; ?>

<section class="intro-section section-pad" id="introduction">
  <div class="wrap intro-grid">
    <div class="section-kicker"><span class="eyebrow">WELCOME TO DIURS</span><span class="kicker-line"></span><span class="kicker-number">01</span></div>
    <div class="intro-content"><h2>Where research transforms into knowledge—and knowledge drives change.</h2><div class="intro-lower"><p>Since 2024, Daffodil International University Research Society has worked to make research engaging and accessible for students. We’re here to nurture the next generation of scholars and innovators—one question, one collaboration and one discovery at a time.</p><a class="text-link" href="<?= $url('/about-us') ?>">Get to know DIURS <span aria-hidden="true">→</span></a></div></div>
    <div class="intro-aside"><span class="aside-date">EST.</span><strong>12</strong><span>MAR<br>2024</span><i class="aside-separator"></i><small>Curiosity is<br>where it starts.</small></div>
  </div>
</section>

<section class="objectives-section section-pad" id="objectives">
  <div class="wrap">
    <div class="section-heading"><div><span class="eyebrow">OUR PURPOSE</span><h2>Research is a practice.<br><span>Let’s build it together.</span></h2></div><p>We create the space, skills and connections that help student ideas grow into thoughtful research.</p></div>
    <div class="objective-grid">
      <article class="objective-card"><div class="objective-top"><span class="objective-number">01</span><span class="objective-icon icon-spark" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M16 3v8m0 10v8M3 16h8m10 0h8M6.8 6.8l5.7 5.7m7 7 5.7 5.7m0-18.4-5.7 5.7m-7 7-5.7 5.7"/><circle cx="16" cy="16" r="4"/></svg></span></div><h3>Promote a research culture</h3><p>Encourage curiosity, build a supportive environment and help students practice ethical, quality research.</p><a href="<?= $url('/about-us') ?>" aria-label="Learn more about DIURS and research culture">Learn more <span aria-hidden="true">↗</span></a></article>
      <article class="objective-card"><div class="objective-top"><span class="objective-number">02</span><span class="objective-icon icon-people" aria-hidden="true"><svg viewBox="0 0 32 32"><circle cx="12" cy="11" r="4"/><path d="M4 27v-2a8 8 0 0 1 16 0v2M21 8a4 4 0 0 1 0 8m2 3a7 7 0 0 1 5 7v1"/></svg></span></div><h3>Connect students and teachers</h3><p>Bring students and faculty together to share knowledge and take on collaborative research projects.</p><a href="<?= $url('/about-us') ?>" aria-label="Learn more about DIURS collaboration">Learn more <span aria-hidden="true">↗</span></a></article>
      <article class="objective-card"><div class="objective-top"><span class="objective-number">03</span><span class="objective-icon icon-book" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M16 8c-3-3-7-3-11-2v19c4-1 8-1 11 2m0-19c3-3 7-3 11-2v19c-4-1-8-1-11 2m0-19v19"/><path d="M8 11h4m-4 4h4m8-4h4m-4 4h4"/></svg></span></div><h3>Learn through programmes</h3><p>Build practical research skills through workshops, seminars, webinars and conversations with experts.</p><a href="<?= $url('/about-us') ?>" aria-label="Learn more about DIURS programmes">Learn more <span aria-hidden="true">↗</span></a></article>
      <article class="objective-card"><div class="objective-top"><span class="objective-number">04</span><span class="objective-icon icon-impact" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M5 26 13 18l5 4 9-12"/><path d="M19 10h8v8"/><circle cx="7" cy="8" r="2"/><circle cx="25" cy="26" r="2"/></svg></span></div><h3>Do meaningful research</h3><p>Support collaborative research that responds to real social and national challenges and creates positive impact.</p><a href="<?= $url('/about-us') ?>" aria-label="Learn more about meaningful research at DIURS">Learn more <span aria-hidden="true">↗</span></a></article>
    </div>
  </div>
</section>

<section class="community-feature section-pad" aria-labelledby="community-feature-title">
  <div class="wrap">
    <article class="community-feature-card">
      <figure class="community-feature-visual" data-scroll-reveal>
        <img src="<?= $asset('images/diurs-community-banner.jpg') ?>" alt="Students, faculty and guests gathered on stage at a Daffodil International University research event" loading="lazy">
        <figcaption>DIU RESEARCH SOCIETY <span>·</span> A COMMUNITY OF INQUIRY</figcaption>
      </figure>
      <div class="community-feature-copy">
        <span class="eyebrow eyebrow-light"><i></i> IDEAS ARE BETTER SHARED</span>
        <h2 id="community-feature-title">Curiosity brings<br><span>us together.</span></h2>
        <p>Research grows when students and faculty learn from one another, exchange ideas and make room for new questions.</p>
        <a class="button button-light" href="<?= $url('/about-us') ?>">Discover our story <span aria-hidden="true">→</span></a>
        <span class="community-feature-index" aria-hidden="true">DIURS / 2024—</span>
      </div>
    </article>
  </div>
</section>

<?php if ($partners !== []): ?>
<section class="partners-section" aria-labelledby="partners-title">
  <div class="wrap">
    <h2 id="partners-title">Our partners</h2>
    <div class="partners-marquee" aria-label="DIURS partner organizations">
      <div class="partners-track">
        <?php for ($copy = 0; $copy < 2; $copy++): ?>
          <ul class="partners-list" <?= $copy === 1 ? 'aria-hidden="true"' : '' ?>>
            <?php foreach ($partners as $partner): ?>
              <?php $partnerLabel = ucwords(str_replace(['-', '_'], ' ', pathinfo($partner, PATHINFO_FILENAME))); ?>
              <li><img src="<?= $url('/partner-image/' . rawurlencode($partner)) ?>" alt="<?= $copy === 1 ? '' : htmlspecialchars($partnerLabel . ' logo', ENT_QUOTES, 'UTF-8') ?>" loading="lazy"></li>
            <?php endforeach; ?>
          </ul>
        <?php endfor; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="feature-section">
  <div class="wrap feature-grid"><div class="feature-mark" aria-hidden="true"><span>DIURS</span><i></i><i></i><i></i><i></i><b>R</b></div><div class="feature-copy"><span class="eyebrow eyebrow-light">A COMMUNITY OF INQUIRY</span><h2>Good research grows<br>through <span>shared ideas.</span></h2><p>From the first literature review to the final presentation, DIURS helps students find guidance, develop their methods and learn alongside one another.</p><a class="button button-light" href="<?= $url('/about-us') ?>">Our story <span aria-hidden="true">→</span></a></div><span class="feature-footnote">QUESTION<br>WHAT’S POSSIBLE.</span></div>
</section>

<section class="research-story-section section-pad" aria-labelledby="research-story-title">
  <div class="wrap research-story-grid">
    <div class="research-story-copy">
      <span class="eyebrow">A SMALL, IMAGINED RESEARCH STORY</span>
      <h2 id="research-story-title">The question<br>in the <span>margin.</span></h2>
      <p class="research-story-lede">After class, a student writes one question in her notebook: why do some classmates stop speaking up?</p>
      <p>She starts small—reading what researchers already know, listening to her peers and keeping field notes. Each clue reshapes the question until it becomes something she can study, discuss and share.</p>
      <p class="research-story-close">That’s where research begins: curiosity made stronger through evidence and community.</p>
    </div>
    <div class="research-story-visual">
      <iframe src="<?= $asset('hairline/field-notes.html') ?>?theme=light&amp;play=1" title="Animated Hairline illustration of a student researcher’s field notes" loading="lazy"></iframe>
    </div>
  </div>
</section>
