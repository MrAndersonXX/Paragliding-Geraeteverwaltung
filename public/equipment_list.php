<?php

require __DIR__ . '/_layout.php';

use Glider\Storage;
use Glider\Auth;

Auth::requireActiveAccount();
Storage::ensure();
$allEquipment = Storage::readEquipment();
$equipment = $allEquipment;
$users = Storage::readUsers();
$usersById = [];
foreach ($users as $user) {
    $usersById[(int) ($user['id'] ?? 0)] = $user;
}
$message = isset($_GET['saved']) ? t('equipment.saved') : '';
$currentUser = Auth::user();
$isAdmin = Auth::isAdmin();
if (!$isAdmin) {
    $equipment = array_values(array_filter($equipment, static fn ($item) => (int) ($item['user_id'] ?? 0) === (int) ($currentUser['id'] ?? 0)));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'archive_equipment') {
    $id = (int) ($_POST['id'] ?? 0);
    foreach ($allEquipment as $index => $existing) {
        if ((int) ($existing['id'] ?? 0) === $id && ($isAdmin || (int) ($existing['user_id'] ?? 0) === (int) ($currentUser['id'] ?? 0))) {
            $allEquipment[$index]['status'] = 'retired';
            $allEquipment[$index]['retired_at'] = date('Y-m-d');
            break;
        }
    }
    Storage::saveEquipment($allEquipment);
    $message = t('equipment.archived');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_equipment' && $isAdmin) {
    $id = (int) ($_POST['id'] ?? 0);
    $allEquipment = array_values(array_filter($allEquipment, static fn ($existing) => (int) ($existing['id'] ?? 0) !== $id));
    Storage::saveEquipment($allEquipment);
    Storage::deleteEquipmentDocuments($id);
    $message = t('equipment.deleted');
    $equipment = $isAdmin ? $allEquipment : array_values(array_filter($allEquipment, static fn ($item) => (int) ($item['user_id'] ?? 0) === (int) ($currentUser['id'] ?? 0)));
}

pageHeader(t('page.equipment'));
if ($message !== ''): ?><div class="alert"><?= e($message); ?></div><?php endif; ?>
<section class="card list-toolbar">
    <div><h2><?= e(t('equipment_list.heading')); ?></h2><p><?= e(t('equipment_list.intro')); ?></p></div>
    <a class="button-link" href="/equipment_form.php"><?= e(t('equipment.new')); ?></a>
</section>
<section class="card">
    <div class="list-filters">
        <label class="filter-field"><?= e(t('equipment_list.filter_label')); ?><input type="search" id="equipment-filter" placeholder="<?= e(t('equipment_list.filter_placeholder')); ?>" /></label>
        <label class="checkbox-field"><input type="checkbox" id="hide-retired" <?= Auth::preference('hide_retired_equipment') ? 'checked' : ''; ?> /> <?= e(t('common.hide_archived')); ?></label>
    </div>
    <div class="table-wrap"><table id="equipment-table" data-sortable><thead><tr><th><button type="button" class="sort-button" data-sort="0"><?= e(t('equipment.field.user')); ?></button></th><th><button type="button" class="sort-button" data-sort="1"><?= e(t('equipment.field.type')); ?></button></th><th><button type="button" class="sort-button" data-sort="2"><?= e(t('equipment.field.manufacturer')); ?></button></th><th><button type="button" class="sort-button" data-sort="3"><?= e(t('equipment.field.name')); ?></button></th><th><button type="button" class="sort-button" data-sort="4"><?= e(t('equipment.field.serial_number')); ?></button></th><th><button type="button" class="sort-button" data-sort="5"><?= e(t('equipment.field.next_inspection')); ?></button></th><th><button type="button" class="sort-button" data-sort="6"><?= e(t('common.status')); ?></button></th><th><?= e(t('common.actions')); ?></th></tr></thead><tbody>
    <?php if (!$equipment): ?><tr data-sortable-row="false"><td colspan="8"><?= e(t('equipment_list.empty')); ?></td></tr><?php endif; ?>
    <?php foreach ($equipment as $item): ?><?php $user = $usersById[(int) ($item['user_id'] ?? 0)] ?? null; $itemId = (int) ($item['id'] ?? 0); $itemName = (string) ($item['name'] ?? ''); ?><tr class="equipment-row<?= ($item['status'] ?? 'active') === 'retired' ? ' equipment-row-retired' : ''; ?>" data-href="/equipment_form.php?id=<?= $itemId; ?>" tabindex="0"><td class="emoji-cell"><?= e($user['emoji'] ?? ''); ?></td><td><?= e($item['equipment_type'] ?? $item['category'] ?? ''); ?></td><td><?= e($item['manufacturer'] ?? ''); ?></td><td><?= e($item['name'] ?? ''); ?></td><td><?= e($item['serial_number'] ?? ''); ?></td><td><?= e($item['next_inspection_date'] ?? ''); ?></td><td><?= e(equipmentStatusLabel((string) ($item['status'] ?? 'active'))); ?></td><td class="actions"><?php if (($item['status'] ?? 'active') !== 'retired'): ?><a class="button-link" href="/inspection.php?id=<?= $itemId; ?>&amp;document_category=inspection"><?= e(t('equipment.record_inspection')); ?></a><?php endif; ?><?php if ($isAdmin): ?><form method="post" class="action-form" data-confirm="<?= e(t('equipment.delete_confirm', ['name' => $itemName])); ?>"><input type="hidden" name="action" value="delete_equipment" /><input type="hidden" name="id" value="<?= $itemId; ?>" /><button type="submit" class="button-danger"><?= e(t('common.delete')); ?></button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<script>
const filter = document.getElementById('equipment-filter');
const table = document.getElementById('equipment-table');
const hideRetired = document.getElementById('hide-retired');
const applyVisibility = function () {
    if (!table) {
        return;
    }
    const query = filter ? filter.value.toLowerCase().trim() : '';
    table.querySelectorAll('tbody tr.equipment-row').forEach(function (row) {
        const matchesFilter = query === '' || row.textContent.toLowerCase().includes(query);
        const hiddenByRetired = !!hideRetired && hideRetired.checked && row.classList.contains('equipment-row-retired');
        row.hidden = !matchesFilter || hiddenByRetired;
    });
};
applyVisibility();
if (hideRetired) {
    hideRetired.addEventListener('change', function () {
        applyVisibility();
        fetch('/preferences.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'key=hide_retired_equipment&value=' + (hideRetired.checked ? '1' : '0'),
        });
    });
}
if (filter && table) {
    table.querySelectorAll('.equipment-row').forEach(function (row) {
        const open = function () { window.location.href = row.dataset.href; };
        row.addEventListener('click', function (event) { if (!event.target.closest('a, button, form')) open(); });
        row.addEventListener('keydown', function (event) { if ((event.key === 'Enter' || event.key === ' ') && !event.target.closest('a, button, form')) { event.preventDefault(); open(); } });
    });
    filter.addEventListener('input', applyVisibility);
}
</script>
<?php pageFooter();
