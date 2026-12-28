<?php
/**
 * Lifespans: two tabs, the most played artists and the most played releases (?kind=releases), like the tabs of the library. One row per item: a line from its first to its last
 * listen and a block for every month with listens, brighter the more it was played that month (against the item's own busiest
 * month). Expects $sections: kind => Overviews::lifespans() (months, startYear, startMonth, items). Sorting, summaries and the
 * month under the pointer: assets/lifespans.js.
 */
$miniBar = 'controls';   // the compact bar (app.js)
require __DIR__ . '/partials/timeline-head.php';
$lsTitles = [
    'artist' => [t('Artists'), 'artists', 'sort'],
    'release' => [t('Releases'), 'releases', 'release-sort'],
];
?>
<?php
$lsActive = ($_GET['kind'] ?? '') === 'releases' ? 'release' : 'artist';
$tabItems = ['artists' => ['/lifespans.html', t('Artists')], 'releases' => ['/lifespans.html?kind=releases', t('Releases')]];
$activeTab = $lsActive . 's';
$tabsLabel = t('Lifespans');
require __DIR__ . '/partials/tabs.php';
?>
<?php if (!$sections[$lsActive]['items']): ?>
  <section class="panel"><div class="empty-small"><?= e(t('No listens yet.')) ?></div></section>
<?php else: ?>
<?php foreach ($sections as $kind => $sec): if ($kind !== $lsActive) continue;
  [$lsTitle, $noun, $param] = $lsTitles[$kind];
  $months = $sec['months'];
  $lsYears = [];
  for ($i = 0; $i < $months; $i++) {
      if (($sec['startMonth'] - 1 + $i) % 12 === 0) {
          $lsYears[$i] = $sec['startYear'] + intdiv($sec['startMonth'] - 1 + $i, 12);
      }
  }
  $lsStride = max(1, (int)ceil(count($lsYears) / 12));
?>
<section class="panel ls-panel" data-lifespans data-noun="<?= e($noun) ?>" data-param="<?= e($param) ?>" data-months="<?= (int)$months ?>" data-start-year="<?= (int)$sec['startYear'] ?>" data-start-month="<?= (int)$sec['startMonth'] ?>">
  <div class="panel-heading">
    <div><h2><?= e(t('From first to last listen')) ?></h2><p><?= e($kind === 'release' ? t('The {n} most played releases, from first to last listen; each block is a month, brighter the more you played them', ['n' => count($sec['items'])]) : t('The {n} most played artists, from first to last listen; each block is a month, brighter the more you played them', ['n' => count($sec['items'])])) ?></p></div>
    <div class="button-group" role="group" aria-label="<?= e($kind === 'release' ? t('Order of the releases') : t('Order of the artists')) ?>" data-mini-controls>
      <button class="button" type="button" data-ls-sort="first" aria-pressed="true"><?= e(t('First listen')) ?></button>
      <button class="button" type="button" data-ls-sort="plays" aria-pressed="false"><?= e(t('Most played')) ?></button>
      <button class="button" type="button" data-ls-sort="span" aria-pressed="false"><?= e(t('Longest')) ?></button>
      <button class="button" type="button" data-ls-sort="last" aria-pressed="false"><?= e(t('Latest')) ?></button>
    </div>
  </div>
  <blockquote class="ls-summary" data-ls-summary aria-live="polite"></blockquote>
  <div class="ls-chart">
    <div class="ls-axis" aria-hidden="true">
      <?php $n = 0; foreach ($lsYears as $i => $y): if ($n++ % $lsStride !== 0) continue; ?>
      <span style="left:<?= round($i / $months * 100, 3) ?>%"><?= (int)$y ?></span>
      <?php endforeach; ?>
    </div>
    <div class="ls-lines" aria-hidden="true">
      <?php foreach ($lsYears as $i => $y): ?><i style="left:<?= round($i / $months * 100, 3) ?>%"></i><?php endforeach; ?>
    </div>
    <div class="ls-rows" data-ls-rows>
      <?php foreach ($sec['items'] as $a): $years = date('Y', $a['first']) . (date('Y', $a['first']) !== date('Y', $a['last']) ? '–' . date('Y', $a['last']) : ''); ?>
      <div class="ls-row" data-first="<?= (int)$a['first'] ?>" data-last="<?= (int)$a['last'] ?>" data-plays="<?= (int)$a['plays'] ?>" data-name="<?= e($a['name']) ?>">
        <div class="ls-name"<?= $a['sub'] !== null ? ' title="' . e($a['name'] . ' · ' . $a['sub'] . ' · ' . $years) . '"' : '' ?>><span class="ls-art"><?= art_link($a['href'], $a['art'] ?? null) ?></span><span class="ls-title"><?= link_or_text($a['href'], $a['name']) ?><?= artist_badges($a['aid'] ?? null) ?></span><small<?= $a['sub'] !== null ? ' class="ls-sub"' : '' ?>><?= e($a['sub'] ?? $years) ?><?= artist_badges($a['subAid'] ?? null) ?></small></div>
        <svg class="ls-track" viewBox="0 0 <?= (int)$months ?> 10" preserveAspectRatio="none" role="img" aria-label="<?= e(t('{name}: first listen {first}, last {last}, {listens} in {months}', ['name' => $a['name'], 'first' => ldate('M j, Y', $a['first']), 'last' => ldate('M j, Y', $a['last']), 'listens' => tn((int)$a['plays'], '{n} listen', '{n} listens'), 'months' => tn((int)$a['active'], '{n} month', '{n} months')])) ?>">
          <rect class="ls-span" x="<?= (int)$a['from'] ?>" y="4.6" width="<?= (int)$a['to'] - (int)$a['from'] + 1 ?>" height=".8"/>
          <?php foreach ($a['cells'] as $i => $c): ?><rect x="<?= (int)$i ?>" y="1" width="1" height="8" fill-opacity="<?= round(0.2 + 0.8 * ($c / $a['peak']) ** 0.7, 2) ?>" data-n="<?= (int)$c ?>"/><?php endforeach; ?>
        </svg>
        <span class="ls-plays"><?= num($a['plays']) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endforeach; ?>
<script src="<?= e(asset('lifespans.js')) ?>" defer></script>
<?php endif; ?>
