<section class="advisory-panel-hero">
  <div class="wrap advisory-panel-hero-inner">
    <div class="advisory-panel-hero-copy">
      <p class="eyebrow"><span class="eyebrow-mark"></span> DIU RESEARCH SOCIETY</p>
      <h1>Advisory Panel</h1>
      <p>Meet the faculty and staff who guide DIURS and support a stronger research culture at Daffodil International University.</p>
    </div>
    <div class="advisory-panel-count" aria-label="<?= count($advisoryMembers) ?> panel members">
      <strong><?= count($advisoryMembers) ?></strong>
      <span>FACULTY &amp; STAFF<br>ON THE PANEL</span>
    </div>
  </div>
</section>

<section class="advisory-panel-section section-pad">
  <div class="wrap">
    <div class="advisory-roster-heading">
      <div>
        <p class="eyebrow"><span class="eyebrow-mark"></span> THE PEOPLE BEHIND THE GUIDANCE</p>
        <h2>Meet the panel</h2>
      </div>
      <p class="advisory-roster-note">A community of educators and professionals sharing their experience with the next generation of researchers.</p>
    </div>
    <div class="advisory-panel-grid">
      <?php foreach ($advisoryMembers as $index => $member): ?>
        <article class="advisory-member-card">
          <?php if ($member['photo'] !== null): ?>
            <div class="advisory-member-photo">
              <img src="<?= $url('/advisory-panel-image/' . rawurlencode($member['photo'])) ?>" alt="Portrait of <?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?>" loading="<?= $index < 4 ? 'eager' : 'lazy' ?>">
            </div>
          <?php else: ?>
            <div class="advisory-member-photo advisory-member-photo-empty" aria-hidden="true"><span class="advisory-photo-placeholder"></span></div>
          <?php endif; ?>
          <div class="advisory-member-info">
            <h2><?= htmlspecialchars($member['name'], ENT_QUOTES, 'UTF-8') ?></h2>
            <?php foreach ($member['details'] as $detailIndex => $detail): ?>
              <p class="<?= $detailIndex === 0 ? 'advisory-member-role' : 'advisory-member-affiliation' ?>"><?= htmlspecialchars($detail, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endforeach; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
