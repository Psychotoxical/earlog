<?php
/**
 * Weird stats: a row of cards about the listening itself (the same on every tab), then three tabs (like the tabs of the library),
 * artists, releases (?kind=releases) and tracks (?kind=tracks), each with its cut-over point and lists of 10. Expects $general and
 * $kinds (App\Services\WeirdStats::build()).
 */
$miniBar = 'sections';   // the compact bar (app.js)
require __DIR__ . '/partials/timeline-head.php';
use App\Services\WeirdStats;

$wsActive = ['releases' => 'release', 'tracks' => 'track'][$_GET['kind'] ?? ''] ?? 'artist';
$noun = $wsActive . 's';
$wsMonth = static fn(string $ym): string => ldate('F Y', (int)strtotime($ym . '-01 12:00'));
$wsDay = static fn(string $ymd): string => ldate('M j, Y', (int)strtotime($ymd . ' 12:00'));
$wsListens = static fn(int $n): string => e(tn($n, '{n} listen', '{n} listens'));
// the texts of each kind (the words around it change with it in other languages)
$wsText = [
    'artist' => ['cut' => [t_key('{n} artist with at least {n} listen each, out of {count}'), t_key('{n} artists with at least {n} listens each, out of {count}')], 'see' => t_key('See the artists'),
        'weeks' => t_key('The artists heard in the most different weeks (Monday to Sunday)'),
        'climbers' => t_key('The biggest jumps in your all-time ranking in a single month (a first listen climbs from below all the artists heard before)'),
        'tracks' => t_key('The artists with the most different tracks played (one song on several releases counts once)'),
        'oneHit' => t_key('The most played artists with a single track played'),
        'oldies' => t_key('The oldest average listen date, of the artists with {n} listens or more'),
        'newMonths' => t_key('The months with the most artists heard for the first time, with the 3 you played most of them since'),
        'new' => [t_key('new artist'), t_key('new artists')]],
    'release' => ['cut' => [t_key('{n} release with at least {n} listen each, out of {count}'), t_key('{n} releases with at least {n} listens each, out of {count}')], 'see' => t_key('See the releases'),
        'weeks' => t_key('The releases heard in the most different weeks (Monday to Sunday)'),
        'climbers' => t_key('The biggest jumps in your all-time ranking in a single month (a first listen climbs from below all the releases heard before)'),
        'tracks' => t_key('The releases with the most different tracks played (one song on several releases counts once)'),
        'oneHit' => t_key('The most played releases with a single track played'),
        'oldies' => t_key('The oldest average listen date, of the releases with {n} listens or more'),
        'newMonths' => t_key('The months with the most releases heard for the first time, with the 3 you played most of them since'),
        'new' => [t_key('new release'), t_key('new releases')]],
    'track' => ['cut' => [t_key('{n} track with at least {n} listen each, out of {count}'), t_key('{n} tracks with at least {n} listens each, out of {count}')], 'see' => t_key('See the tracks'),
        'weeks' => t_key('The tracks heard in the most different weeks (Monday to Sunday)'),
        'climbers' => t_key('The biggest jumps in your all-time ranking in a single month (a first listen climbs from below all the tracks heard before)'),
        'oldies' => t_key('The oldest average listen date, of the tracks with {n} listens or more'),
        'newMonths' => t_key('The months with the most tracks heard for the first time, with the 3 you played most of them since'),
        'new' => [t_key('new track'), t_key('new tracks')]],
][$wsActive];
// One ranked row: picture, name (and its artist), a third line, and the number on the right with its unit
$wsRow = static function (int $i, array $r, string $value, string $unit, string $extra = ''): string {
    $out = '<div class="binge-row"><span class="binge-rank">' . ($i + 1) . '</span>'
        . '<div class="top-art">' . art_link($r['href'] ?? null, $r['art'] ?? null) . '</div><div class="top-text">'
        . '<strong>' . link_or_text($r['href'] ?? null, (string)$r['name']) . artist_badges($r['aid'] ?? null) . '</strong>';
    if (($r['sub'] ?? null) !== null) $out .= '<span>' . link_or_text($r['subHref'] ?? null, (string)$r['sub']) . artist_badges($r['subAid'] ?? null) . '</span>';
    if ($extra !== '') $out .= '<span class="ws-extra">' . $extra . '</span>';
    return $out . '</div><div class="rp-side"><span class="rp-times">' . $value . '</span><span class="rp-long">' . e($unit) . '</span></div></div>';
};
$g = $general;
?>
<?php if ($g === null || $g['first'] === null): ?>
  <section class="panel"><div class="empty-small"><?= e(t('No listens yet.')) ?></div></section>
<?php else: ?>
<div class="ws-cards">
  <a class="stat-card" href="<?= e(purl('/' . date('Y-m-d', $g['first']['ts']) . '.html')) ?>">
    <span><?= e(t('First listen')) ?></span>
    <strong><?= e(ldate('M j, Y', $g['first']['ts'])) ?></strong>
    <small class="ws-small"><?= e($g['first']['artist'] . ' – ' . $g['first']['track']) ?></small>
  </a>
  <div class="stat-card">
    <span><?= e(t('Days since the first listen')) ?></span>
    <strong><?= e(num($g['days'])) ?></strong>
    <small class="ws-small"><?= e(t('{n} of them with listens', ['n' => num($g['activeDays'])])) ?></small>
  </div>
  <a class="stat-card" href="<?= e(purl('/eddington.html')) ?>">
    <span><?= e(t('Eddington number')) ?></span>
    <strong><?= e(num($g['eddington'])) ?></strong>
    <small class="ws-small"><?= e(tn((int)$g['eddington'], '{n} day with {n} listen or more · see them', '{n} days with {n} listens or more · see them')) ?></small>
  </a>
  <?php if ($g['year'] !== null): ?>
  <a class="stat-card" href="<?= e(purl('/' . $g['year'][0] . '.html')) ?>">
    <span><?= e(t('Most popular year')) ?></span>
    <strong><?= e($g['year'][0]) ?></strong>
    <small class="ws-small"><?= $wsListens($g['year'][1]) ?></small>
  </a>
  <a class="stat-card" href="<?= e(purl('/' . $g['month'][0] . '.html')) ?>">
    <span><?= e(t('Most popular month')) ?></span>
    <strong><?= e(ldate('M Y', (int)strtotime($g['month'][0] . '-01 12:00'))) ?></strong>
    <small class="ws-small"><?= $wsListens($g['month'][1]) ?></small>
  </a>
  <a class="stat-card" href="<?= e(purl('/' . $g['day'][0] . '.html')) ?>">
    <span><?= e(t('Most popular day')) ?></span>
    <strong><?= e($wsDay($g['day'][0])) ?></strong>
    <small class="ws-small"><?= $wsListens($g['day'][1]) ?></small>
  </a>
  <?php endif; ?>
</div>
<?php
$tabItems = ['artists' => ['/weird-stats.html', t('Artists')], 'releases' => ['/weird-stats.html?kind=releases', t('Releases')], 'tracks' => ['/weird-stats.html?kind=tracks', t('Tracks')]];
$activeTab = $noun;
$tabsLabel = t('Weird stats');
require __DIR__ . '/partials/tabs.php';
$k = $kinds[$wsActive];
?>
<section class="panel ws-cut">
  <div class="panel-heading">
    <div>
      <h2><?= e(t('Cut-over point')) ?> <span class="ey-count"><?= e(num($k['cutOver'])) ?></span></h2>
      <p><?= e(tn($k['cutOver'], $wsText['cut'][0], $wsText['cut'][1], ['count' => num($k['count'])])) ?></p>
    </div>
    <?php if ($k['cutOver'] > 0): ?><a class="button subtle small" href="<?= e(purl('/cut-over.html') . ($wsActive !== 'artist' ? '?kind=' . $noun : '')) ?>"><?= e(t($wsText['see'])) ?></a><?php endif; ?>
  </div>
</section>
<?php
$wsPanels = [];
$wsPanels[] = [t('Most weeks'), t($wsText['weeks']), $k['weeks'],
    static fn(array $r): array => [e(num($r['value'])), tn($r['value'], 'week', 'weeks'), '']];
$wsPanels[] = [t('Biggest climbers'), t($wsText['climbers']), $k['climbers'],
    static fn(array $r): array => [e(num($r['value'])), tn($r['value'], 'place', 'places'), '<a href="' . e(purl('/' . $r['month'] . '.html')) . '">' . e($wsMonth($r['month'])) . '</a> · #' . e(num($r['from'])) . ' → #' . e(num($r['to']))]];
if ($wsActive !== 'track') {
    $wsPanels[] = [t('Most different tracks'), t($wsText['tracks']), $k['tracks'],
        static fn(array $r): array => [e(num($r['value'])), tn($r['value'], 'track', 'tracks'), $wsListens($r['n'])]];
    $wsPanels[] = [t('One-hit wonders'), t($wsText['oneHit']), $k['oneHit'],
        static fn(array $r): array => [e(num($r['value'])), tn($r['value'], 'listen', 'listens'), th('only {song}', ['song' => link_or_text($r['songHref'] ?? null, $r['song'])])]];
}
$wsPanels[] = [t('Golden oldies'), t($wsText['oldies'], ['n' => WeirdStats::OLDIES_MIN[$wsActive]]), $k['oldies'],
    static fn(array $r): array => [e(ldate('M Y', $r['value'])), t('average'), $wsListens($r['n'])]];
?>
<div class="top-grid ws-grid">
  <?php foreach ($wsPanels as [$h2, $p, $rows, $fmt]): ?>
  <section class="panel">
    <div class="panel-heading"><div><h2><?= e($h2) ?></h2><p><?= e($p) ?></p></div></div>
    <?php if (!$rows): ?><div class="empty-small"><?= e(t('Nothing yet.')) ?></div><?php endif; ?>
    <?php foreach ($rows as $i => $r): [$v, $unit, $extra] = $fmt($r); echo $wsRow($i, $r, $v, $unit, $extra); endforeach; ?>
  </section>
  <?php endforeach; ?>
  <section class="panel">
    <div class="panel-heading"><div><h2><?= e(t('New in a single month')) ?></h2><p><?= e(t($wsText['newMonths'])) ?></p></div></div>
    <?php if (!$k['newMonths']): ?><div class="empty-small"><?= e(t('Nothing yet.')) ?></div><?php endif; ?>
    <?php foreach ($k['newMonths'] as $i => $m): $lead = $m['names'][0] ?? null; ?>
    <div class="binge-row">
      <span class="binge-rank"><?= $i + 1 ?></span>
      <div class="top-art"><?= art_link($lead['href'] ?? null, $lead['art'] ?? null) ?></div>
      <div class="top-text">
        <strong><a href="<?= e(purl('/' . $m['month'] . '.html')) ?>"><?= e($wsMonth($m['month'])) ?></a></strong>
        <?php if ($m['names']): $links = array_map(static fn(array $r): string => link_or_text($r['href'] ?? null, (string)$r['name']), $m['names']); $last = array_pop($links); ?>
        <span class="ws-extra"><?= th('Including {names}', ['names' => $links ? th('{list} & {last}', ['list' => implode(', ', $links), 'last' => $last]) : $last]) ?></span>
        <?php endif; ?>
      </div>
      <div class="rp-side"><span class="rp-times"><?= e(num($m['value'])) ?></span><span class="rp-long"><?= e(tn($m['value'], $wsText['new'][0], $wsText['new'][1])) ?></span></div>
    </div>
    <?php endforeach; ?>
  </section>
</div>
<?php endif; ?>
