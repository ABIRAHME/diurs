<article class="wrap event-detail">
  <a href="<?= $url('/events') ?>" class="event-back">← Back to events &amp; stories</a>
  <header class="event-detail-header">
    <span class="eyebrow"><?= $publicEvent['content_type']==='success_story'?'SUCCESS STORY':'DIURS EVENT' ?></span>
    <h1><?= h($publicEvent['title']) ?></h1>
    <?php if($publicEvent['content_type']==='event'): ?><div class="event-detail-meta">
      <?php if($publicEvent['event_date']): ?><time datetime="<?= h(date(DATE_ATOM,strtotime((string)$publicEvent['event_date']))) ?>"><?= h(events_format_date((string)$publicEvent['event_date'],'l, F j, Y · g:i A')) ?></time><?php endif; ?>
      <?php if($publicEvent['venue']): ?><span><?= h($publicEvent['venue']) ?></span><?php endif; ?>
    </div><?php endif; ?>
  </header>
  <?php if($publicEventImages): ?><div class="event-gallery <?= count($publicEventImages)===1?'is-single':'is-bento' ?>" aria-label="Event photos">
    <?php foreach($publicEventImages as $index=>$image): $fullImage=events_image_url((int)$image['id']); ?><a class="event-gallery-item" href="<?= h($fullImage) ?>" data-gallery-image aria-label="View full image: <?= h((string)$image['alt_text'] ?: $publicEvent['title']) ?>"><img src="<?= h($fullImage) ?>" alt="<?= h((string)$image['alt_text'] ?: $publicEvent['title']) ?>" <?= $index>1?'loading="lazy"':'' ?> decoding="async"><span class="event-gallery-expand" aria-hidden="true">⤢</span></a><?php endforeach; ?>
  </div><?php endif; ?>
  <dialog class="event-lightbox" data-event-lightbox aria-label="Full-size event image"><button type="button" class="event-lightbox-close" data-lightbox-close aria-label="Close image" autofocus>×</button><img src="" alt="" data-lightbox-image></dialog>
  <div class="events-rich-text"><?= notices_sanitize_html((string)$publicEvent['content_html']) ?></div>
  <div class="event-detail-footer"><a href="<?= $url('/events') ?>">Explore more DIURS events and stories →</a></div>
</article>
<script src="<?= h(app_url('/public/assets/js/events-gallery.js')) ?>?v=<?= filemtime(DIURS_ROOT.'/public/assets/js/events-gallery.js') ?>" defer></script>
