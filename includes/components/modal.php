<?php
$modalId = preg_replace('/[^A-Za-z0-9_-]/', '', (string)($modalId ?? 'dialog'));
$title = (string)($title ?? ''); $content = (string)($content ?? ''); $modalClass = (string)($modalClass ?? '');
?>
<section class="modal <?= e($modalClass) ?>" id="<?= e($modalId) ?>" role="dialog" aria-modal="true" aria-labelledby="<?= e($modalId) ?>-title" tabindex="-1">
  <div class="modal-content"><h2 id="<?= e($modalId) ?>-title"><?= e($title) ?></h2><?= $content ?></div>
</section>
