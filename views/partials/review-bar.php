<?php
/** The bar of a review run (Settings › Metadata › Start reviewing) on a release or artist page. Expects $review (ReviewQueue::state()). */
if (empty($review)) return;
$reviewReleases = $review['kind'] === 'releases';
?>
<div class="review-bar" role="region" aria-label="<?= e(t('Review')) ?>">
  <div class="review-bar-text">
    <strong><?= e($reviewReleases ? t('Reviewing releases') : t('Reviewing artists')) ?></strong>
    <?php if ($review['pos'] !== null): ?>
    <span><?= e(t($reviewReleases ? '{pos} of {total} · most played first · pick a match or “None of these”, and the next release opens' : '{pos} of {total} · most played first · pick a match or “None of these”, and the next artist opens', ['pos' => num($review['pos']), 'total' => num($review['total'])])) ?></span>
    <?php else: ?>
    <span><?= e(t($reviewReleases ? 'This release is done · {n} left' : 'This artist is done · {n} left', ['n' => num($review['total'])])) ?></span>
    <?php endif; ?>
  </div>
  <div class="review-bar-actions">
    <?php if ($review['pos'] !== null): ?>
    <form method="post" action="/review/<?= e($review['kind']) ?>/<?= (int)$review['id'] ?>/skip">
      <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
      <button class="button" type="submit" data-tip="<?= e(t('Leave it for later: it goes to the end of the queue')) ?>"><?= e(t('Skip')) ?></button>
    </form>
    <?php elseif ($review['next'] !== null): ?>
    <a class="button primary" href="<?= e($review['next']) ?>"><?= e($reviewReleases ? t('Next release') : t('Next artist')) ?></a>
    <?php endif; ?>
    <a class="button subtle" href="/settings#metadata-<?= e($review['kind']) ?>-review"><?= e(t('Stop reviewing')) ?></a>
  </div>
</div>
