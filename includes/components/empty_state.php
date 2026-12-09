<?php $title = (string)($title ?? 'No hay registros'); $description = (string)($description ?? ''); ?>
<div class="empty-state" role="status"><h3><?= e($title) ?></h3><?php if ($description !== ''): ?><p><?= e($description) ?></p><?php endif; ?></div>
