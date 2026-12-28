<?php
/**
 * Binges: the artists, releases and tracks played most within BINGE_DAYS days in a row, one binge per item (its biggest), with a bar
 * per day. Expects $binges (Overviews::binges(): kind => list of items with plays, from, to, perDay).
 */
$miniBar = 'sections';   // the compact bar (app.js)
require __DIR__ . '/partials/timeline-head.php';
$bDays = \App\Services\Overviews::BINGE_DAYS;
$bRange = static function (string $from, string $to): string {
    $a = strtotime($from);
    $b = strtotime($to);
    if (date('Y', $a) !== date('Y', $b)) {
        return ldate('M j, Y', $a) . ' – ' . ldate('M j, Y', $b);
    }
    // the same month: Mar 3 – 9, 2026 (French 3 – 9 mars 2026); two months: Feb 28 – Mar 6, 2026 (French 28 févr. – 6 mars 2026)
    return date('n', $a) === date('n', $b) ? ldate('M j|same-month range start', $a) . ' – ' . ldate('j, Y|same-month range end', $b) : ldate('M j', $a) . ' – ' . ldate('M j, Y', $b);
};
$bTop = $binges['artist'][0] ?? null;
?>
<?php if (!array_filter($binges)): ?>
  <section class="panel"><div class="empty-small"><?= e(t('No listens yet.')) ?></div></section>
<?php else: ?>
<?php if ($bTop !== null): $peak = max($bTop['perDay']); $peakDay = array_search($peak, $bTop['perDay'], true); ?>
<?php $bVars = ['name' => '<strong>' . e($bTop['name']) . '</strong>', 'range' => e($bRange($bTop['from'], $bTop['to'])), 'perDay' => num($bTop['plays'] / $bDays),
    'peak' => num($peak), 'day' => e(ldate('l, M j', strtotime($bTop['from']) + (int)$peakDay * 86400 + 43200))]; ?>
<blockquote class="ls-summary binge-summary"><?= $peak > 0
    ? thn((int)$bTop['plays'], 'The biggest binge: {name}, {n} listen from {range}, about {perDay} a day, and {peak} on {day} alone.', 'The biggest binge: {name}, {n} listens from {range}, about {perDay} a day, and {peak} on {day} alone.', $bVars)
    : thn((int)$bTop['plays'], 'The biggest binge: {name}, {n} listen from {range}, about {perDay} a day.', 'The biggest binge: {name}, {n} listens from {range}, about {perDay} a day.', $bVars) ?></blockquote>
<?php endif; ?>
<div class="top-grid top-grid--3 binges">
  <?php foreach (['artist' => t('Artists'), 'release' => t('Releases'), 'track' => t('Tracks')] as $kind => $title): ?>
  <section class="panel">
    <div class="panel-heading"><div><h2><?= e($title) ?></h2><p><?= e(t('The most listens in {n} days in a row, one week each', ['n' => $bDays])) ?></p></div></div>
    <?php if (!$binges[$kind]): ?>
      <div class="empty-small"><?= e(t('Nothing yet.')) ?></div>
    <?php else: ?>
    <div class="binge-list">
      <?php foreach ($binges[$kind] as $i => $it): $max = max(1, max($it['perDay'])); ?>
      <div class="binge-row">
        <span class="binge-rank"><?= $i + 1 ?></span>
        <div class="top-art"><?= art_link($it['href'], $it['art'] ?? null) ?></div>
        <div class="top-text">
          <strong><?= link_or_text($it['href'], $it['name']) ?><?= artist_badges($it['aid'] ?? null) ?></strong>
          <?php if ($it['sub'] !== null): ?><span><?= link_or_text($it['subHref'], $it['sub']) ?><?= artist_badges($it['subAid'] ?? null) ?></span><?php endif; ?>
          <a class="binge-when" title="<?= e($bRange($it['from'], $it['to'])) ?>" href="<?= e(purl('/' . $it['from'] . '.html')) ?>"><?= e($bRange($it['from'], $it['to'])) ?></a>
        </div>
        <div class="binge-side">
          <span class="binge-days" aria-hidden="true">
            <?php foreach ($it['perDay'] as $k => $n): ?><i style="height:<?= $n > 0 ? max(8, (int)round($n / $max * 100)) : 0 ?>%" data-tip="<?= e(ldate('D, M j, Y', strtotime($it['from']) + $k * 86400 + 43200)) ?>" data-n="<?= (int)$n ?>"></i><?php endforeach; ?>
          </span>
          <span class="top-count"><?= num($it['plays']) ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </section>
  <?php endforeach; ?>
</div>
<?php endif; ?>
