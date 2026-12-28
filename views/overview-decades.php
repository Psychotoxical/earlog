<?php
/**
 * Release decades: the listens by the year (and decade) their release first came out, a bar per release year; each year of listening
 * as a column split by decade; and the most played releases of each decade. Every decade keeps its own color (dc-cN classes).
 * Expects $listens, $dated, $decades, $years, $releaseYears, $avgAge and $median (Overviews::decades()).
 */
$miniBar = 'sections';   // the compact bar (app.js)
require __DIR__ . '/partials/timeline-head.php';
use App\Services\Overviews;

$dcSlot = static fn(int $dec): int => ((intdiv(2020 - $dec, 10) % 8) + 8) % 8 + 1;   // the decade's color, the same on every chart
$dcPct = static fn(float $v): string => t('{n}%', ['n' => $v > 0 && $v < 1 ? '<1' : (string)round($v)]);   // with its % sign
?>
<?php if ($dated === 0): ?>
  <section class="panel"><div class="empty-small"><?= th('No original release dates yet. They come from MusicBrainz with each release\'s details: run {lookup}, then {covers}, in Settings › Metadata › Releases.', ['lookup' => '<strong>' . e(t('Lookup')) . '</strong>', 'covers' => '<strong>' . e(t('Covers')) . '</strong>']) ?></div></section>
<?php else: ?>
<?php
$dcTop = $decades ? max(array_column($decades, 'listens')) : 0;
$dcLead = $decades ? array_search($dcTop, array_column($decades, 'listens', 'decade'), true) : null;
$dcYearKeys = array_keys($years);
$dcFirstY = $dcYearKeys ? $dcYearKeys[0] : null;
$dcLastY = $dcYearKeys ? end($dcYearKeys) : null;
$dcAge = static fn(?float $v): string => $v === null ? '–' : tn((int)round($v), '{n} year', '{n} years');
$dcCoverage = $listens > 0 ? $dated / $listens * 100 : 0;
$dcRY = array_keys($releaseYears);
$dcFrom = intdiv((int)$dcRY[0], 10) * 10;
$dcTo = (int)end($dcRY);
$dcSpan = $dcTo - $dcFrom + 1;
$dcMaxRY = max($releaseYears);
// a round step for the scale (1, 2, 2.5 or 5 times a power of ten), 3 to 5 lines
$dcMag = 10 ** (int)floor(log10(max(1, $dcMaxRY / 4)));
$dcStep = $dcMag;
foreach ([1, 2, 2.5, 5, 10] as $f) { if ($dcMaxRY / ($f * $dcMag) <= 5) { $dcStep = $f * $dcMag; break; } }
$dcScale = (int)(ceil($dcMaxRY / $dcStep) * $dcStep);
$dcTick = static fn(float $v): string => $v >= 1000 ? t('{n}k', ['n' => num_plain(round($v / 1000, 1))]) : (string)(int)$v;
?>
<blockquote class="ls-summary"><?= th('The music you play is, on average, {age} when you play it; half of it came out in {year} or before.', ['age' => '<strong>' . e(t('{age} old', ['age' => $dcAge($avgAge)])) . '</strong>', 'year' => '<strong>' . (int)$median . '</strong>']) ?>
  <?php if ($dcLead !== null): ?><?= th('The {decade} lead, with {share} of the listens.', ['decade' => '<strong>' . e(Overviews::decadeLabel((int)$dcLead)) . '</strong>', 'share' => e($dcPct($dcTop / $dated * 100))]) ?><?php endif; ?>
  <?php if ($dcFirstY !== null && $dcLastY !== $dcFirstY && $years[$dcFirstY]['avgAge'] !== null && $years[$dcLastY]['avgAge'] !== null): ?><?= e(t('In {first} it was {firstAge} old; in {last}, {lastAge}.', ['first' => (int)$dcFirstY, 'firstAge' => $dcAge($years[$dcFirstY]['avgAge']), 'last' => (int)$dcLastY, 'lastAge' => $dcAge($years[$dcLastY]['avgAge'])])) ?><?php endif; ?></blockquote>

<section class="panel dc-panel">
  <div class="panel-heading"><div><h2><?= e(t('By release year')) ?></h2><p><?= e(tn((int)$dated, 'Listens by the year the release first came out. Based on {n} listen ({share}) whose release has a known original date; compilations are left out', 'Listens by the year the release first came out. Based on {n} listens ({share}) whose release has a known original date; compilations are left out', ['share' => $dcPct($dcCoverage)])) ?></p></div></div>
  <div class="rp-chart dc-chart">
    <div class="rp-plot dc-plot">
      <?php for ($v = $dcStep; $v <= $dcScale; $v += $dcStep): ?><span class="rp-hline" style="bottom:<?= round($v / $dcScale * 100, 3) ?>%"><b><?= e($dcTick($v)) ?></b></span><?php endfor; ?>
      <?php foreach ($releaseYears as $ry => $n): $dec = Overviews::decadeOf((int)$ry); ?><span class="dc-bar dc-c<?= $dcSlot($dec) ?>" style="left:<?= round(((int)$ry - $dcFrom) / $dcSpan * 100, 3) ?>%;width:<?= round(100 / $dcSpan, 3) ?>%;height:<?= round($n / $dcScale * 100, 2) ?>%" data-tip="<?= e(t('Released in {year}', ['year' => $ry])) ?>" data-n="<?= (int)$n ?>"></span><?php endforeach; ?>
    </div>
    <div class="rp-axis" aria-hidden="true">
      <?php for ($d = $dcFrom; $d <= $dcTo; $d += $dcSpan > 90 ? 20 : 10): ?><span style="left:<?= round(($d - $dcFrom) / $dcSpan * 100, 3) ?>%"><?= $d ?></span><?php endfor; ?>
    </div>
  </div>
  <div class="dc-legend">
    <?php foreach ($decades as $dec => $d): ?><span><i class="dc-c<?= $dcSlot((int)$dec) ?>"></i><?= e(Overviews::decadeLabel((int)$dec)) ?></span><?php endforeach; ?>
  </div>
</section>

<section class="panel dc-panel">
  <div class="panel-heading"><div><h2><?= e(t('Year by year')) ?></h2><p><?= e(t('Each year of listening, split by the decade the music came from (bottom: the oldest)')) ?></p></div></div>
  <div class="rp-chart st-chart">
    <div class="rp-plot st-plot">
      <?php foreach ([25, 50, 75, 100] as $v): ?><span class="rp-hline" style="bottom:<?= $v ?>%"><b><?= e(t('{n}%', ['n' => $v])) ?></b></span><?php endforeach; ?>
      <div class="st-cols" style="--cols:<?= count($years) ?>">
        <?php foreach ($years as $y => $row): ?>
        <div class="st-col">
          <?php foreach ($row['decades'] as $dec => $n): $share = $row['dated'] > 0 ? $n / $row['dated'] * 100 : 0; ?><span class="st-seg dc-c<?= $dcSlot((int)$dec) ?>" style="flex-grow:<?= round($share, 3) ?>" data-tip="<?= e($y . ' · ' . Overviews::decadeLabel((int)$dec)) ?>" data-n="<?= (int)$n ?>" data-tip-extra="<?= e(t('{share} of the year · music {age} old on average', ['share' => $dcPct($share), 'age' => $dcAge($row['avgAge'])])) ?>"></span><?php endforeach; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="st-axis" style="--cols:<?= count($years) ?>" aria-hidden="true">
      <?php $k = 0; $dcStride = max(1, (int)ceil(count($years) / 12)); $dcPhone = $dcStride * max(2, (int)ceil(count($years) / 6 / $dcStride)); foreach ($years as $y => $row): $i = $k++; ?><span<?= $i % $dcPhone !== 0 ? ' class="st-minor"' : '' ?>><?= $i % $dcStride === 0 ? (int)$y : '' ?></span><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="panel dc-panel">
  <div class="panel-heading"><div><h2><?= e(t('Each decade')) ?></h2><p><?= e(t('Its share of the listens and its most played releases')) ?></p></div></div>
  <?php foreach (array_reverse($decades, true) as $dec => $d): $top = $d['tops'][0] ?? null; ?>
  <div class="binge-row dc-row">
    <span class="dc-swatch dc-c<?= $dcSlot((int)$dec) ?>" aria-hidden="true"></span>
    <div class="top-art"><?= art_link($top['href'] ?? null, $top['art'] ?? null) ?></div>
    <div class="top-text">
      <strong><?= e(Overviews::decadeLabel((int)$dec)) ?></strong>
      <span><?= e(tn((int)$d['listens'], '{n} listen', '{n} listens') . ' · ' . tn((int)$d['releases'], '{n} release', '{n} releases')) ?></span>
      <?php if ($d['tops']): ?><span><?= e(t('Most played:')) ?> <?= implode(', ', array_map(static fn(array $r): string => link_or_text($r['href'], $r['name']) . ' (' . (int)$r['year'] . ')', $d['tops'])) ?></span><?php endif; ?>
    </div>
    <div class="top-bar" title="<?= e(t('{share} of the listens', ['share' => $dcPct($d['listens'] / $dated * 100)])) ?>"><span class="dc-c<?= $dcSlot((int)$dec) ?>" style="width:<?= round($d['listens'] / $dcTop * 100, 2) ?>%"></span></div>
    <div class="rp-side">
      <span class="rp-times"><?= e($dcPct($d['listens'] / $dated * 100)) ?></span>
      <span class="rp-long"><?= e(t('of listens')) ?></span>
    </div>
  </div>
  <?php endforeach; ?>
</section>
<?php endif; ?>
