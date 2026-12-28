<?php
/**
 * A review queue in Settings › Metadata (the To review tab of Releases or Artists): the releases or artists with several MusicBrainz
 * matches, most played first (skipped ones last), and "Start reviewing", which opens them one after the other. Expects $reviewKind
 * ('releases' or 'artists') and $reviewItems (ReviewQueue::items()).
 */
if (empty($reviewItems)) {
    echo '      <div class="empty-small">' . e($reviewKind === 'releases'
        ? t('Nothing to review: every release the jobs looked up has its MBID or none was found. New matches to check appear here after a run (reload the page).')
        : t('Nothing to review: every artist the jobs looked up has its MBID or none was found. New matches to check appear here after a run (reload the page).')) . '</div>' . "\n";
    return;
}
$total = count($reviewItems);
$summary = $reviewKind === 'releases'
    ? tn($total, '{n} release with several MusicBrainz matches', '{n} releases with several MusicBrainz matches')
    : tn($total, '{n} artist with several MusicBrainz matches', '{n} artists with several MusicBrainz matches');
?>
      <div class="review-start">
        <a class="button primary small" href="/review/<?= e($reviewKind) ?>"><?= e(t('Start reviewing')) ?></a>
        <span class="muted small-text"><?= e(t('Opens them one after the other, most played first: pick a match, “None of these” or Skip, and the next one opens.')) ?></span>
      </div>
      <details class="job-details" open>
        <summary><?= e($summary) ?></summary>
        <ul class="job-list review-list">
          <?php foreach ($reviewItems as $it): ?>
          <li>
            <a href="<?= e($it['href'] . '?review=' . $reviewKind) ?>"><?= e($reviewKind === 'releases' && $it['artist_name'] !== '' ? $it['artist_name'] . ' - ' . $it['name'] : $it['name']) ?></a>
            <span class="muted"> · <?= e(tn((int)$it['plays'], '{n} play', '{n} plays')) ?> · <?= e(tn((int)$it['matches'], '{n} match', '{n} matches')) ?><?= $it['skipped'] ? ' · ' . e(t('skipped')) : '' ?></span>
          </li>
          <?php endforeach; ?>
        </ul>
      </details>
