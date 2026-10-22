<?php

require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../src/Auth.php';

use Glider\Storage;
use Glider\Auth;

Auth::requireAdmin();
$categories = Storage::readDocumentCategories();
$documents = Storage::readEquipmentDocuments();
$usage = [];
foreach ($documents as $document) {
    $categoryId = (int) ($document['category_id'] ?? 0);
    if ($categoryId > 0) {
        $usage[$categoryId] = ($usage[$categoryId] ?? 0) + 1;
    }
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'delete') {
        $protected = false;
        foreach ($categories as $category) {
            if ((int) ($category['id'] ?? 0) === $id && (in_array(($category['slug'] ?? ''), ['kaufbeleg', 'pruefprotokoll'], true) || in_array(($category['name'] ?? ''), ['Kaufbeleg', 'Prüfprotokoll'], true))) {
                $protected = true;
                break;
            }
        }
        if ($protected) {
            $message = t('categories.protected');
        } elseif (($usage[$id] ?? 0) > 0) {
            $message = t('categories.in_use');
        } else {
            $categories = array_values(array_filter($categories, static fn ($category) => (int) ($category['id'] ?? 0) !== $id));
            Storage::saveDocumentCategories($categories);
            header('Location: /categories.php?saved=1');
            exit;
        }
    }
    $name = trim((string) ($_POST['category_name'] ?? ''));
    if ($action === 'create' && $name !== '') {
        $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
        $categories[] = ['id' => (count($categories) ? max(array_map(fn ($item) => (int) ($item['id'] ?? 0), $categories)) : 0) + 1, 'name' => $name, 'slug' => $slug];
        Storage::saveDocumentCategories($categories);
        $message = t('categories.created');
    }
}

pageHeader(t('categories.title'));
if (isset($_GET['saved'])): ?><div class="alert"><?= e(t('categories.deleted')); ?></div><?php endif; ?>
<?php if ($message !== ''): ?><div class="alert alert-error"><?= e($message); ?></div><?php endif; ?>
<section class="card">
    <h2><?= e(t('categories.new')); ?></h2>
    <form method="post" class="inline-form"><input type="text" name="category_name" placeholder="<?= e(t('categories.placeholder')); ?>" required /><button type="submit"><?= e(t('categories.create')); ?></button></form>
</section>
<section class="card"><h2><?= e(t('categories.existing')); ?></h2><div class="table-wrap"><table id="document-categories-table" data-sortable><thead><tr><th><button type="button" class="sort-button" data-sort="0"><?= e(t('categories.col_category')); ?></button></th><th><button type="button" class="sort-button" data-sort="1" data-sort-type="number"><?= e(t('categories.col_usage')); ?></button></th><th><?= e(t('common.actions')); ?></th></tr></thead><tbody><?php foreach ($categories as $category): ?><?php $categoryId = (int) ($category['id'] ?? 0); ?><?php $categoryUsage = (int) ($usage[$categoryId] ?? 0); ?><?php $protected = in_array(($category['slug'] ?? ''), ['kaufbeleg', 'pruefprotokoll'], true) || in_array(($category['name'] ?? ''), ['Kaufbeleg', 'Prüfprotokoll'], true); ?><tr><td><?= e($category['name'] ?? ''); ?></td><td><?= $categoryUsage; ?></td><td class="actions"><form method="post" class="action-form"><input type="hidden" name="action" value="delete" /><input type="hidden" name="id" value="<?= $categoryId; ?>" /><button type="submit" class="button-muted" <?= ($protected || $categoryUsage > 0) ? 'disabled title="' . e(t($protected ? 'categories.protected' : 'categories.still_used')) . '"' : ''; ?>><?= e(t($protected ? 'categories.not_deletable' : 'common.delete')); ?></button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php pageFooter();
