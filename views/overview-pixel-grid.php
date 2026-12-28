<?php $miniBar = 'title'; require __DIR__ . '/partials/timeline-head.php'; ?>
<section class="panel">
  <div class="panel-heading"><div><h2><?= e(t('One square per day')) ?></h2><p><?= e(your_t('Weeks run left to right, oldest first; rows are Monday to Sunday. Shades rank each day against your own busy days.')) ?></p></div></div>
  <p class="px-range-note" data-px-range-note hidden></p>
  <div class="px-chart">
    <div class="px-weekdays" aria-hidden="true"><?php foreach (range(1, 7) as $d): ?><span><?= e(mb_substr(\App\I18n::ucfirst(ldate('l', gmmktime(12, 0, 0, 1, $d, 2024))), 0, 1)) ?></span><?php endforeach; ?></div>
    <div class="px-scroll" data-scroll-end>
      <div class="px-labels" style="--weeks:<?= (int)$weeks ?>">
        <?php foreach ($yearLabels as $l): ?><span class="px-year-label" style="grid-column:<?= (int)$l['col'] + 1 ?>"><?= e($l['text']) ?></span><?php endforeach; ?>
      </div>
      <div class="px-labels" style="--weeks:<?= (int)$weeks ?>">
        <?php foreach ($monthLabels as $l): ?><span class="px-month-label" style="grid-column:<?= (int)$l['col'] + 1 ?>"><?= e($l['text']) ?></span><?php endforeach; ?>
      </div>
      <div class="px-grid">
        <?php foreach ($cells as $c): ?>
          <?php if ($c === null): ?><span class="px px-blank"></span>
          <?php else: ?><a class="px px-<?= $c['ms'] ? 'ms' : (int)$c['shade'] ?>" href="<?= e(purl('/' . $c['date'] . '.html')) ?>"<?= day_cell_attrs($c) ?>></a>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  <?php require __DIR__ . '/partials/px-legend.php'; ?>
</section>
<?php require __DIR__ . '/partials/milestones.php'; ?>
