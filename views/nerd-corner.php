<?php
/**
 * Nerd corner: a card for each whole-history chart, the sidebar's one link to them (each chart's breadcrumb leads back here).
 */
$crumbs = [[t('Nerd corner'), null]];
$heading = t('Nerd corner');
$headSub = t('14 ways to look at the whole history');
$level = 'all';
$total = 0;
$prevUrl = $nextUrl = null;
require __DIR__ . '/partials/timeline-head.php';
$raceIcon = '<svg class="nav-icon" viewBox="0 0 16 16" aria-hidden="true" focusable="false" fill="currentColor"><rect x="5.5" y="3" width="5" height="11" rx=".6"/><rect x="0.5" y="7" width="4.5" height="7" rx=".6"/><rect x="11" y="9.5" width="4.5" height="4.5" rx=".6"/></svg>';
// [path, icon (HTML), title, what it shows]
$nerdCards = [
    ['/monthly-top.html', '▦', t('Artist of the month'), t('The most played artist of every month, as a wall of pictures, year after year.')],
    ['/pixel-grid.html', '▩', t('Pixel grid'), t('Every day of the history as a square, brighter the more it was played, with the milestones.')],
    ['/year-to-year.html', '≡', t('Year to year'), t('The years side by side, day by day, to compare one with another.')],
    ['/artist-race.html', $raceIcon, t('Artist race'), t('Pick up to 10 artists and watch their listens add up over time.')],
    ['/lifespans.html', '⟷', t('Lifespans'), t('The most played artists and releases, from the first listen to the last, month by month.')],
    ['/binges.html', '♨', t('Binges'), t('The artists, releases and tracks played the most in 7 days in a row.')],
    ['/comebacks.html', '↻', t('Comebacks'), t('Artists and releases played again after a year or more of silence.')],
    ['/on-repeat.html', '∞', t('On repeat'), t('Tracks played over and over, back to back, and the longest runs.')],
    ['/listening-clock.html', '◔', t('Listening clock'), t('When the listening happens, by day of the week and hour, with the night and morning artists.')],
    ['/curiosity.html', '✺', t('Curiosity meter'), t('How many different artists in every 100 listens, month by month: exploring, or sticking to a few.')],
    ['/decades.html', '▥', t('Release decades'), t('When the music first came out: the listens by decade and release year, and how that changes over the years.')],
    ['/fresh-or-old.html', '⧗', t('Fresh or old'), t('How old each release was when first played: found on release day, or dug out decades later.')],
    ['/weird-stats.html', '¿', t('Weird stats'), t('Odd numbers: the Eddington number, the cut-over point, the biggest climbers, one-hit wonders, golden oldies and more.')],
    ['/every-year.html', '◉', t('Every year'), t('The artists and releases heard every single year of the history, and those that missed only a few years.')],
];
?>
<div class="nerd-grid">
  <?php foreach ($nerdCards as [$path, $icon, $cardTitle, $what]): ?>
  <a class="nerd-card" href="<?= e(purl($path)) ?>">
    <span class="nerd-icon" aria-hidden="true"><?= $icon ?></span>
    <span class="nerd-text"><strong><?= e($cardTitle) ?></strong><span><?= e($what) ?></span></span>
  </a>
  <?php endforeach; ?>
</div>
