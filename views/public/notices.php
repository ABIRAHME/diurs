<section class="notices-section section-pad notice-archive" aria-labelledby="notices-title">
  <div class="wrap">
    <a class="notice-back-link" href="<?= $url('/') ?>">← Back to home</a>
    <div class="notices-heading">
      <div><span class="eyebrow">LATEST FROM DIURS</span><h1 id="notices-title">Notices &amp; <span>announcements.</span></h1></div>
      <span class="notices-heading-note">Updates, opportunities and ways to get involved.</span>
    </div>
    <?php if ($publicNotices !== []): ?>
      <div class="notices-grid">
        <?php foreach ($publicNotices as $notice): ?>
          <?php $plainContent = trim(preg_replace('/\s+/', ' ', strip_tags((string) $notice['content_html'])) ?? ''); ?>
          <article class="notice-card">
            <div class="notice-card-meta"><span><i class="notice-live-dot"></i> NOTICE</span><time datetime="<?= h(date(DATE_ATOM, strtotime((string) $notice['published_at']))) ?>"><?= h(date('M j, Y', strtotime((string) $notice['published_at']))) ?></time></div>
            <h2><?= h($notice['title']) ?></h2>
            <p><?= h(mb_substr($plainContent, 0, 180)) ?><?= mb_strlen($plainContent) > 180 ? '…' : '' ?></p>
            <div class="notice-card-actions">
              <a class="notice-read-link" href="<?= $url('/notices/' . rawurlencode((string) $notice['slug'])) ?>">Read full notice <span aria-hidden="true">→</span></a>
              <?php if (!empty($notice['form_slug']) && !empty($notice['button_label'])): ?>
                <a class="notice-action-link" href="<?= $url('/forms/' . rawurlencode((string) $notice['form_slug'])) ?>"><?= h($notice['button_label']) ?></a>
              <?php elseif (!empty($notice['button_url']) && !empty($notice['button_label'])): ?>
                <a class="notice-action-link" href="<?= h($notice['button_url']) ?>" rel="noopener noreferrer"><?= h($notice['button_label']) ?></a>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="notice-archive-empty">There are no published notices right now. Please check back soon.</p>
    <?php endif; ?>
  </div>
</section>
