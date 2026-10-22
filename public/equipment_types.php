<?php

require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../src/Auth.php';

use Glider\Storage;
use Glider\Auth;

Auth::requireAdmin();
$types = Storage::readEquipmentTypes();
$equipment = Storage::readEquipment();
$editId = (int) ($_GET['edit'] ?? 0);
$editType = null;
$usage = [];
foreach ($equipment as $item) {
    $name = (string) ($item['equipment_type'] ?? $item['category'] ?? '');
    if ($name !== '') {
        $usage[$name] = ($usage[$name] ?? 0) + 1;
    }
}
foreach ($types as $type) {
    if ((int) ($type['id'] ?? 0) === $editId) {
        $editType = $type;
        break;
    }
}
usort($types, static fn ($left, $right) => strnatcasecmp((string) ($left['name'] ?? ''), (string) ($right['name'] ?? '')));
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim((string) ($_POST['type_name'] ?? ''));
    $oldName = '';
    foreach ($types as $type) {
        if ((int) ($type['id'] ?? 0) === $id) {
            $oldName = (string) ($type['name'] ?? '');
            break;
        }
    }
    $exists = array_filter($types, static fn ($type) => (int) ($type['id'] ?? 0) !== $id && strcasecmp((string) ($type['name'] ?? ''), $name) === 0);
    if ($action === 'delete') {
        if (($usage[$oldName] ?? 0) > 0) {
            $message = t('equipment_types.in_use');
        } else {
            $types = array_values(array_filter($types, static fn ($type) => (int) ($type['id'] ?? 0) !== $id));
            Storage::saveEquipmentTypes($types);
            header('Location: /equipment_types.php?saved=1');
            exit;
        }
    } elseif ($name === '') {
        $message = t('equipment_types.name_required');
    } elseif ($exists) {
        $message = t('equipment_types.exists');
    } elseif ($action === 'edit') {
        foreach ($types as $index => $type) {
            if ((int) ($type['id'] ?? 0) === $id) {
                $types[$index]['name'] = $name;
            }
        }
        if ($oldName !== $name) {
            foreach ($equipment as $index => $item) {
                if (($item['equipment_type'] ?? $item['category'] ?? '') === $oldName) {
                    $equipment[$index]['equipment_type'] = $name;
                    unset($equipment[$index]['category']);
                }
            }
            Storage::saveEquipment($equipment);
        }
        Storage::saveEquipmentTypes($types);
        header('Location: /equipment_types.php?saved=1');
        exit;
    } else {
        $types[] = ['id' => (count($types) ? max(array_map(fn ($type) => (int) ($type['id'] ?? 0), $types)) : 0) + 1, 'name' => $name];
        Storage::saveEquipmentTypes($types);
        header('Location: /equipment_types.php?saved=1');
        exit;
    }
}

pageHeader(t('page.equipment_types'));
if (isset($_GET['saved'])): ?><div class="alert"><?= e(t('equipment_types.saved')); ?></div><?php endif; ?>
<?php if ($message !== ''): ?><div class="alert alert-error"><?= e($message); ?></div><?php endif; ?>
<section class="card edit-surface">
    <div class="edit-header"><div><p class="eyebrow"><?= e(t('equipment_types.eyebrow')); ?></p><h2><?= e(t($editType ? 'equipment_types.edit_title' : 'equipment_types.extend_title')); ?></h2></div><?php if ($editType): ?><a class="button-link button-secondary" href="/equipment_types.php"><?= e(t('common.cancel')); ?></a><?php endif; ?></div>
    <form method="post" class="inline-form"><input type="hidden" name="action" value="<?= $editType ? 'edit' : 'create'; ?>" /><input type="hidden" name="id" value="<?= (int) ($editType['id'] ?? 0); ?>" /><label class="compact-field"><?= e(t('equipment_types.label')); ?><input type="text" name="type_name" value="<?= e($editType['name'] ?? ''); ?>" placeholder="<?= e(t('equipment_types.placeholder')); ?>" required /></label><button type="submit"><?= e(t($editType ? 'equipment_types.save' : 'equipment_types.create')); ?></button></form>
</section>
<section class="card">
    <h2><?= e(t('equipment_types.available')); ?></h2>
    <div class="table-wrap"><table id="equipment-types-table" data-sortable><thead><tr><th><button type="button" class="sort-button" data-sort="0" data-direction="asc"><?= e(t('equipment.field.type')); ?></button></th><th><button type="button" class="sort-button" data-sort="1" data-sort-type="number"><?= e(t('equipment_types.col_usage')); ?></button></th><th><?= e(t('common.actions')); ?></th></tr></thead><tbody><?php foreach ($types as $type): ?><?php $typeName = (string) ($type['name'] ?? ''); ?><tr><td><?= e($typeName); ?></td><td><?= (int) ($usage[$typeName] ?? 0); ?></td><td class="actions"><a class="button-link" href="/equipment_types.php?edit=<?= (int) ($type['id'] ?? 0); ?>"><?= e(t('common.edit')); ?></a><form method="post" class="action-form"><input type="hidden" name="action" value="delete" /><input type="hidden" name="id" value="<?= (int) ($type['id'] ?? 0); ?>" /><button type="submit" class="button-muted" <?= (($usage[$typeName] ?? 0) > 0) ? 'disabled title="' . e(t('equipment_types.still_used')) . '"' : ''; ?>><?= e(t('common.delete')); ?></button></form></td></tr><?php endforeach; ?></tbody></table></div>
</section>
<?php pageFooter();
