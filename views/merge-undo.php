<?php
/**
 * Undo a merge: what undoing it changes (a dry run of App\Services\MergeUndo, rolled back), and the button that does it.
 * Expects $preview (MergeUndo::run result), $ruleId and $back (where Cancel goes).
 */
$mg = $preview['merge'];
$n = (int)$preview['listens'];
$places = array_slice($preview['places'], 0, 12, true);
$swept = (int)$preview['tracks'] + (int)$preview['releases'] + (int)$preview['artists'];
$names = ['source' => (string)$mg['source_label'], 'target' => (string)$mg['target_label']];
// the texts of each kind (the words around it change with it in other languages)
$muText = [
    'artist' => ['merged' => t_key('The artist “{source}” was merged into “{target}”.'), 'mergedOn' => t_key('The artist “{source}” was merged into “{target}” on {date}.'),
        'rules' => [t_key('{n} merge rule is removed (the artist, and the releases and tracks the merge moved), so later scrobbles of “{source}” stay on it.'),
            t_key('{n} merge rules are removed (the artist, and the releases and tracks the merge moved), so later scrobbles of “{source}” stay on it.')]],
    'release' => ['merged' => t_key('The release “{source}” was merged into “{target}”.'), 'mergedOn' => t_key('The release “{source}” was merged into “{target}” on {date}.'),
        'rules' => [t_key('{n} merge rule is removed (the release, and the tracks the merge moved), so later scrobbles of “{source}” stay on it.'),
            t_key('{n} merge rules are removed (the release, and the tracks the merge moved), so later scrobbles of “{source}” stay on it.')]],
    'track' => ['merged' => t_key('The track “{source}” was merged into “{target}”.'), 'mergedOn' => t_key('The track “{source}” was merged into “{target}” on {date}.'),
        'rules' => [t_key('{n} merge rule is removed, so later scrobbles of “{source}” stay on it.'), t_key('{n} merge rules are removed, so later scrobbles of “{source}” stay on it.')]],
    'label' => ['merged' => t_key('The label “{source}” was merged into “{target}”.'), 'mergedOn' => t_key('The label “{source}” was merged into “{target}” on {date}.'), 'rules' => ['', '']],
][$mg['kind']];
?>
<div class="page-heading">
  <div>
    <p class="eyebrow"><?= e(t('SETTINGS › MERGES')) ?></p>
    <h1><?= e(t('Undo merge')) ?></h1>
    <p class="muted"><?= e($mg['created_at'] > 0 ? t($muText['mergedOn'], $names + ['date' => ldate('M j, Y', (int)$mg['created_at'])]) : t($muText['merged'], $names)) ?></p>
  </div>
</div>

<section class="panel settings-panel undo-panel">
  <h2><?= e(t('What changes')) ?></h2>
  <ul class="undo-list">
    <?php if ($mg['kind'] === 'label'): ?>
    <li><?= th('{lead} No listen moves: a label merge only changes which label your lists show.', ['lead' => '<strong>' . e(t('The releases of “{source}” are listed under it again, no longer under “{target}”.', $names)) . '</strong>']) ?></li>
    <?php if ((int)$preview['restored'] > 0): ?>
    <li><?= e(tn((int)$preview['restored'], '{n} label merged into “{source}” before this merge goes back to it.', '{n} labels merged into “{source}” before this merge go back to it.', $names)) ?></li>
    <?php endif; ?>
    <?php elseif ($n > 0): ?>
    <li><?= th('{lead}: those scrobbled as it, found by the names they were scrobbled with.', ['lead' => '<strong>' . e(tn($n, '{n} listen goes back to “{source}”', '{n} listens go back to “{source}”', $names)) . '</strong>']) ?>
      <?php if ($places): ?>
      <ul class="undo-places">
        <?php foreach ($places as $place => $count): ?><li><?= e((string)$place) ?> <span class="muted">· <?= e(tn((int)$count, '{n} listen', '{n} listens')) ?></span></li><?php endforeach; ?>
        <?php if (count($preview['places']) > count($places)): ?><li class="muted"><?= e(t('and {n} more', ['n' => num(count($preview['places']) - count($places))])) ?></li><?php endif; ?>
      </ul>
      <?php endif; ?>
    </li>
    <?php else: ?>
    <li><?= th('{lead} None of the listens of “{target}” can be told apart as scrobbled as “{source}”, so they all stay. Undoing still separates the two: links to “{source}” open its own page again, and its new scrobbles stay on it.',
        ['lead' => '<strong>' . e(t('No listen goes back.')) . '</strong>', 'source' => e($names['source']), 'target' => e($names['target'])]) ?></li>
    <?php endif; ?>
    <?php if ($mg['kind'] !== 'label'): ?>
    <li><?= e(tn((int)$preview['rules'], $muText['rules'][0], $muText['rules'][1], $names)) ?></li>
    <?php if ((int)$preview['restored'] > 0): ?>
    <li><?= e(tn((int)$preview['restored'], '{n} earlier merge points to “{source}” again, as before this merge.', '{n} earlier merges point to “{source}” again, as before this merge.', $names)) ?></li>
    <?php endif; ?>
    <?php if ($swept > 0): ?>
    <li><?= e(tn($swept, '{list} left without any use is removed (made by the merge for “{target}”).', '{list} left without any use are removed (made by the merge for “{target}”).', $names + ['list' => implode(', ', array_filter([
        (int)$preview['tracks'] > 0 ? tn((int)$preview['tracks'], '{n} track', '{n} tracks') : '',
        (int)$preview['releases'] > 0 ? tn((int)$preview['releases'], '{n} release', '{n} releases') : '',
        (int)$preview['artists'] > 0 ? tn((int)$preview['artists'], '{n} artist', '{n} artists') : '',
      ]))])) ?></li>
    <?php endif; ?>
    <?php endif; ?>
    <?php if (!$preview['logged'] && $mg['kind'] !== 'label'): ?>
    <li class="muted"><?= e(t('This merge is older than undo: artist lists you edited and an MBID it may have copied onto “{target}” stay as they are now.', $names)) ?></li>
    <?php endif; ?>
  </ul>
  <form method="post" action="/merges/<?= (int)$ruleId ?>/undo">
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
    <div class="form-actions">
      <a class="button" href="<?= e($back) ?>"><?= e(t('Cancel|undo merge')) ?></a>
      <button class="button primary" type="submit"><?= e(t('Undo merge')) ?></button>
    </div>
  </form>
</section>
