<?php
/**
 * Comebacks: two tabs (like the tabs of the library), artists and releases (?kind=releases) played again after a year or more of silence. Each has three orders of rows (the
 * longest silences, the latest returns, and the raw gaps with no rule), shown one at a time with a note on how each is counted (assets/comebacks.js; ?order=latest, ?order=gaps). Rows are
 * drawn like the lifespans: a block for every month with listens, brighter the more it was played, and the silence as a dashed
 * line. Expects $sections: kind => Overviews::comebacks() (count, months, startYear, startMonth, longest, latest).
 */
$miniBar = 'controls';   // the compact bar (app.js)
require __DIR__ . '/partials/timeline-head.php';
use App\Services\Overviews;

// The silence in years and months ("2 years 3 months"), or short for the right column ("2y 3m")
$cbLength = static function (string $from, string $to, bool $short = false): string {
    $d = (new DateTimeImmutable($from))->diff(new DateTimeImmutable($to));
    $parts = [];
    if ($d->y > 0) $parts[] = $short ? t('{n}y', ['n' => $d->y]) : tn($d->y, '{n} year', '{n} years');
    if ($d->m > 0 || $d->y === 0) $parts[] = $short ? t('{n}m', ['n' => $d->m]) : tn($d->m, '{n} month', '{n} months');
    return implode(' ', $parts);
};
// Back on the same date, whole years later: ", 20 years later to the day" ('' otherwise)
$cbToTheDay = static function (array $r): string {
    if (substr($r['last'], 5) !== substr($r['back'], 5)) return '';
    $y = (int)substr($r['back'], 0, 4) - (int)substr($r['last'], 0, 4);
    return tn($y, ', {n} year later to the day', ', {n} years later to the day');
};
$cbDate = static fn(string $ymd): string => ldate('M j, Y', strtotime($ymd . ' 12:00'));
$cbWindow = intdiv(Overviews::COMEBACK_WINDOW, 30);
$cbSoFar = static fn(array $r): bool => strtotime($r['back'] . ' 12:00') > time() - Overviews::COMEBACK_WINDOW * 86400;
$cbAfter = static fn(array $r): string => $cbSoFar($r) ? tn((int)$r['after'], '{n} listen so far', '{n} listens so far')
    : tn((int)$r['after'], '{n} listen in the next {months} months', '{n} listens in the next {months} months', ['months' => $cbWindow]);
// The name in a summary: bold, and "by the artist" for a release
$cbWho = static fn(array $r): string => $r['sub'] !== null ? th('{name} by {artist}', ['name' => '<strong>' . e($r['name']) . '</strong>', 'artist' => e($r['sub'])]) : '<strong>' . e($r['name']) . '</strong>';
$cbTitles = [
    'artist' => [t('Artists'), 'artist', 'artists', 'order'],
    'release' => [t('Releases'), 'release', 'releases', 'release-order'],
    'track' => [t('Tracks'), 'track', 'tracks', 'track-order'],
];
// The texts of each kind (each its own sentence: the words around "artist", "release" or "track" change with it in other languages)
$cbText = [
    'artist' => [
        'sub' => t('Artists you played again after a year or more; each block is a month, the dashed line is the silence'),
        'order' => t('Order of the artists'),
        'longest' => t_key('Your longest artist comeback: {who}. Not a single listen for {length} after {last}, then back on {back}, with {after}.'),
        'count' => [t_key('In all, {n} artist came back after a year or more.'), t_key('In all, {n} artists came back after a year or more.')],
        'latest' => t_key('Your latest artist comeback: {who}, back on {back} after {length} without a listen, with {after}.'),
        'latestDay' => t_key('Your latest artist comeback: {who}, back on {back}, to the day, after {length} without a listen, with {after}.'),
        'gap' => t_key('Your longest artist gap: {who}. Not a single listen between {last} and {back}: {length}{toTheDay}.'),
        'rules' => t('a silence of {gap} days or more, with at least {before} listens before it (you knew the artist) and {after} in the {window} days after the return (you really came back, not one track on shuffle)', ['gap' => \App\Services\Overviews::COMEBACK_GAP, 'before' => \App\Services\Overviews::COMEBACK_BEFORE, 'after' => \App\Services\Overviews::COMEBACK_AFTER, 'window' => \App\Services\Overviews::COMEBACK_WINDOW]),
        'howLongest' => t_key('How it is counted: {rules}. Each artist once, with its longest such silence, the longest first.'),
        'howGaps' => t_key('How it is counted: the longest time between two listens of each artist, with no other rule: one listen on each side is enough. Each artist once, with its longest gap; the silence since the last listen does not count until it ends.'),
    ],
    'release' => [
        'sub' => t('Releases you played again after a year or more; each block is a month, the dashed line is the silence'),
        'order' => t('Order of the releases'),
        'longest' => t_key('Your longest release comeback: {who}. Not a single listen for {length} after {last}, then back on {back}, with {after}.'),
        'count' => [t_key('In all, {n} release came back after a year or more.'), t_key('In all, {n} releases came back after a year or more.')],
        'latest' => t_key('Your latest release comeback: {who}, back on {back} after {length} without a listen, with {after}.'),
        'latestDay' => t_key('Your latest release comeback: {who}, back on {back}, to the day, after {length} without a listen, with {after}.'),
        'gap' => t_key('Your longest release gap: {who}. Not a single listen between {last} and {back}: {length}{toTheDay}.'),
        'rules' => t('a silence of {gap} days or more, with at least {before} listens before it (you knew the release) and {after} in the {window} days after the return (you really came back, not one track on shuffle). A short release needs fewer: as many listens on each side as the tracks of it you played, but at least {min}', ['gap' => \App\Services\Overviews::COMEBACK_GAP, 'before' => \App\Services\Overviews::COMEBACK_BEFORE, 'after' => \App\Services\Overviews::COMEBACK_AFTER, 'window' => \App\Services\Overviews::COMEBACK_WINDOW, 'min' => \App\Services\Overviews::COMEBACK_RELEASE_MIN]),
        'howLongest' => t_key('How it is counted: {rules}. Each release once, with its longest such silence, the longest first.'),
        'howGaps' => t_key('How it is counted: the longest time between two listens of each release, with no other rule: one listen on each side is enough. Each release once, with its longest gap; the silence since the last listen does not count until it ends.'),
    ],
    'track' => [
        'sub' => t('Tracks you played again after a year or more; each block is a month, the dashed line is the silence'),
        'order' => t('Order of the tracks'),
        'longest' => t_key('Your longest track comeback: {who}. Not a single listen for {length} after {last}, then back on {back}, with {after}.'),
        'count' => [t_key('In all, {n} track came back after a year or more.'), t_key('In all, {n} tracks came back after a year or more.')],
        'latest' => t_key('Your latest track comeback: {who}, back on {back} after {length} without a listen, with {after}.'),
        'latestDay' => t_key('Your latest track comeback: {who}, back on {back}, to the day, after {length} without a listen, with {after}.'),
        'gap' => t_key('Your longest track gap: {who}. Not a single listen between {last} and {back}: {length}{toTheDay}.'),
        'rules' => t('a silence of {gap} days or more, with at least {n} listens before it (you knew the track) and {n} in the {window} days after the return (you really came back to it, not once on shuffle)', ['gap' => \App\Services\Overviews::COMEBACK_GAP, 'n' => \App\Services\Overviews::COMEBACK_TRACK, 'window' => \App\Services\Overviews::COMEBACK_WINDOW]),
        'howLongest' => t_key('How it is counted: {rules}. Each track once, with its longest such silence, the longest first.'),
        'howGaps' => t_key('How it is counted: the longest time between two listens of each track, with no other rule: one listen on each side is enough. Each track once, with its longest gap; the silence since the last listen does not count until it ends.'),
    ],
];
$cbHowLabel = '<strong>' . e(t('How it is counted:')) . '</strong>';
?>
<?php
$cbActive = ['releases' => 'release', 'tracks' => 'track'][$_GET['kind'] ?? ''] ?? 'artist';
$tabItems = ['artists' => ['/comebacks.html', t('Artists')], 'releases' => ['/comebacks.html?kind=releases', t('Releases')], 'tracks' => ['/comebacks.html?kind=tracks', t('Tracks')]];
$activeTab = $cbActive . 's';
$tabsLabel = t('Comebacks');
require __DIR__ . '/partials/tabs.php';
?>
<?php if (!$sections[$cbActive]['longest'] && !($sections[$cbActive]['gaps'] ?? [])): ?>
  <section class="panel"><div class="empty-small"><?= e(t('No comebacks yet: nothing came back after a year or more without a listen.')) ?></div></section>
<?php else: ?>
<?php foreach ($sections as $kind => $sec): if ($kind !== $cbActive) continue;
  [$cbTitle, $one, $noun, $param] = $cbTitles[$kind];
  $tx = $cbText[$kind];
  $months = $sec['months'];
  $cbYears = [];
  for ($i = 0; $i < $months; $i++) {
      if (($sec['startMonth'] - 1 + $i) % 12 === 0) {
          $cbYears[$i] = $sec['startYear'] + intdiv($sec['startMonth'] - 1 + $i, 12);
      }
  }
  $cbStride = max(1, (int)ceil(count($cbYears) / 12));
  $cbMonth = static function (int $i) use ($sec): string {
      $m = $sec['startMonth'] - 1 + $i;
      return ldate('M Y', gmmktime(12, 0, 0, $m % 12 + 1, 1, $sec['startYear'] + intdiv($m, 12)));
  };
?>
<section class="panel ls-panel cb-panel" data-comebacks data-param="<?= e($param) ?>">
  <div class="panel-heading">
    <div><h2><?= e(t('Back after the silence')) ?></h2><p><?= e($tx['sub']) ?></p></div>
    <div class="button-group" role="group" aria-label="<?= e($tx['order']) ?>" data-mini-controls>
      <button class="button" type="button" data-cb-order="longest" aria-pressed="true"><?= e(t('Longest silence')) ?></button>
      <button class="button" type="button" data-cb-order="latest" aria-pressed="false"><?= e(t('Latest')) ?></button>
      <button class="button" type="button" data-cb-order="gaps" aria-pressed="false"><?= e(t('Gaps')) ?></button>
    </div>
  </div>
  <?php if ($l = $sec['longest'][0] ?? null): ?>
  <blockquote class="ls-summary" data-cb-summary="longest"><?= th($tx['longest'], ['who' => $cbWho($l), 'length' => e($cbLength($l['last'], $l['back'])), 'last' => e($cbDate($l['last'])),
    'back' => e($cbDate($l['back']) . $cbToTheDay($l)), 'after' => e($cbAfter($l))]) ?>
    <?= e(tn((int)$sec['count'], $tx['count'][0], $tx['count'][1])) ?></blockquote>
  <?php endif; ?>
  <?php if ($l = $sec['latest'][0] ?? null): ?>
  <blockquote class="ls-summary" data-cb-summary="latest" hidden><?= th($cbToTheDay($l) !== '' ? $tx['latestDay'] : $tx['latest'], ['who' => $cbWho($l), 'back' => e($cbDate($l['back'])),
    'length' => e($cbLength($l['last'], $l['back'])), 'after' => e($cbAfter($l))]) ?></blockquote>
  <?php endif; ?>
  <?php if ($l = ($sec['gaps'] ?? [])[0] ?? null): ?>
  <blockquote class="ls-summary" data-cb-summary="gaps" hidden><?= th($tx['gap'], ['who' => $cbWho($l), 'last' => e($cbDate($l['last'])), 'back' => e($cbDate($l['back'])),
    'length' => e($cbLength($l['last'], $l['back'])), 'toTheDay' => e($cbToTheDay($l))]) ?></blockquote>
  <?php endif; ?>
  <p class="cb-how" data-cb-summary="longest"><?= th($tx['howLongest'], ['rules' => e($tx['rules'])]) ?></p>
  <p class="cb-how" data-cb-summary="latest" hidden><?= th('How it is counted: the same comebacks as {longest} ({rules}), the most recent returns first.', ['longest' => '<em>' . e(t('Longest silence')) . '</em>', 'rules' => e($tx['rules'])]) ?></p>
  <p class="cb-how" data-cb-summary="gaps" hidden><?= th($tx['howGaps']) ?></p>
  <div class="ls-chart cb-chart">
    <div class="ls-axis" aria-hidden="true">
      <?php $n = 0; foreach ($cbYears as $i => $y): if ($n++ % $cbStride !== 0) continue; ?>
      <span style="left:<?= round($i / $months * 100, 3) ?>%"><?= (int)$y ?></span>
      <?php endforeach; ?>
    </div>
    <div class="ls-lines" aria-hidden="true">
      <?php foreach ($cbYears as $i => $y): ?><i style="left:<?= round($i / $months * 100, 3) ?>%"></i><?php endforeach; ?>
    </div>
    <?php foreach (['longest' => $sec['longest'], 'latest' => $sec['latest'], 'gaps' => $sec['gaps'] ?? []] as $order => $rows): ?>
    <div class="ls-rows" data-cb-rows="<?= $order ?>"<?= $order === 'longest' ? '' : ' hidden' ?>>
      <?php foreach ($rows as $r): $len = $cbLength($r['last'], $r['back']); ?>
      <div class="ls-row cb-row">
        <div class="ls-name"<?= $r['sub'] !== null ? ' title="' . e($r['name'] . ' · ' . $r['sub'] . (!empty($r['release']) ? ' · ' . $r['release'] : '') . ' · ' . t('back {year}', ['year' => substr($r['back'], 0, 4)])) . '"' : '' ?>><span class="ls-art"><?= art_link($r['href'], $r['art'] ?? null) ?></span><span class="ls-title"><?= link_or_text($r['href'], $r['name']) ?><?= artist_badges($r['aid'] ?? null) ?></span><small<?= $r['sub'] !== null ? ' class="ls-sub"' : '' ?>><?= $r['sub'] !== null ? link_or_text($r['subHref'] ?? null, $r['sub']) : e(t('back {year}', ['year' => substr($r['back'], 0, 4)])) ?><?= artist_badges($r['subAid'] ?? null) ?><?php if (!empty($r['release'])): ?> · <?= link_or_text($r['releaseHref'] ?? null, $r['release']) ?><?php endif; ?></small></div>
        <svg class="ls-track" viewBox="0 0 <?= (int)$months ?> 10" preserveAspectRatio="none" role="img" aria-label="<?= e(t('{name}: silent for {length}, from {from} to {to}', ['name' => $r['name'], 'length' => $len, 'from' => $cbDate($r['last']), 'to' => $cbDate($r['back'])])) ?>">
          <?php if ($r['gapTo'] - $r['gapFrom'] > 1): ?>
          <line class="cb-gap" x1="<?= (int)$r['gapFrom'] + 1 ?>" x2="<?= (int)$r['gapTo'] ?>" y1="5" y2="5" vector-effect="non-scaling-stroke"/>
          <?php endif; ?>
          <rect class="cb-gap-hit" x="<?= (int)$r['gapFrom'] + 1 ?>" y="0" width="<?= max(0, (int)$r['gapTo'] - (int)$r['gapFrom'] - 1) ?>" height="10" data-tip="<?= e($cbToTheDay($r) !== '' ? t('Silent for {length}, back to the day', ['length' => $len]) : t('Silent for {length}', ['length' => $len])) ?>" data-tip-extra="<?= e($cbDate($r['last']) . ' → ' . $cbDate($r['back'])) ?>"/>
          <?php foreach ($r['cells'] as $i => $c): ?><rect x="<?= (int)$i ?>" y="1" width="1" height="8" fill-opacity="<?= round(0.2 + 0.8 * ($c / $r['peak']) ** 0.7, 2) ?>"<?= $i === $r['gapTo'] ? ' class="cb-back"' : '' ?> data-tip="<?= e($cbMonth((int)$i)) ?>" data-n="<?= (int)$c ?>"/><?php endforeach; ?>
        </svg>
        <span class="ls-plays cb-len" title="<?= e($len) ?>"><?= e($cbLength($r['last'], $r['back'], true)) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
<script src="<?= e(asset('comebacks.js')) ?>" defer></script>
<?php endif; ?>
