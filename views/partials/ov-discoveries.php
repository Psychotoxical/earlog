<?php
/** Body of the Overview's Recent discoveries block. Expects $ovDisc (see Dashboard::discoveries()) and $ovPeriod. */
?>
<p class="ov-period-label muted"><?= e($ovPeriod['label']) ?> · <?= e(tn($ovDisc['total'], '{n} new artist', '{n} new artists')) ?></p>
<?php if (!$ovDisc['items']): ?>
  <div class="empty-small"><?= e(t('No new artist in this period.')) ?></div>
<?php else: ?>
  <div class="ov-disc-grid">
    <?php foreach ($ovDisc['items'] as $d): ?>
    <div class="ov-disc">
      <div class="ov-disc-art"><?= art_link($d['href'], $d['art'] ?? null) ?></div>
      <strong><?= link_or_text($d['href'], $d['name']) ?></strong>
      <span><?= e(tn($d['plays'], '{n} listen', '{n} listens')) ?> · <?= e(t('since {date}', ['date' => ldate(date('Y', $d['first']) === date('Y') ? 'M j' : 'M j, Y', $d['first'])])) ?></span>
    </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
