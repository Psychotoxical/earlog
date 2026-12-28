<?php
/**
 * On repeat: tracks played over and over, back to back. A chart of every run (one dot per run, on the calendar, higher the longer it
 * is) and the longest run of each track. Expects $runs and $top (Overviews::onRepeat()) and $first (first listen, for the axis).
 */
$miniBar = 'title';   // the compact bar (app.js)
require __DIR__ . '/partials/timeline-head.php';
use App\Services\Overviews;

$rpNow = time();
$rpMax = $runs ? max(array_column($runs, 'n')) : Overviews::REPEAT_MIN;
$rpMin = Overviews::REPEAT_MIN;
// x: the calendar from the first listen to now; y: square root of the run length, from the minimum (bottom) to the longest (top)
$rpX = static fn(int $t): float => round(($t - $first) / max(1, $rpNow - $first) * 100, 3);
$rpY = static fn(int $n): float => $rpMax > $rpMin ? round((sqrt($n) - sqrt($rpMin)) / (sqrt($rpMax) - sqrt($rpMin)) * 100, 3) : 50.0;
$rpTicks = array_values(array_filter([3, 5, 10, 20, 50, 100, 200, 500], static fn(int $v): bool => $v >= $rpMin && $v <= $rpMax));
if (end($rpTicks) !== $rpMax && ($rpTicks === [] || $rpMax / end($rpTicks) > 1.4)) $rpTicks[] = $rpMax;
$rpYears = [];
for ($y = (int)date('Y', $first) + 1; $y <= (int)date('Y', $rpNow); $y++) {
    $rpYears[$y] = $rpX((int)strtotime($y . '-01-01 00:00'));
}
$rpStride = max(1, (int)ceil(count($rpYears) / 10));
// "18:21–21:05", or one time for a run within the same minute
$rpSpan = static fn(int $a, int $b): string => date('H:i', $a) . (date('H:i', $a) !== date('H:i', $b) ? '–' . date('H:i', $b) : '');
// How long the run lasted, between the two times shown (so 18:21–19:32 is "1 h 11"; whole days added for a run past midnight)
$rpLong = static function (int $a, int $b): string {
    $clock = static fn(int $t): int => (int)date('G', $t) * 60 + (int)date('i', $t);
    $m = intdiv($b - $a, 86400) * 1440 + (($clock($b) - $clock($a)) % 1440 + 1440) % 1440;
    if ($m < 60) return $m . ' min';
    return intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . str_pad((string)($m % 60), 2, '0', STR_PAD_LEFT) : '');
};
$rpTop = $top[0] ?? null;
?>
<?php if (!$runs): ?>
  <section class="panel"><div class="empty-small"><?= e(t('Nothing on repeat yet: no track was played {n} times in a row.', ['n' => $rpMin])) ?></div></section>
<?php else: ?>
<?php if ($rpTop !== null): ?>
<?php $rpWho = '<strong>' . e($rpTop['name']) . '</strong>'; if ($rpTop['sub'] !== null) $rpWho = th('{name} by {artist}', ['name' => $rpWho, 'artist' => e($rpTop['sub'])]);
  $rpTracks = count(array_unique(array_map(static fn(array $r): string => $r['track'] . "\0" . $r['artist'], $runs))); ?>
<blockquote class="ls-summary rp-summary"><?= th('Your record: {who}, {n} times in a row on {day}, from {from} to {to}.', ['who' => $rpWho, 'n' => num($rpTop['plays']),
    'day' => e(ldate('l, M j, Y', $rpTop['from'])), 'from' => date('H:i', $rpTop['from']), 'to' => date('H:i', $rpTop['to'])]) ?>
  <?= e(tn($rpTracks, 'In all, {n} track was played {min} times or more in a row, {runs} times.', 'In all, {n} tracks were played {min} times or more in a row, {runs} times.', ['min' => $rpMin, 'runs' => num(count($runs))])) ?></blockquote>
<?php endif; ?>
<section class="panel rp-panel">
  <div class="panel-heading"><div><h2><?= e(t('Every run')) ?></h2><p><?= e(t('Each dot is a track played {n} times or more in a row, higher the more times; click one to open that day', ['n' => $rpMin])) ?></p></div></div>
  <div class="rp-chart">
    <div class="rp-plot">
      <?php foreach ($rpTicks as $v): ?><span class="rp-hline" style="bottom:<?= $rpY($v) ?>%"><b><?= (int)$v ?>×</b></span><?php endforeach; ?>
      <?php foreach ($rpYears as $y => $x): ?><i class="rp-vline" style="left:<?= $x ?>%"></i><?php endforeach; ?>
      <?php foreach ($runs as $r): ?><a class="rp-dot<?= $r['n'] === $rpMax ? ' is-top' : '' ?>" href="<?= e(purl('/' . date('Y-m-d', $r['from']) . '.html')) ?>" style="left:<?= $rpX($r['from']) ?>%;bottom:<?= $rpY($r['n']) ?>%" data-tip="<?= e(ldate('D, M j, Y', $r['from']) . ' · ' . t('{n}× in a row', ['n' => $r['n']])) ?>" data-tip-extra="<?= e($r['artist'] . ' – ' . $r['track']) ?>" aria-label="<?= e(t('{track} by {artist}, {n} times in a row on {date}', ['track' => $r['track'], 'artist' => $r['artist'], 'n' => $r['n'], 'date' => ldate('M j, Y', $r['from'])])) ?>"></a><?php endforeach; ?>
    </div>
    <div class="rp-axis" aria-hidden="true">
      <?php $k = 0; foreach ($rpYears as $y => $x): if ($k++ % $rpStride !== 0) continue; ?><span style="left:<?= $x ?>%"><?= (int)$y ?></span><?php endforeach; ?>
    </div>
  </div>
</section>
<section class="panel rp-panel">
  <div class="panel-heading"><div><h2><?= e(t('Longest runs')) ?></h2><p><?= e(t('The {n} tracks played the most times in a row, each with its longest run', ['n' => count($top)])) ?></p></div></div>
  <div class="rp-list" style="--rp-rows:<?= (int)ceil(count($top) / 2) ?>">
    <?php foreach ($top as $i => $it): ?>
    <div class="binge-row rp-row">
      <span class="binge-rank"><?= $i + 1 ?></span>
      <div class="top-art"><?= art_link($it['href'], $it['art'] ?? null) ?></div>
      <div class="top-text">
        <strong><?= link_or_text($it['href'], $it['name']) ?><?= artist_badges($it['aid'] ?? null) ?></strong>
        <?php if ($it['sub'] !== null): ?><span><?= link_or_text($it['subHref'], $it['sub']) ?><?= artist_badges($it['subAid'] ?? null) ?></span><?php endif; ?>
        <a class="binge-when" href="<?= e(purl('/' . date('Y-m-d', $it['from']) . '.html')) ?>" title="<?= e(ldate('l, M j, Y', $it['from'])) ?>"><?= e(ldate('M j, Y', $it['from']) . ' · ' . $rpSpan($it['from'], $it['to'])) ?></a>
      </div>
      <div class="rp-side">
        <span class="rp-times"><?= (int)$it['plays'] ?>×</span>
        <span class="rp-long"><?= e($rpLong($it['from'], $it['to'])) ?></span>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
