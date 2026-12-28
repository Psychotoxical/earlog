<?php
/**
 * Every year: three tabs (like the tabs of the library), artists, releases (?kind=releases) and tracks (?kind=tracks) heard in every calendar year of the
 * history, then those that missed only a few years (Overviews::EVERY_YEAR_MISSES). One row each: a cell per year, brighter the more
 * it was played that year (against the row's own busiest year), a missed year as an empty dashed cell. Expects $sections:
 * kind => Overviews::everyYear() (years, items).
 */
$miniBar = 'sections tabs';   // the compact bar (app.js), with the three tabs
require __DIR__ . '/partials/timeline-head.php';
use App\Services\Overviews;

$eyActive = ['releases' => 'release', 'tracks' => 'track'][$_GET['kind'] ?? ''] ?? 'artist';
$tabItems = ['artists' => ['/every-year.html', t('Artists')], 'releases' => ['/every-year.html?kind=releases', t('Releases')], 'tracks' => ['/every-year.html?kind=tracks', t('Tracks')]];
$activeTab = $eyActive . 's';
$tabsLabel = t('Every year');
require __DIR__ . '/partials/tabs.php';

$sec = $sections[$eyActive];
$years = $sec['years'];
$nYears = count($years);
$one = $eyActive;
$noun = $one . 's';
$current = (int)date('Y');
// "2011", "2011 & 2015", "2009, 2011 & 2015"
$eyList = static function (array $ys): string {
    $last = array_pop($ys);
    return $ys === [] ? (string)$last : t('{list} & {last}', ['list' => implode(', ', $ys), 'last' => $last]);
};
$eyWho = static fn(array $r): string => $r['sub'] !== null ? th('{name} by {artist}', ['name' => '<strong>' . e($r['name']) . '</strong>', 'artist' => e($r['sub'])]) : '<strong>' . e($r['name']) . '</strong>';
// the texts of each kind (the words around it change with it in other languages)
$eyText = [
    'artist' => ['count' => [t_key('{n} artist'), t_key('{n} artists')], 'none' => t_key('No artist was heard in every year since {year}, or missed only {n} of them.'),
        'all' => [t_key('One artist was heard in all {years} years since {year}.'), t_key('{n} artists were heard in all {years} years since {year}.')],
        'closest' => t_key('No artist was heard in all {years} years since {year}. The closest: {who}, missing only {missed}.')],
    'release' => ['count' => [t_key('{n} release'), t_key('{n} releases')], 'none' => t_key('No release was heard in every year since {year}, or missed only {n} of them.'),
        'all' => [t_key('One release was heard in all {years} years since {year}.'), t_key('{n} releases were heard in all {years} years since {year}.')],
        'closest' => t_key('No release was heard in all {years} years since {year}. The closest: {who}, missing only {missed}.')],
    'track' => ['count' => [t_key('{n} track'), t_key('{n} tracks')], 'none' => t_key('No track was heard in every year since {year}, or missed only {n} of them.'),
        'all' => [t_key('One track was heard in all {years} years since {year}.'), t_key('{n} tracks were heard in all {years} years since {year}.')],
        'closest' => t_key('No track was heard in all {years} years since {year}. The closest: {who}, missing only {missed}.')],
][$eyActive];
$groups = [];
foreach ($sec['items'] as $r) {
    $groups[count($r['missed'])][] = $r;
}
$stride = $nYears > 24 ? 2 : 1;
?>
<?php if ($nYears < 2): ?>
  <section class="panel"><div class="empty-small"><?= e(t('Come back next year: this page needs two calendar years of listens or more.')) ?></div></section>
<?php elseif ($sec['items'] === []): ?>
  <section class="panel"><div class="empty-small"><?= e(t($eyText['none'], ['year' => (int)$years[0], 'n' => Overviews::EVERY_YEAR_MISSES])) ?></div></section>
<?php else: $full = $groups[0] ?? []; $first = true; ?>
<?php foreach ($groups as $miss => $rows): ?>
<section class="panel ey-panel">
  <div class="panel-heading">
    <div>
      <h2><?= e($miss === 0 ? t('Every year') : tn($miss, 'Missed {n} year', 'Missed {n} years')) ?> <span class="ey-count"><?= e(tn(count($rows), $eyText['count'][0], $eyText['count'][1])) ?></span></h2>
      <p><?= e($miss === 0 ? t('Played in all {n} years since {year}; each cell is a year, brighter the more you played them', ['n' => $nYears, 'year' => (int)$years[0]])
          : tn($miss, 'One year without a single listen (the dashed cells); each cell is a year, brighter the more you played them', '{n} years without a single listen (the dashed cells); each cell is a year, brighter the more you played them')) ?></p>
    </div>
  </div>
  <?php if ($first): $first = false; ?>
  <blockquote class="ls-summary">
  <?php if ($full !== []): $t = $full[0]; ?>
    <?= e(tn(count($full), $eyText['all'][0], $eyText['all'][1], ['years' => $nYears, 'year' => (int)$years[0]])) ?>
    <?= thn((int)$t['total'], 'The most played: {who}, with {n} listen, {low} in its quietest year ({lowYear}) and {peak} in its busiest ({peakYear}).', 'The most played: {who}, with {n} listens, {low} in its quietest year ({lowYear}) and {peak} in its busiest ({peakYear}).', [
        'who' => $eyWho($t), 'low' => num(min($t['plays'])), 'lowYear' => (int)$years[array_search(min($t['plays']), $t['plays'], true)], 'peak' => num($t['peak']), 'peakYear' => (int)$years[array_search($t['peak'], $t['plays'], true)]]) ?>
  <?php else: $t = $sec['items'][0]; ?>
    <?= th($eyText['closest'], ['years' => $nYears, 'year' => (int)$years[0], 'who' => $eyWho($t), 'missed' => e($eyList($t['missed']))]) ?>
  <?php endif; ?>
  </blockquote>
  <?php endif; ?>
  <div class="ey-chart" style="--ey-years:<?= $nYears ?>">
    <div class="ey-row ey-axis" aria-hidden="true">
      <span></span>
      <div class="ey-cells"><?php foreach ($years as $i => $y): ?><span><?= ($nYears - 1 - $i) % $stride === 0 ? (int)$y : '' ?></span><?php endforeach; ?></div>
      <span><?= e(t('listens')) ?></span>
    </div>
    <?php foreach ($rows as $r): ?>
    <div class="ey-row">
      <div class="ls-name"<?= $r['sub'] !== null ? ' title="' . e($r['name'] . ' · ' . $r['sub']) . '"' : '' ?>><span class="ls-art"><?= art_link($r['href'], $r['art'] ?? null) ?></span><span class="ls-title"><?= link_or_text($r['href'], $r['name']) ?><?= artist_badges($r['aid'] ?? null) ?></span><small<?= $r['sub'] !== null ? ' class="ls-sub"' : '' ?>><?= e($r['sub'] ?? ($r['missed'] === [] ? t('every year') : t('not in {years}', ['years' => $eyList($r['missed'])]))) ?><?= artist_badges($r['subAid'] ?? null) ?></small></div>
      <div class="ey-cells">
        <?php foreach ($r['plays'] as $i => $c): $y = (int)$years[$i]; ?><i<?= $c === 0 ? ' class="is-miss"' : ' style="--o:' . round(0.2 + 0.8 * ($c / $r['peak']) ** 0.6, 2) . '"' ?> data-tip="<?= $y === $current ? e(t('{year} (so far)', ['year' => $y])) : $y ?>" data-n="<?= (int)$c ?>"></i><?php endforeach; ?>
      </div>
      <span class="ls-plays"><?= num($r['total']) ?></span>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
<?php endif; ?>
