<?php
/**
 * Merges of an artist, release, track or label page, for its owner (merge_info() in helpers.php). Two parts, picked by $mergePart:
 *   'notice'  above the page: a link to a merged item led here (?merged_from=), with Undo;
 *   'line'    under the title: "Merged into this: A (Undo) · B (Undo) · and N more", the rest in Settings › Merges; a Various
 *             Artists release only links to its group there ("99 releases merged into this").
 * Expects $mergeInfo and $mergeKind ('artist', 'release', 'track' or 'label').
 */
$mi = $mergeInfo ?? null;
if (!$mi) return;
?>
<?php if (($mergePart ?? '') === 'notice' && $mi['from']): ?>
<div class="notice info merged-notice"><?= e(t(['release' => '“{name}” was merged into this release, so its link led here.', 'track' => '“{name}” was merged into this track, so its link led here.', 'label' => '“{name}” was merged into this label, so its link led here.'][$mergeKind ?? 'artist'] ?? '“{name}” was merged into this artist, so its link led here.', ['name' => $mi['from']['label']])) ?>
  <a href="/merges/<?= (int)$mi['from']['rule'] ?>/undo"><?= e(t('Undo this merge…')) ?></a></div>
<?php elseif (($mergePart ?? '') === 'line' && !empty($mi['anchor']) && $mi['total'] > 0): ?>
<p class="muted merged-here"><a href="/settings#<?= e($mi['anchor']) ?>"><?= e(tn($mi['total'], '{n} release merged into this ›', '{n} releases merged into this ›')) ?></a></p>
<?php elseif (($mergePart ?? '') === 'line' && $mi['here']): ?>
<p class="muted merged-here"><?= e(t('Merged into this:')) ?>
  <?php $i = 0; foreach ($mi['here'] as $ruleId => $label): ?><?= $i++ > 0 ? ' · ' : '' ?><span class="merged-item"><?= e($label) ?> <a class="merged-undo" href="/merges/<?= (int)$ruleId ?>/undo"><?= e(t('Undo')) ?></a></span><?php endforeach; ?>
  <?php if ($mi['total'] > count($mi['here'])): ?> · <a href="/settings#merges"><?= e(t('and {n} more in Settings › Merges', ['n' => num($mi['total'] - count($mi['here']))])) ?></a><?php endif; ?>
</p>
<?php endif; ?>
