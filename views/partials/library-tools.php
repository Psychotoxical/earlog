<?php
/**
 * The tools above a list of My Library: the Period menu (the periods of the Overview's Top artists, see Dashboard::period()), the Sort
 * menu (Timeline::SORTS) and, for artists, releases and labels, the List / Covers menu. Expects $kind, $libPeriod, $libSort,
 * $libQuery (the query string of the current choices) and $gridKind (null for tracks).
 *
 * Each menu is a GET form whose choices are submit buttons, so it works without JavaScript; app.js opens and closes the menus
 * ([data-lib-menu]) and shows the two dates of "Custom range…" before sending them.
 */
$libAction = purl('/' . $kind);
$libPeriods = \App\Services\Dashboard::periods();
$libSorts = array_map(static fn(string $label): string => t($label), \App\Services\Timeline::SORTS);
$libCustom = $libPeriod['key'] === 'custom';
$libKeep = static function (array $keys) use ($libQuery): string {   // the other menu's choice, kept when this one changes
    $out = '';
    foreach ($keys as $k) {
        if (isset($libQuery[$k])) $out .= '<input type="hidden" name="' . e($k) . '" value="' . e((string)$libQuery[$k]) . '">';
    }
    return $out;
};
?>
<div class="library-tools">
  <div class="library-choices">
    <form class="lib-menu-form" method="get" action="<?= e($libAction) ?>" data-lib-period>
      <?= $libKeep(['sort']) ?>
      <div class="ov-menu" data-lib-menu>
        <button class="button subtle small ov-menu-toggle" type="button" aria-haspopup="true" aria-expanded="false" aria-label="<?= e(t('Period')) ?>" data-lib-menu-toggle>
          <span aria-hidden="true">◷</span> <span><?= e($libCustom ? $libPeriod['label'] : ($libPeriods[$libPeriod['key']] ?? $libPeriod['label'])) ?></span> <span aria-hidden="true">▾</span>
        </button>
        <div class="ov-menu-list">
          <div class="button-group" role="group" aria-label="<?= e(t('Period')) ?>">
            <?php foreach ($libPeriods as $k => $label): ?>
              <button class="button<?= $k === $libPeriod['key'] ? ' is-current' : '' ?>" type="submit" name="period" value="<?= e($k) ?>"<?= $k === 'custom' ? ' data-lib-custom-choice' : '' ?>><?= e($label) ?></button>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <span class="ov-custom"<?= $libCustom ? '' : ' hidden' ?> data-lib-custom>
        <input class="field-input" type="date" name="from" value="<?= e($libPeriod['fromDate']) ?>" aria-label="<?= e(t('From')) ?>">
        <span class="muted"><?= e(t('to')) ?></span>
        <input class="field-input" type="date" name="to" value="<?= e($libPeriod['toDate']) ?>" aria-label="<?= e(t('To')) ?>">
        <button class="button subtle small" type="submit" name="period" value="custom" data-lib-custom-go><?= e(t('Show')) ?></button>
      </span>
    </form>
    <form class="lib-menu-form" method="get" action="<?= e($libAction) ?>">
      <?= $libKeep(['period', 'from', 'to']) ?>
      <div class="ov-menu" data-lib-menu>
        <button class="button subtle small ov-menu-toggle" type="button" aria-haspopup="true" aria-expanded="false" aria-label="<?= e(t('Sort')) ?>" data-lib-menu-toggle>
          <span aria-hidden="true">⇅</span> <span><?= e($libSorts[$libSort]) ?></span> <span aria-hidden="true">▾</span>
        </button>
        <div class="ov-menu-list">
          <div class="button-group" role="group" aria-label="<?= e(t('Sort')) ?>">
            <?php foreach ($libSorts as $k => $label): ?>
              <button class="button<?= $k === $libSort ? ' is-current' : '' ?>" type="submit" name="sort" value="<?= e($k) ?>"><?= e($label) ?></button>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </form>
  </div>
  <?php if ($gridKind !== null): $viewKind = $gridKind; require __DIR__ . '/view-menu.php'; endif; ?>
</div>
