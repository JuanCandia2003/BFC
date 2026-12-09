<?php
$status = (string)($status ?? '');
$badge = LOAN_STATUS_LABELS[$status] ?? ['label' => ucfirst($status), 'class' => 'badge-other'];
?>
<span class="badge <?= e($badge['class']) ?>" data-status="<?= e($status) ?>"><?= e($badge['label']) ?></span>
