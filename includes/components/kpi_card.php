<?php
$label = (string)($label ?? ''); $value = (string)($value ?? '0'); $trend = (string)($trend ?? '');
$icon = (string)($icon ?? ''); // SVG markup is supplied only by trusted application templates.
?>
<article class="kpi-card">
  <span class="kpi-card__icon" aria-hidden="true"><?= $icon ?></span>
  <div><p class="kpi-card__label"><?= e($label) ?></p><p class="kpi-card__value"><?= e($value) ?></p>
  <?php if ($trend !== ''): ?><p class="kpi-card__trend"><?= e($trend) ?></p><?php endif; ?></div>
</article>
