<section class="about-hero">
  <div class="wrap about-hero-grid"><div><p class="eyebrow"><span class="eyebrow-mark"></span> ABOUT THE SOCIETY</p><h1>A research culture<br>for <span>every student.</span></h1><p class="hero-lede">We’re building a multidisciplinary home for students to learn, practice and share research at Daffodil International University.</p></div><div class="about-hero-side"><span class="side-index">DIURS / 2024—</span><div class="side-rule"></div><p>Questions open doors.<br>Research helps us<br>step through them.</p><span class="side-coordinate">23°54′ N &nbsp; 90°16′ E</span></div><div class="about-hero-foot"><span>DAFFODIL INTERNATIONAL UNIVERSITY</span><span>OUR STORY &nbsp; ↓</span></div></div>
</section>

<section class="about-story section-pad">
  <div class="wrap story-grid"><div class="section-kicker"><span class="eyebrow">WHO WE ARE</span><span class="kicker-line"></span><span class="kicker-number">01</span></div><div class="story-content"><h2>A place to begin.<br>A community to grow with.</h2><p class="story-lede">Daffodil International University Research Society (DIURS) is an official student organization of Daffodil International University, established on 12 March 2024 to promote a vibrant research culture across all departments.</p><p>The society is a multidisciplinary platform where students can learn, practice and showcase research skills through seminars, workshops, webinars, collaborative initiatives and national-level academic events.</p><div class="story-tag"><span class="tag-dot"></span> OPEN TO CURIOSITY, BUILT FOR COLLABORATION</div></div><div class="story-date"><span>THE BEGINNING</span><strong>12<span> / </span>03</strong><small>2024 &nbsp;·&nbsp; DIU</small></div></div>
</section>

<?php if ($aboutImages !== []): ?>
<section class="about-gallery" aria-labelledby="about-gallery-title">
  <div class="wrap">
    <div class="about-gallery-heading">
      <div>
        <p class="eyebrow"><span class="eyebrow-mark"></span> LIFE AT DIURS</p>
        <h2 id="about-gallery-title">Research is built <span>together.</span></h2>
        <p>People, ideas and shared moments from our community.</p>
      </div>
      <div class="about-gallery-tools">
        <span class="about-gallery-counter" aria-live="polite"><span data-gallery-current>01</span><i>/</i><?= sprintf('%02d', count($aboutImages)) ?> <small>MOMENTS</small></span>
        <div class="about-gallery-controls" aria-label="Gallery controls">
          <button type="button" data-gallery-prev aria-label="Previous image" aria-controls="about-gallery-track" <?= count($aboutImages) < 2 ? 'disabled' : '' ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
          </button>
          <button type="button" data-gallery-next aria-label="Next image" aria-controls="about-gallery-track" <?= count($aboutImages) < 2 ? 'disabled' : '' ?>>
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
          </button>
        </div>
      </div>
    </div>
    <div class="about-gallery-track" id="about-gallery-track" tabindex="0" aria-label="DIURS community photographs. Scroll or use the gallery controls to browse.">
      <?php foreach ($aboutImages as $index => $image): ?>
        <figure class="about-gallery-slide" role="group" aria-roledescription="slide" aria-label="Image <?= $index + 1 ?> of <?= count($aboutImages) ?>">
          <div class="about-gallery-image">
            <img src="<?= $url('/about-image/' . rawurlencode($image)) ?>" alt="DIURS students and faculty sharing a university community moment" loading="lazy">
            <span class="about-gallery-image-index" aria-hidden="true"><?= sprintf('%02d', $index + 1) ?></span>
          </div>
          <figcaption><span>DIU RESEARCH SOCIETY</span><i aria-hidden="true"></i><span>COMMUNITY MOMENT</span></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
    <div class="about-gallery-progress" aria-hidden="true"><span data-gallery-progress></span></div>
  </div>
</section>
<?php endif; ?>

<section class="establishment-section section-pad"><div class="wrap establishment-grid"><div class="establishment-intro"><span class="eyebrow eyebrow-light">HOW DIURS WAS ESTABLISHED</span><h2>Making space<br>for research to<br><span>start early.</span></h2><p>DIURS was founded to give students a dedicated place to discover research and prepare for the opportunities it can open.</p></div><div class="timeline"><article class="timeline-item"><span class="timeline-date">12 MAR 2024</span><span class="timeline-marker"></span><div><h3>A student research society begins</h3><p>Salman Sir founded DIURS to introduce research culture early, build methodological skills and prepare DIU students for national and international academic opportunities.</p></div></article><article class="timeline-item"><span class="timeline-date">07 MAR 2025</span><span class="timeline-marker"></span><div><h3>Executive committee approved</h3><p>The society’s executive committee was approved as DIURS continued to develop a vibrant research environment at Daffodil International University.</p></div></article><article class="timeline-item"><span class="timeline-date">TODAY & BEYOND</span><span class="timeline-marker marker-green"></span><div><h3>Growing through shared learning</h3><p>Seminars, workshops and higher-study guidance help students build confidence and take their research ambitions further.</p></div></article></div></div></section>

<section class="mission-section section-pad"><div class="wrap"><div class="section-heading mission-heading"><div><span class="eyebrow">OUR NORTH STAR</span><h2>Learn with purpose.<br><span>Contribute with care.</span></h2></div><p>We want research to feel possible and worthwhile at every stage of a student’s academic journey.</p></div><div class="mission-grid"><article class="mission-card"><span class="mission-label"><i></i> OUR MISSION</span><h3>Build the skills<br>to ask better questions.</h3><p>Introduce students to research from the early stages of their academic journey. Through well-structured programmes, build capacity in literature review, research design, data analysis, academic writing and scholarly communication.</p><span class="mission-index">01 / MISSION</span></article><article class="mission-card vision-card"><span class="mission-label"><i></i> OUR VISION</span><h3>Nurture the next<br>generation of inquiry.</h3><p>Become a leading student research hub that consistently nurtures future researchers and innovators, supports evidence-based problem solving and contributes to the national and global knowledge ecosystem in line with DIU’s values.</p><span class="mission-index">02 / VISION</span></article></div></div></section>

<section class="about-cta"><div class="wrap about-cta-inner"><div><span class="eyebrow eyebrow-light">BE PART OF THE JOURNEY</span><h2>Your ideas belong<br>in the conversation.</h2></div><a class="button button-light" href="https://www.facebook.com/diuresearch" target="_blank" rel="noopener noreferrer">Join DIURS <span aria-hidden="true">↗</span></a><span class="about-cta-symbol" aria-hidden="true">R</span></div></section>
