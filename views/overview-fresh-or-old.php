<?php
/**
 * Fresh or old: how old each release was when first played, in age groups (Overviews::FRESH_BUCKETS, red for the freshest, through orange, yellow and cyan, to blue for the oldest): the
 * whole history as one split bar with its numbers, each year of first listens as a column, the most played releases found in their
 * release week and the oldest finds. Expects $counted, $skipped, $buckets, $years, $fresh, $old and $medianYears (Overviews::fresh()).
 */
$miniBar = 'sections';   // the compact bar (app.js)
require __DIR__ . '/partials/timeline-head.php';
use App\Services\Overviews;

$frNames = array_map('t', Overviews::FRESH_BUCKETS);
$frPct = static fn(float $v): string => t('{n}%', ['n' => $v > 0 && $v < 1 ? '<1' : (string)round($v)]);   // with its % sign
$frReleases = static fn(int $n): string => tn($n, '{n} release', '{n} releases');
$frListens = static fn(int $n): string => tn($n, '{n} listen', '{n} listens');
// Overviews::freshBucket()'s gap, in English ("57 years after") → ["57 years", "after release"], translated
$frSide = static function (string $gap): array {
    if ($gap === 'before release') return [t('Before'), t('release')];
    if ($gap === 'on release day') return [t('Release day'), ''];
    if ($gap === 'the same year') return [t('Same year'), t('as release')];
    if ($gap === 'the day after') return [tn(1, '{n} day', '{n} days'), t('after release')];
    if (preg_match('/^(\d+) (day|month|year)s? after$/', $gap, $m)) {
        $n = (int)$m[1];
        $big = ['day' => tn($n, '{n} day', '{n} days'), 'month' => tn($n, '{n} month', '{n} months'), 'year' => tn($n, '{n} year', '{n} years')][$m[2]];
        return [$big, t('after release')];
    }
    return [$gap, ''];
};
?>
<?php if ($counted === 0): ?>
  <section class="panel"><div class="empty-small"><?= th('No original release dates yet. They come from MusicBrainz with each release\'s details: run {lookup}, then {covers}, in Settings › Metadata › Releases.', ['lookup' => '<strong>' . e(t('Lookup')) . '</strong>', 'covers' => '<strong>' . e(t('Covers')) . '</strong>']) ?></div></section>
<?php else: ?>
<?php
$frShare = static fn(int $i): float => $buckets[$i] / $counted * 100;
$frYearsOld = $medianYears !== null ? max(0, (int)round($medianYears)) : null;
?>
<blockquote class="ls-summary"><?= th('You first played {week} of the releases in their release week, and {year} within a year of it; {old} were 20 years old or more.', [
    'week' => '<strong>' . e($frPct($frShare(0))) . '</strong>', 'year' => '<strong>' . e($frPct($frShare(0) + $frShare(1))) . '</strong>', 'old' => '<strong>' . e($frPct($frShare(count($buckets) - 1))) . '</strong>']) ?>
  <?php if ($frYearsOld !== null): ?><?= th('Half of them were {age} or more when you found them.', ['age' => '<strong>' . e($frYearsOld < 1 ? t('less than a year old') : tn($frYearsOld, '{n} year old', '{n} years old')) . '</strong>']) ?><?php endif; ?></blockquote>

<section class="panel fr-panel">
  <div class="panel-heading"><div><h2><?= e(t('How old when first played')) ?></h2><p><?= e(tn($counted, '{n} release with {min} tracks or more played and a known original date; compilations are left out', '{n} releases with {min} tracks or more played and a known original date; compilations are left out', ['min' => Overviews::FRESH_MIN_TRACKS])
    . ($skipped > 0 ? tn($skipped, ', and so is {n} older release first played in the first {days} days of the history (found before it, perhaps)', ', and so are {n} older releases first played in the first {days} days of the history (found before it, perhaps)', ['days' => Overviews::FRESH_SKIP_DAYS]) : '')) ?></p></div></div>
  <div class="fr-split">
    <?php foreach ($buckets as $i => $n): if ($n === 0) continue; ?><span class="fr-seg fr-b<?= $i ?>" style="width:<?= round($n / $counted * 100, 3) ?>%" data-tip="<?= e($frNames[$i]) ?>" data-tip-extra="<?= e($frReleases($n) . ' · ' . $frPct($n / $counted * 100)) ?>"></span><?php endforeach; ?>
  </div>
  <div class="fr-key">
    <?php foreach ($buckets as $i => $n): ?>
    <div><i class="fr-b<?= $i ?>"></i><span><?= e($frNames[$i]) ?></span><b><?= e($frPct($n / $counted * 100)) ?></b><small><?= e($frReleases($n)) ?></small></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="panel fr-panel">
  <div class="panel-heading"><div><h2><?= e(t('Year by year')) ?></h2><p><?= e(t('The releases first played each year, by how old they were then (bottom: the freshest)')) ?></p></div></div>
  <div class="rp-chart st-chart">
    <div class="rp-plot st-plot">
      <?php foreach ([25, 50, 75, 100] as $v): ?><span class="rp-hline" style="bottom:<?= $v ?>%"><b><?= e(t('{n}%', ['n' => $v])) ?></b></span><?php endforeach; ?>
      <div class="st-cols" style="--cols:<?= count($years) ?>">
        <?php foreach ($years as $y => $row): $sum = array_sum($row); ?>
        <div class="st-col">
          <?php foreach ($row as $i => $n): if ($n === 0) continue; ?><span class="st-seg fr-b<?= $i ?>" style="flex-grow:<?= round($n / $sum * 100, 3) ?>" data-tip="<?= e($y . ' · ' . $frNames[$i]) ?>" data-tip-extra="<?= e(tn($n, '{n} release of {total}', '{n} releases of {total}', ['total' => num($sum)]) . ' · ' . $frPct($n / $sum * 100)) ?>"></span><?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="st-axis" style="--cols:<?= count($years) ?>" aria-hidden="true">
      <?php $k = 0; $frStride = max(1, (int)ceil(count($years) / 12)); $frPhone = $frStride * max(2, (int)ceil(count($years) / 6 / $frStride)); foreach ($years as $y => $row): $i = $k++; ?><span<?= $i % $frPhone !== 0 ? ' class="st-minor"' : '' ?>><?= $i % $frStride === 0 ? (int)$y : '' ?></span><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="panel fr-panel">
  <div class="ck-artists">
    <?php foreach (['fresh' => [t('Day-one finds'), t('The most played releases first played in their release week (or before it); the bar is their listens')], 'old' => [t('Oldest finds'), t('The releases that were the oldest when first played, among those played {n} times or more; the bar is their age then', ['n' => Overviews::FRESH_OLD_MIN])]] as $part => [$h2, $p]): ?>
    <div>
      <div class="panel-heading"><div><h2><?= e($h2) ?></h2><p><?= e($p) ?></p></div></div>
      <?php
      // The bar and the number on the right are what the list is sorted by: listens for the day-one finds, age for the oldest.
      $frKey = $part === 'fresh' ? 'listens' : 'age';
      $frMax = ${$part} ? max(1, max(array_column(${$part}, $frKey))) : 1;
      ?>
      <?php if (!${$part}): ?><div class="empty-small"><?= e(t('None yet.')) ?></div><?php endif; ?>
      <div class="fr-list">
      <?php foreach (${$part} as $i => $r): [$frBig, $frSmall] = $frSide($r['gap']); ?>
      <div class="binge-row fr-row">
        <span class="binge-rank"><?= $i + 1 ?></span>
        <div class="top-art"><?= art_link($r['href'], $r['art'] ?? null) ?></div>
        <div class="top-text">
          <strong><?= link_or_text($r['href'], $r['name']) ?></strong>
          <span><?= $r['sub'] !== null ? link_or_text($r['subHref'], $r['sub']) . artist_badges($r['subAid'] ?? null) . ' · ' : '' ?><?= e(t('released {date}', ['date' => $r['released']])) ?></span>
          <span><?= th('First played {date}', ['date' => '<a href="' . e(purl('/' . date('Y-m-d', $r['first']) . '.html')) . '">' . e(ldate('j F Y', $r['first'])) . '</a>']) ?> · <?= $part === 'fresh' ? e(trim($frBig . ' ' . $frSmall)) : e($frListens((int)$r['listens'])) ?></span>
        </div>
        <?php if ($part === 'fresh'): ?>
        <div class="top-bar" title="<?= e($frListens((int)$r['listens'])) ?>"><span style="width:<?= round($r['listens'] / $frMax * 100, 2) ?>%"></span></div>
        <div class="rp-side"><span class="rp-times"><?= num($r['listens']) ?></span><span class="rp-long"><?= e(tn((int)$r['listens'], 'listen', 'listens')) ?></span></div>
        <?php else: ?>
        <div class="top-bar" title="<?= e($frBig . ' ' . $frSmall) ?>"><span style="width:<?= round(max(0, $r['age']) / $frMax * 100, 2) ?>%"></span></div>
        <div class="rp-side"><span class="rp-times"><?= e($frBig) ?></span><span class="rp-long"><?= e($frSmall) ?></span></div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
