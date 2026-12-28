<?php /** Colour legend of the day squares. Expects $milestoneLabel. */ ?>
<div class="px-legend">
  <span><?= e(t('fewer')) ?></span><i class="px-0"></i><i class="px-1"></i><i class="px-2"></i><i class="px-3"></i><i class="px-4"></i><i class="px-5"></i><span><?= e(t('more')) ?></span>
  <i class="px-ms"></i><span><?= e(t('{n}-listen milestone', ['n' => $milestoneLabel])) ?></span>
</div>
