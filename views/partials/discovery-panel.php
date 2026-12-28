<?php
/**
 * Discovery panel: share of artists / releases / tracks heard for the first time in the period, and the most played new one.
 * Expects $discovery (see Timeline::discovery), $periodName and $level; optionally $discoveryYear (+ $discoverySoFar) to title it "Discovery 2026 so far" with a link to that year. Bars are linear (width = share).
 */
$discoveryCards = [['artist', t('New artists'), '{fresh} of {total} artists played'], ['release', t('New releases'), '{fresh} of {total} releases played'], ['track', t('New tracks'), '{fresh} of {total} tracks played']];
?>
<section class="panel">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Discovery')) ?><?php if (isset($discoveryYear)): ?> <a href="<?= e(purl('/' . (int)$discoveryYear . '.html')) ?>"><?= (int)$discoveryYear ?></a><?php if (!empty($discoverySoFar)): ?> <small class="so-far"><?= e(t('so far')) ?></small><?php endif; ?><?php endif; ?></h2>
      <p><?= e($level === 'all' ? t('All-time: everything you ever played counts as new') : t('Heard for the first time in {period}', ['period' => $periodName])) ?></p>
    </div>
  </div>
  <div class="discovery-grid">
    <?php foreach ($discoveryCards as [$kind, $label, $noun]):
      $d = $discovery[$kind];
      $share = $d['pct'] >= 10 ? round($d['pct']) : round($d['pct'], 1); ?>
      <div class="discovery-card">
        <div class="discovery-stat"><span class="discovery-pct"><?= e(num_plain($share)) ?><small> %</small></span><span class="discovery-label"><?= e($label) ?></span></div>
        <div class="discovery-bar"><span style="width:<?= round($d['pct'], 3) ?>%"></span></div>
        <p class="discovery-count"><?= e(t($noun, ['fresh' => num($d['fresh']), 'total' => num($d['total'])])) ?></p>
        <div class="discovery-sub"><?= e(t('Top discovery')) ?></div>
        <?php if ($d['top'] !== null): $it = $d['top']; ?>
          <div class="discovery-top">
            <div class="top-art"><?= art_link($it['href'], $it['art'] ?? null) ?></div>
            <div class="top-text">
              <strong><?= link_or_text($it['href'], $it['name']) ?><?= artist_badges($it['aid'] ?? null) ?></strong>
              <?php if ($it['sub'] !== null && $it['sub'] !== ''): ?><span><?= link_or_text($it['subHref'], $it['sub']) ?><?= artist_badges($it['subAid'] ?? null) ?></span><?php endif; ?>
              <span><?= e(tn((int)$it['plays'], '{n} listen', '{n} listens')) ?></span>
            </div>
          </div>
        <?php else: ?>
          <div class="empty-small"><?= e(t('Nothing new in this period.')) ?></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</section>
