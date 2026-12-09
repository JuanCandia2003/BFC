<?php
$searchLabel = (string)($searchLabel ?? 'Buscar registros'); $filters = $filters ?? []; $toolbarId = (string)($toolbarId ?? '');
?>
<div class="table-toolbar"<?= $toolbarId ? ' id="'.e($toolbarId).'"' : '' ?>>
  <label class="visually-hidden" for="tableSearch"> <?= e($searchLabel) ?></label>
  <input type="search" id="tableSearch" data-table-search="<?= e($tableSelector ?? '#adminTable') ?>" placeholder="<?= e($searchLabel) ?>">
  <?php foreach ($filters as $name => $options): ?><label><?= e($name) ?><select data-table-filter="<?= e($options['column'] ?? '') ?>"><option value="">Todos</option><?php foreach (($options['values'] ?? []) as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label><?php endforeach; ?>
</div>
