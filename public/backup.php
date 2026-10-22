<?php

require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../src/BackupManager.php';

use Glider\Auth;
use Glider\BackupManager;

Auth::requireAdmin();

$message = '';
$messageClass = 'alert';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'export') {
        $archivePath = BackupManager::createArchive('export');
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="glider-backup-' . gmdate('Ymd-His') . '.zip"');
        header('Content-Length: ' . filesize($archivePath));
        readfile($archivePath);
        unlink($archivePath);
        exit;
    }

    if ($action === 'import') {
        if (empty($_POST['confirm_overwrite'])) {
            $message = t('backup.confirm_required');
            $messageClass = 'alert alert-error';
        } elseif (!isset($_FILES['backup_file']) || $_FILES['backup_file']['error'] !== UPLOAD_ERR_OK) {
            $message = t('backup.no_file');
            $messageClass = 'alert alert-error';
        } else {
            $result = BackupManager::restoreArchive($_FILES['backup_file']['tmp_name']);
            $message = $result['message'];
            $messageClass = $result['success'] ? 'alert' : 'alert alert-error';
            if ($result['success']) {
                Auth::logout();
                header('Location: /login.php?imported=1');
                exit;
            }
        }
    }
}

$safetyBackups = BackupManager::listSafetyBackups();

pageHeader(t('page.backup'));
if ($message !== ''): ?><div class="<?= e($messageClass); ?>"><?= e($message); ?></div><?php endif; ?>
<section class="card edit-surface">
    <div class="edit-header"><div><p class="eyebrow"><?= e(t('common.system_admin')); ?></p><h2><?= e(t('backup.export_heading')); ?></h2></div></div>
    <p class="form-hint"><?= e(t('backup.export_hint')); ?></p>
    <form method="post">
        <div class="button-row">
            <button type="submit" name="action" value="export"><?= e(t('backup.export_button')); ?></button>
        </div>
    </form>
</section>
<section class="card edit-surface">
    <div class="edit-header"><div><p class="eyebrow"><?= e(t('common.system_admin')); ?></p><h2><?= e(t('backup.import_heading')); ?></h2></div></div>
    <p class="form-hint"><?= th('backup.import_hint', ['path' => '<code>storage/app/backups/</code>']); ?></p>
    <form method="post" enctype="multipart/form-data" class="stacked-form" data-confirm="<?= e(t('backup.import_confirm')); ?>">
        <div class="row two-col">
            <label><?= e(t('backup.file_label')); ?><input type="file" name="backup_file" accept=".zip" required /></label>
        </div>
        <div class="row two-col">
            <label><input type="checkbox" name="confirm_overwrite" value="1" required /> <?= e(t('backup.confirm_checkbox')); ?></label>
        </div>
        <div class="button-row">
            <button type="submit" name="action" value="import"><?= e(t('backup.import_button')); ?></button>
        </div>
    </form>
</section>
<?php if ($safetyBackups !== []): ?>
<section class="card edit-surface">
    <div class="edit-header"><div><p class="eyebrow"><?= e(t('common.system_admin')); ?></p><h2><?= e(t('backup.safety_heading')); ?></h2></div></div>
    <p class="form-hint"><?= th('backup.safety_hint', ['path' => '<code>storage/app/backups/</code>']); ?></p>
    <div class="detail-grid">
        <?php foreach ($safetyBackups as $backup): ?>
            <div class="detail-row">
                <span class="detail-label"><?= e($backup['name']); ?></span>
                <span class="detail-value"><?= e(date(t('format.datetime_short'), strtotime($backup['created_at']))); ?> · <?= e(number_format($backup['size'] / 1024, 0, t('format.decimal_point'), t('format.thousands_separator'))); ?> KB</span>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php pageFooter();
