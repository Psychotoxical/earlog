<?php
/**
 * The release notes window of the "earlog x.y.z is out" button (layout.php): the notes GitHub gave with the release, saved by
 * App\Services\UpdateCheck, so opening it asks nothing. Expects $update (UpdateCheck::available()). app.js opens it on a click
 * ([data-release-open]); without JavaScript the button opens the release page on GitHub.
 */
?>
<dialog class="merge-modal release-modal" id="releaseModal" aria-labelledby="releaseModalTitle">
  <div class="release-head">
    <h2 class="merge-title" id="releaseModalTitle"><?= e(t('earlog {version} is out', ['version' => $update['version']])) ?></h2>
    <p class="muted small-text"><?php if ($update['published'] > 0): ?><?= e(t('Released {date} · you have v{version}', ['date' => ldate('M j, Y', $update['published']), 'version' => \App\Config::VERSION])) ?><?php else: ?><?= e(t('You have v{version}', ['version' => \App\Config::VERSION])) ?><?php endif; ?></p>
  </div>
  <div class="release-notes"><?= \App\Services\UpdateCheck::notesHtml($update['notes']) ?></div>
  <div class="merge-actions">
    <a class="button subtle" href="<?= e($update['url']) ?>" target="_blank" rel="noopener"><?= e(t('View on GitHub')) ?></a>
    <button class="button primary" type="button" data-release-close><?= e(t('Close')) ?></button>
  </div>
</dialog>
