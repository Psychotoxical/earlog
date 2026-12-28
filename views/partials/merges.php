<?php
/**
 * Settings › Merges, loaded when the tab opens (GET /merges). Expects $merges (App\Services\MergeUndo::listing) and $listenMoves
 * (App\Services\ListenMoves::listing): listens moved by hand to another release, each move undone in one click.
 * Artist and label merges one per line; release and track merges grouped under the item they went into (a compilation can take dozens).
 * Every line links to the undo page, which says what undoing changes before anything is done.
 */
$group = static function (array $rows): array {
    $out = [];
    foreach ($rows as $r) {
        $out[$r['target']] ??= ['label' => $r['target_label'], 'sub' => $r['target_sub'], 'href' => $r['target_href'] ?? null, 'last' => 0, 'rows' => []];
        $out[$r['target']]['rows'][] = $r;
        $out[$r['target']]['last'] = max($out[$r['target']]['last'], $r['created_at']);
    }
    return array_values($out);
};
$day = static fn(int $ts): string => $ts > 0 ? ldate('M j, Y', $ts) : '';
// A Various Artists release: a VA badge in front of its title instead of "· Various Artists" after it.
$isVa = static fn(string $sub): bool => $sub === \App\Services\Library::VARIOUS_LABEL;
$name = static function (?string $href, string $label, string $sub) use ($isVa): string {
    if ($isVa($sub)) return '<span class="va-badge" title="' . e(t('Various Artists')) . '">VA</span> ' . link_or_text($href, $label);
    return link_or_text($href, $label) . ($sub !== '' ? ' <span class="muted">· ' . e($sub) . '</span>' : '');
};
$sections = [
    'artist' => [t('Artists'), $merges['artist']],
    'release' => [t('Releases'), $group($merges['release'])],
    'track' => [t('Tracks'), $group($merges['track'])],
    'label' => [t('Labels'), $merges['label']],
];
$listenMoves = $listenMoves ?? [];
$total = count($merges['artist']) + count($merges['release']) + count($merges['track']) + count($merges['label']) + count($listenMoves);
?>
<?php if ($total === 0): ?>
<p class="field-help"><?= e(t('You have not merged anything yet.')) ?></p>
<?php else: ?>
<div class="merges-filter">
  <input class="field-input" type="search" placeholder="<?= e(t('Filter by name…')) ?>" aria-label="<?= e(t('Filter merges')) ?>" data-merges-filter>
</div>
<?php foreach ($sections as $kind => [$title, $items]): if (!$items) continue; ?>
<section class="merges-section" data-merges-section>
  <h3><?= e($title) ?> <span class="muted">· <?= num(count($merges[$kind])) ?></span></h3>
  <?php if ($kind === 'artist' || $kind === 'label'): ?>
  <ul class="merges-list">
    <?php foreach ($items as $r): ?>
    <li class="merge-row" data-merge-text="<?= e(mb_strtolower($r['source_label'] . ' ' . $r['target_label'])) ?>">
      <span class="merge-names"><span class="merge-from"><?= e($r['source_label']) ?></span> <span class="merge-arrow" aria-label="<?= e(t('merged into')) ?>">→</span> <?= link_or_text($r['target_href'] ?? null, $r['target_label']) ?></span>
      <span class="merge-date muted"><?= e($day($r['created_at'])) ?></span>
      <a class="button small" href="/merges/<?= (int)$r['id'] ?>/undo"><?= e(t('Undo…')) ?></a>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?>
  <ul class="merges-list">
    <?php foreach ($items as $g): $one = count($g['rows']) === 1; ?>
    <?php if ($one): $r = $g['rows'][0]; ?>
    <li class="merge-row" id="merges-<?= e($kind) ?>-<?= (int)$r['target'] ?>" data-merge-text="<?= e(mb_strtolower($r['source_label'] . ' ' . $r['source_sub'] . ' ' . $g['label'] . ' ' . $g['sub'])) ?>">
      <span class="merge-names"><span class="merge-from"><?= $name(null, $r['source_label'], $r['source_sub']) ?></span>
        <span class="merge-arrow" aria-label="<?= e(t('merged into')) ?>">→</span> <?= $name($g['href'], $g['label'], $g['sub']) ?></span>
      <span class="merge-date muted"><?= e($day($r['created_at'])) ?></span>
      <a class="button small" href="/merges/<?= (int)$r['id'] ?>/undo"><?= e(t('Undo…')) ?></a>
    </li>
    <?php else: ?>
    <li class="merge-group" id="merges-<?= e($kind) ?>-<?= (int)$g['rows'][0]['target'] ?>" data-merge-text="<?= e(mb_strtolower($g['label'] . ' ' . $g['sub'] . ' ' . implode(' ', array_map(static fn(array $r): string => $r['source_label'] . ' ' . $r['source_sub'], $g['rows'])))) ?>">
      <details>
        <summary><span class="merge-names"><?= $name($g['href'], $g['label'], $g['sub']) ?>
          <span class="merge-count">← <?= e(t('{n} merged', ['n' => num(count($g['rows']))])) ?></span></span>
          <span class="merge-date muted"><?= e($day($g['last'])) ?></span></summary>
        <ul class="merges-list merges-sub">
          <?php foreach ($g['rows'] as $r): ?>
          <li class="merge-row">
            <span class="merge-names"><span class="merge-from"><?= $name(null, $r['source_label'], $r['source_sub']) ?></span></span>
            <span class="merge-date muted"><?= e($day($r['created_at'])) ?></span>
            <a class="button small" href="/merges/<?= (int)$r['id'] ?>/undo"><?= e(t('Undo…')) ?></a>
          </li>
          <?php endforeach; ?>
        </ul>
      </details>
    </li>
    <?php endif; ?>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>
<?php endforeach; ?>
<?php if ($listenMoves): ?>
<section class="merges-section" data-merges-section>
  <h3><?= e(t('Moved listens')) ?> <span class="muted">· <?= num(count($listenMoves)) ?></span></h3>
  <ul class="merges-list">
    <?php foreach ($listenMoves as $mv): $n = $mv['listens']; $from = $mv['from'] ? implode(', ', $mv['from']) : ''; ?>
    <li class="merge-row" data-merge-text="<?= e(mb_strtolower($mv['target_label'] . ' ' . $mv['target_sub'] . ' ' . $from)) ?>">
      <span class="merge-names"><span class="merge-from"><?= e($from !== '' ? tn($n, '{n} listen from {from}', '{n} listens from {from}', ['from' => $from]) : tn($n, '{n} listen', '{n} listens')) ?></span>
        <span class="merge-arrow" aria-label="<?= e(t('moved to')) ?>">→</span> <?= $name($mv['target_href'], $mv['target_label'], $mv['target_sub']) ?></span>
      <span class="merge-date muted"><?= e($day($mv['created_at'])) ?></span>
      <form method="post" action="/listen-moves/<?= (int)$mv['id'] ?>/undo" data-confirm="<?= e(tn($n, 'Undo this move? The listen goes back to the release it was on.', 'Undo this move? The {n} listens go back to the release they were on.')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <button class="button small" type="submit"><?= e(t('Undo')) ?></button>
      </form>
    </li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>
<?php endif; ?>
