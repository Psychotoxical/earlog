<?php
/**
 * The days behind the Eddington number (Weird stats): every day with at least that many listens, the busiest first, in My Library's
 * list layout. Expects $e and $days (App\Services\WeirdStats::eddingtonDays()).
 */
$crumbs = [[t('Nerd corner'), purl('/nerd-corner.html')], [t('Weird stats'), purl('/weird-stats.html')], [t('Eddington number'), null]];
$heading = t('Eddington number');
$headSub = tn((int)$e, '{n} day with {n} listen or more', '{n} days with {n} listens or more');
$level = 'all'; $total = 0; $prevUrl = $nextUrl = null;
require __DIR__ . '/partials/timeline-head.php';
?>
<section class="panel">
  <?php if (!$days): ?>
    <div class="empty-state"><strong><?= e(t('Nothing here yet')) ?></strong><p><?= e(t('Days appear here once you have listens.')) ?></p></div>
  <?php else: ?>
    <p class="muted ed-note"><?= e(t('The Eddington number is the largest number E of days with at least E listens each.')) ?> <?= e(tn((int)$e + 1, 'To reach {n}, you need {n} day with {n} listen or more.', 'To reach {n}, you need {n} days with {n} listens or more.')) ?></p>
    <div class="library-grid">
      <div class="library-row library-header">
        <div class="library-rank">#</div>
        <div class="library-art"></div>
        <div class="library-name"><?= e(t('DAY')) ?></div>
        <div class="library-plays"><?= plays_head() ?></div>
        <div class="library-date library-last"></div>
      </div>
      <?php foreach ($days as $i => $d): $href = purl('/' . $d['ymd'] . '.html'); ?>
        <div class="library-row">
          <div class="library-rank"><?= $i + 1 ?></div>
          <div class="library-art"><?= art_link($href, $d['art']) ?></div>
          <div class="library-name"><strong><a href="<?= e($href) ?>"><?= e(\App\I18n::ucfirst(ldate('l, F j, Y', (int)strtotime($d['ymd'] . ' 12:00')))) ?></a></strong>
            <?php if ($d['artist'] !== ''): ?><span><?= th('Most played: {artist} ({n})', ['artist' => link_or_text($d['artistHref'], $d['artist']) . artist_badges($d['aid']), 'n' => e(num($d['artistPlays']))]) ?></span><?php endif; ?></div>
          <div class="library-plays plays-plain"><?= e(num($d['n'])) ?><span class="plays-word"> <?= e(tn((int)$d['n'], 'play', 'plays')) ?></span></div>
          <div class="library-date library-last"></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
