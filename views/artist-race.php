<?php
/**
 * Artist race: pick up to $maxShown of the most played artists ($candidates: id, name, plays, most played first) and see their running
 * totals against each other. The chart is drawn by assets/race.js from $seriesUrl (?ids=…); the choice and the mode are kept in the
 * address (?a=1,2,3&mode=relative), so a race can be bookmarked or shared.
 */
?>
<nav class="crumbs" aria-label="<?= e(t('Breadcrumb')) ?>"><a href="<?= e(purl('/nerd-corner.html')) ?>"><?= e(t('Nerd corner')) ?></a><span class="crumb-sep">›</span><span aria-current="page"><?= e(t('Artist race')) ?></span></nav>
<div class="period-head race-head" data-mini-bar="title">
  <div class="period-title">
    <h1><?= e(t('Artist race')) ?></h1>
    <span class="muted"><?= e(t('The most played artists, their listens added up over time')) ?></span>
  </div>
</div>
<?php if (!$candidates): ?>
<section class="panel"><div class="empty-small"><?= e(t('No listens yet.')) ?></div></section>
<?php else: ?>
<div class="race" data-race data-url="<?= e($seriesUrl) ?>" data-max="<?= (int)$maxShown ?>">
  <section class="panel race-pick">
    <div class="panel-heading"><div><h2><?= e(t('Artists')) ?></h2><p><?= e(t('Pick up to {max}; the {n} most played', ['max' => (int)$maxShown, 'n' => num(count($candidates))])) ?></p></div>
      <button class="button subtle" type="button" data-race-reset title="<?= e(t('Back to the 5 most played artists')) ?>"><?= e(t('Reset')) ?></button></div>
    <input class="race-search" type="search" placeholder="<?= e(t('Search')) ?>" aria-label="<?= e(t('Search the artists')) ?>" data-race-search>
    <div class="race-chips" data-race-chips>
      <?php foreach ($candidates as $i => $c): ?>
      <button class="race-chip" type="button" data-id="<?= (int)$c['id'] ?>" data-rank="<?= $i + 1 ?>" aria-pressed="false" title="<?= e(tn((int)$c['plays'], '{n} listen', '{n} listens')) ?>"><?= e($c['name']) ?><?= artist_badges((int)$c['id']) ?></button>
      <?php endforeach; ?>
    </div>
    <p class="race-note muted" data-race-note hidden></p>
  </section>
  <section class="panel race-chart-panel">
    <div class="race-toolbar">
      <div class="button-group" role="group" aria-label="<?= e(t('Time axis')) ?>">
        <button class="button" type="button" data-race-mode="absolute" aria-pressed="true" title="<?= e(t('Every artist on the calendar')) ?>"><?= e(t('Absolute')) ?></button>
        <button class="button" type="button" data-race-mode="relative" aria-pressed="false" title="<?= e(t('Every artist from its own first listen')) ?>"><?= e(t('Relative')) ?></button>
      </div>
      <span class="race-status muted" data-race-status></span>
    </div>
    <div class="race-chart" data-race-chart></div>
    <p class="race-help muted" data-race-help></p>
  </section>
</div>
<script src="<?= e(asset('race.js')) ?>" defer></script>
<?php endif; ?>
