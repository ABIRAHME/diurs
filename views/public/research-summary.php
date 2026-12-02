<?php
$analysis = $researchResult['analysis'];
$coverageTotals = $analysis['coverage'] ?? ['found' => 0, 'missing' => 0, 'total' => 0];
$coveragePercent = (int) ($coverageTotals['total'] ?? 0) > 0
    ? (int) round(100 * (int) $coverageTotals['found'] / (int) $coverageTotals['total'])
    : 0;
$analysisDate = (new DateTimeImmutable('@' . (int) $researchResult['created_at']))
    ->setTimezone(new DateTimeZone('Asia/Dhaka'))
    ->format('M j, Y · g:i a');
?>
<section class="analysis-page section-pad" aria-labelledby="analysis-title">
  <div class="wrap analysis-wrap">
    <a class="analysis-back-link" href="<?= h($url('/')) ?>">← Back to DIURS home</a>
    <header class="analysis-header">
      <span class="eyebrow">DIURS RESEARCH DESK</span>
      <h1 id="analysis-title">Research paper <span>analysis.</span></h1>
      <p class="analysis-file-meta"><span class="analysis-file-symbol" aria-hidden="true">PDF</span><span><strong><?= h((string) ($researchResult['file_name'] ?? 'Research document')) ?></strong><small>Analyzed <?= h($analysisDate) ?><?= !empty($researchResult['cached']) ? ' · Reused from secure cache' : '' ?></small></span></p>
      <p class="analysis-lede">A structured, evidence-based review of the paper, with every requested literature-review detail checked below.</p>
    </header>

    <section class="analysis-score-card" aria-labelledby="coverage-title">
      <div class="analysis-score-heading"><div><span class="eyebrow">PROMPT COVERAGE</span><h2 id="coverage-title">What the paper reports</h2></div><strong class="analysis-percent"><?= $coveragePercent ?>%</strong></div>
      <div class="analysis-progress" role="progressbar" aria-label="Paper coverage" aria-valuenow="<?= $coveragePercent ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?= $coveragePercent ?>%"></span></div>
      <div class="analysis-stat-grid">
        <article class="analysis-stat is-found"><span class="analysis-stat-icon" aria-hidden="true">✓</span><span><strong><?= (int) $coverageTotals['found'] ?></strong><small>Details found</small></span></article>
        <article class="analysis-stat is-missing"><span class="analysis-stat-icon" aria-hidden="true">!</span><span><strong><?= (int) $coverageTotals['missing'] ?></strong><small>Details not reported</small></span></article>
        <article class="analysis-stat is-total"><span class="analysis-stat-icon" aria-hidden="true">≡</span><span><strong><?= (int) $coverageTotals['total'] ?></strong><small>Checks from your prompt</small></span></article>
      </div>
      <p class="analysis-score-note">“Not reported” means this analysis did not find explicit evidence for that item in the uploaded paper. It does not necessarily mean the research itself is incomplete.</p>
    </section>

    <section class="analysis-coverage" aria-labelledby="coverage-details-title">
      <div class="analysis-section-heading"><div><span class="eyebrow">ITEM-BY-ITEM REVIEW</span><h2 id="coverage-details-title">Coverage checklist</h2></div><p>Open a category to see which requested details were found and what evidence the paper provides.</p></div>
      <div class="analysis-coverage-groups">
        <?php foreach (($analysis['coverage_sections'] ?? []) as $groupIndex => $group): ?>
          <?php $groupFound = count(array_filter($group['checks'], static fn(array $check): bool => $check['status'] === 'present')); $groupMissing = count($group['checks']) - $groupFound; ?>
          <details class="analysis-coverage-group" <?= $groupIndex === 0 ? 'open' : '' ?>>
            <summary><span class="analysis-group-title"><span class="analysis-group-index"><?= sprintf('%02d', $groupIndex + 1) ?></span><strong><?= h($group['title']) ?></strong></span><span class="analysis-group-counts"><span class="coverage-count-found">✓ <?= $groupFound ?></span><span class="coverage-count-missing">! <?= $groupMissing ?></span></span></summary>
            <div class="analysis-check-grid">
              <?php foreach ($group['checks'] as $check): ?>
                <article class="analysis-check <?= $check['status'] === 'present' ? 'is-present' : 'is-missing' ?>">
                  <span class="analysis-check-status" aria-hidden="true"><?= $check['status'] === 'present' ? '✓' : '!' ?></span>
                  <div><h3><?= h($check['label']) ?></h3><p><?= h($check['evidence']) ?></p></div>
                  <span class="analysis-check-label"><?= $check['status'] === 'present' ? 'Found' : 'Missing' ?></span>
                </article>
              <?php endforeach; ?>
            </div>
          </details>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="analysis-sections" aria-labelledby="full-analysis-title">
      <div class="analysis-section-heading"><div><span class="eyebrow">FULL PAPER REVIEW</span><h2 id="full-analysis-title">Detailed analysis</h2></div><p>Use the section summaries for your literature review and comparison with related studies.</p></div>
      <div class="analysis-detail-list">
        <?php foreach (($analysis['sections'] ?? []) as $index => $section): ?>
          <details class="analysis-detail-card" <?= in_array($section['id'], ['identification', 'results_performance', 'literature_review_extraction'], true) ? 'open' : '' ?>>
            <summary><span class="analysis-detail-index"><?= sprintf('%02d', $index + 1) ?></span><strong><?= h($section['title']) ?></strong><span class="analysis-detail-toggle" aria-hidden="true">+</span></summary>
            <div class="analysis-prose"><?= research_render_markdown((string) $section['content']) ?></div>
          </details>
        <?php endforeach; ?>
      </div>
    </section>
    <div class="analysis-footer-actions"><a class="button" href="<?= h($url('/')) ?>">Analyze another paper <span aria-hidden="true">↑</span></a><span>Keep a copy of this page for your notes. Results are available in this browser session for two hours.</span></div>
  </div>
</section>
