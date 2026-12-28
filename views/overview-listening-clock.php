<?php
/**
 * Listening clock: listens by day of the week and hour (local time), as a heatmap, for the whole history or one year (listening-clock.js
 * switches; ?year= picks one), and the artists played most at night and in the morning (of the year shown). Expects $grids, $lists,
 * $nightShare and $morningShare (Overviews::clock()).
 */
$miniBar = 'title';   // the compact bar (app.js)
require __DIR__ . '/partials/timeline-head.php';
use App\Services\Overviews;

// the days in the language (Monday first: 2024-01-01 was a Monday); $ckDaysOn: "Mondays" (French "lundis"), for "You listen most on …"
$ckDays = array_map(static fn(int $d): string => \App\I18n::ucfirst(ldate('l', gmmktime(12, 0, 0, 1, 1 + $d, 2024))), range(0, 6));
$ckShort = array_map(static fn(int $d): string => \App\I18n::ucfirst(rtrim(ldate('D', gmmktime(12, 0, 0, 1, 1 + $d, 2024)), '.')), range(0, 6));
$ckDaysOn = array_map('t', [t_key('Mondays'), t_key('Tuesdays'), t_key('Wednesdays'), t_key('Thursdays'), t_key('Fridays'), t_key('Saturdays'), t_key('Sundays')]);
$ckYear = (string)($_GET['year'] ?? 'all');
if (!isset($grids[$ckYear])) $ckYear = 'all';
$ckGrid = $grids[$ckYear];
$ckAll = $grids['all'];
$ckTotal = array_sum(array_map('array_sum', $ckAll));
$ckHour = static fn(int $h): string => sprintf('%02d:00–%02d:00', $h, ($h + 1) % 24);
$ckPct = static fn(float $v): string => t('{n}%', ['n' => $v > 0 && $v < 0.01 ? '<1' : (string)round($v * 100)]);
// the whole history, for the summary: busiest slot, busiest and quietest day, busiest hour
$ckBest = [0, 0];
foreach ($ckAll as $d => $row) foreach ($row as $h => $n) if ($n > $ckAll[$ckBest[0]][$ckBest[1]]) $ckBest = [$d, $h];
$ckDayTotals = array_map('array_sum', $ckAll);
$ckHourTotals = array_map(static fn(int $h): int => array_sum(array_column($ckAll, $h)), range(0, 23));
$ckSpan = static fn(array $p): string => sprintf('%02d:00–%02d:00', $p[0], $p[1] % 24);
?>
<?php if ($ckTotal === 0): ?>
  <section class="panel"><div class="empty-small"><?= e(t('Nothing to show yet: no listens.')) ?></div></section>
<?php else: ?>
<blockquote class="ls-summary ck-summary"><?= th('You listen most on {when}.', ['when' => '<strong>' . e(t('{days} around {hour}', ['days' => $ckDaysOn[$ckBest[0]], 'hour' => sprintf('%02d:00', $ckBest[1])])) . '</strong>']) ?>
  <?= e(t('Your busiest day of the week is {busiest}, the quietest {quietest}; your busiest hour, {hour}.', ['busiest' => $ckDays[array_search(max($ckDayTotals), $ckDayTotals, true)],
    'quietest' => $ckDays[array_search(min($ckDayTotals), $ckDayTotals, true)], 'hour' => $ckHour((int)array_search(max($ckHourTotals), $ckHourTotals, true))])) ?>
  <?= e(t('{night} of your listens are at night ({nightHours}), {morning} in the morning ({morningHours}).', ['night' => $ckPct($nightShare), 'nightHours' => $ckSpan(Overviews::CLOCK_NIGHT),
    'morning' => $ckPct($morningShare), 'morningHours' => $ckSpan(Overviews::CLOCK_MORNING)])) ?></blockquote>

<section class="panel ck-panel" data-clock>
  <div class="panel-heading">
    <div><h2><?= e(t('Day and hour')) ?></h2><p data-ck-caption><?= e(t('The darker, the more you listened then')) ?></p></div>
    <select class="field-input ck-year" data-ck-year aria-label="<?= e(t('Year')) ?>">
      <option value="all"<?= $ckYear === 'all' ? ' selected' : '' ?>><?= e(t('All years')) ?></option>
      <?php foreach (array_reverse(array_keys($grids)) as $y): if ($y === 'all') continue; ?><option value="<?= e((string)$y) ?>"<?= (string)$y === $ckYear ? ' selected' : '' ?>><?= e((string)$y) ?></option><?php endforeach; ?>
    </select>
  </div>
  <?php $max = max(1, max(array_map('max', $ckGrid))); $dayTot = array_map('array_sum', $ckGrid); $hourTot = array_map(static fn(int $h): int => array_sum(array_column($ckGrid, $h)), range(0, 23)); ?>
  <div class="ck-grid" role="table" aria-label="<?= e(t('Listens by day of the week and hour')) ?>">
    <?php foreach ($ckGrid as $d => $row): ?>
    <span class="ck-day" role="rowheader"><?= e($ckShort[$d]) ?></span>
    <?php foreach ($row as $h => $n): ?><span class="ck-cell" role="cell" data-tip="<?= e(\App\I18n::ucfirst($ckDaysOn[$d]) . ', ' . $ckHour($h)) ?>" data-n="<?= (int)$n ?>" style="--v:<?= round($n / $max, 3) ?>"></span><?php endforeach; ?>
    <span class="ck-total" data-tip="<?= e(\App\I18n::ucfirst($ckDaysOn[$d])) ?>" data-n="<?= (int)$dayTot[$d] ?>"><i style="width:<?= round($dayTot[$d] / max(1, max($dayTot)) * 100, 1) ?>%"></i></span>
    <?php endforeach; ?>
    <span class="ck-day"></span>
    <?php foreach ($hourTot as $h => $n): ?><span class="ck-htotal" data-tip="<?= e(t('Every day, {hours}', ['hours' => $ckHour($h)])) ?>" data-n="<?= (int)$n ?>"><i style="height:<?= round($n / max(1, max($hourTot)) * 100, 1) ?>%"></i></span><?php endforeach; ?>
    <span></span>
    <span class="ck-day"></span>
    <?php for ($h = 0; $h < 24; $h++): ?><span class="ck-hour"><?= $h % 3 === 0 ? sprintf('%02d', $h) : '' ?></span><?php endfor; ?>
    <span></span>
  </div>
  <script type="application/json" data-ck-grids><?= json_encode($grids, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</section>

<section class="panel ck-panel">
  <?php foreach ($lists as $key => $ckLists): $key = (string)$key; $ckMin = $key === 'all' ? Overviews::CLOCK_ARTIST_MIN : Overviews::CLOCK_YEAR_ARTIST_MIN; ?>
  <div class="ck-artists" data-ck-list="<?= e($key) ?>"<?= $key !== $ckYear ? ' hidden' : '' ?>>
    <?php $ckParts = [
        'night' => [$key !== 'all' ? t('Night artists of {year}', ['year' => $key]) : t('Night artists'), Overviews::CLOCK_NIGHT,
            $key !== 'all' ? t('The biggest share of their listens at night ({hours}), for artists with {n} listens or more that year', ['hours' => $ckSpan(Overviews::CLOCK_NIGHT), 'n' => $ckMin])
                : t('The biggest share of their listens at night ({hours}), for artists with {n} listens or more', ['hours' => $ckSpan(Overviews::CLOCK_NIGHT), 'n' => $ckMin]),
            t('No artist at night.'), t_key('{hits} of {n} listen at night'), t_key('{hits} of {n} listens at night'), t('{share} of the listens at night')],
        'morning' => [$key !== 'all' ? t('Morning artists of {year}', ['year' => $key]) : t('Morning artists'), Overviews::CLOCK_MORNING,
            $key !== 'all' ? t('The biggest share of their listens in the morning ({hours}), for artists with {n} listens or more that year', ['hours' => $ckSpan(Overviews::CLOCK_MORNING), 'n' => $ckMin])
                : t('The biggest share of their listens in the morning ({hours}), for artists with {n} listens or more', ['hours' => $ckSpan(Overviews::CLOCK_MORNING), 'n' => $ckMin]),
            t('No artist in the morning.'), t_key('{hits} of {n} listen in the morning'), t_key('{hits} of {n} listens in the morning'), t('{share} of the listens in the morning')],
    ]; ?>
    <?php foreach ($ckParts as $part => [$h2, $span, $ckSub, $ckNone, $ckOne, $ckMany, $ckShareOf]): $ckRows = $ckLists[$part] ?? []; ?>
    <div>
      <div class="panel-heading"><div><h2><?= e($h2) ?></h2><p><?= e($ckSub) ?></p></div></div>
      <?php if (!$ckRows): ?><div class="empty-small"><?= e($ckNone) ?></div><?php endif; ?>
      <?php foreach ($ckRows as $i => $it): ?>
      <div class="binge-row ck-row">
        <span class="binge-rank"><?= $i + 1 ?></span>
        <div class="top-art"><?= art_link($it['href'], $it['art'] ?? null) ?></div>
        <div class="top-text">
          <strong><?= link_or_text($it['href'], $it['name']) ?><?= artist_badges($it['aid'] ?? null) ?></strong>
          <span><?= e(tn((int)$it['plays'], $ckOne, $ckMany, ['hits' => num($it['hits'])])) ?></span>
        </div>
        <div class="top-bar" title="<?= e(str_replace('{share}', $ckPct($it['share']), $ckShareOf)) ?>"><span style="width:<?= round($it['share'] * 100, 2) ?>%"></span></div>
        <span class="ck-share"><?= e($ckPct($it['share'])) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endforeach; ?>
</section>
<script src="<?= e(asset('listening-clock.js')) ?>" defer></script>
<?php endif; ?>
