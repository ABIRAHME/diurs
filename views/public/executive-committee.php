<section class="committee-archive-hero">
  <div class="wrap committee-archive-hero-inner">
    <div>
      <p class="eyebrow"><span class="eyebrow-mark"></span> DIU RESEARCH SOCIETY · LEADERSHIP ARCHIVE</p>
      <h1>Executive <span>Committee</span></h1>
      <p>Meet the students who have led DIURS. Choose a committee to browse its members in order.</p>
    </div>
    <?php if ($selectedCommittee !== null): ?>
      <div class="committee-archive-count" aria-label="<?= count($committeeImages) ?> member posters in <?= htmlspecialchars($selectedCommittee['title'], ENT_QUOTES, 'UTF-8') ?>">
        <strong><?= sprintf('%02d', count($committeeImages)) ?></strong>
        <span>MEMBER<br>POSTERS</span>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="committee-archive-section section-pad">
  <div class="wrap">
    <?php if ($executiveCommittees !== []): ?>
      <nav class="committee-tabs" aria-label="Choose an executive committee">
        <?php foreach ($executiveCommittees as $index => $committee): ?>
          <?php $isSelected = $selectedCommittee !== null && $committee['slug'] === $selectedCommittee['slug']; ?>
          <a class="committee-tab <?= $isSelected ? 'is-active' : '' ?>" href="<?= $url('/executive-committee/' . rawurlencode($committee['slug'])) ?>" <?= $isSelected ? 'aria-current="page"' : '' ?>>
            <span><?= sprintf('%02d', $index + 1) ?></span>
            <?= htmlspecialchars($committee['title'], ENT_QUOTES, 'UTF-8') ?>
          </a>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>

    <?php if ($selectedCommittee !== null): ?>
      <div class="committee-roster-heading">
        <div>
          <p class="eyebrow"><span class="eyebrow-mark"></span> COMMITTEE ROSTER</p>
          <h2><?= htmlspecialchars($selectedCommittee['title'], ENT_QUOTES, 'UTF-8') ?></h2>
        </div>
        <p>Profiles are shown in their numbered order. Open any poster to view it at full size.</p>
      </div>

      <?php if ($committeeImages !== []): ?>
        <div class="committee-member-grid">
          <?php foreach ($committeeImages as $index => $image): ?>
            <?php $imageUrl = $url('/executive-committee-image/' . rawurlencode($selectedCommittee['slug']) . '/' . rawurlencode($image)); ?>
            <figure class="committee-member-poster">
              <div class="committee-poster-frame">
                <img src="<?= $imageUrl ?>" alt="<?= htmlspecialchars($selectedCommittee['title'] . ' member poster ' . sprintf('%02d', $index + 1), ENT_QUOTES, 'UTF-8') ?>" loading="<?= $index < 4 ? 'eager' : 'lazy' ?>" decoding="async">
                <span class="committee-poster-number" aria-hidden="true"><?= sprintf('%02d', $index + 1) ?></span>
              </div>
            </figure>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="committee-empty-state">
          <span class="eyebrow"><span class="eyebrow-mark"></span> ARCHIVE IN PROGRESS</span>
          <h3>Member posters will appear here.</h3>
          <p>Add numbered image files to this committee’s folder and they will show up here automatically.</p>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <div class="committee-empty-state">
        <span class="eyebrow"><span class="eyebrow-mark"></span> LEADERSHIP ARCHIVE</span>
        <h3>Committee folders will appear here.</h3>
        <p>Add a committee folder with its numbered posters to start the archive.</p>
      </div>
    <?php endif; ?>
  </div>
</section>
