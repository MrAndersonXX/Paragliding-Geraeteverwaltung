<?php

require __DIR__ . '/_layout.php';

use Glider\Auth;
use Glider\Database;
use Glider\Storage;

Auth::requireAdmin();
Storage::ensure();

const DB_PAGE_SIZE = 50;
const JSON_PRETTY = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

$pdo = Database::pdo();
if (empty($_SESSION['db_csrf'])) {
    $_SESSION['db_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['db_csrf'];

$message = '';
$messageClass = 'alert';
$collection = (string) ($_GET['collection'] ?? $_POST['collection'] ?? '');
$objectName = (string) ($_GET['object'] ?? $_POST['object'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
            throw new RuntimeException(t('database.csrf_invalid'));
        }

        if (in_array($action, ['save_record', 'delete_record'], true) && $collection !== '') {
            $recordId = (string) ($_POST['record_id'] ?? '');
            if (!preg_match('/^-?\d+$/', $recordId)) {
                throw new RuntimeException(t('database.invalid_id'));
            }
            if ($action === 'delete_record') {
                $pdo->prepare('DELETE FROM data_records WHERE collection = ? AND record_id = ?')->execute([$collection, $recordId]);
                $message = t('database.deleted');
            } else {
                $decoded = json_decode((string) ($_POST['data'] ?? ''), true);
                if (!is_array($decoded) || array_is_list($decoded)) {
                    throw new RuntimeException(t('database.invalid_json'));
                }
                $decoded['id'] = (int) $recordId;
                $stmt = $pdo->prepare('SELECT COALESCE(MAX(position), -1) + 1 FROM data_records WHERE collection = ?');
                $stmt->execute([$collection]);
                $pdo->prepare('INSERT INTO data_records (collection, record_id, position, data) VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE data = VALUES(data)')
                    ->execute([$collection, $recordId, (int) $stmt->fetchColumn(), json_encode($decoded, JSON_PRETTY | JSON_THROW_ON_ERROR)]);
                $pdo->prepare('DELETE FROM data_objects WHERE name = ?')->execute([$collection]);
                $message = t('database.saved');
            }
        } elseif ($action === 'save_object' && $objectName !== '') {
            $decoded = json_decode((string) ($_POST['data'] ?? ''), true);
            if (!is_array($decoded)) {
                throw new RuntimeException(t('database.invalid_json'));
            }
            $pdo->prepare('INSERT INTO data_objects (name, data) VALUES (?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data)')
                ->execute([$objectName, json_encode($decoded, JSON_PRETTY | JSON_THROW_ON_ERROR)]);
            $message = t('database.saved');
        }
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageClass = 'alert alert-error';
    }
}

$collections = $pdo->query('SELECT collection, COUNT(*) AS cnt FROM data_records GROUP BY collection ORDER BY collection')->fetchAll();
$objects = $pdo->query("SELECT name, LENGTH(data) AS size FROM data_objects WHERE name NOT LIKE '\\_%' ORDER BY name")->fetchAll();

$editRecord = null;
$newRecord = isset($_GET['new']);
$records = [];
$total = 0;
$page = max(1, (int) ($_GET['page'] ?? 1));
if ($collection !== '') {
    if (isset($_GET['edit'])) {
        $stmt = $pdo->prepare('SELECT record_id, data FROM data_records WHERE collection = ? AND record_id = ?');
        $stmt->execute([$collection, (string) $_GET['edit']]);
        $editRecord = $stmt->fetch() ?: null;
    } elseif (!$newRecord) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM data_records WHERE collection = ?');
        $stmt->execute([$collection]);
        $total = (int) $stmt->fetchColumn();
        $stmt = $pdo->prepare('SELECT record_id, LEFT(data, 160) AS preview FROM data_records WHERE collection = ? ORDER BY position, record_id LIMIT ' . DB_PAGE_SIZE . ' OFFSET ' . (($page - 1) * DB_PAGE_SIZE));
        $stmt->execute([$collection]);
        $records = $stmt->fetchAll();
    }
}

$objectData = null;
if ($objectName !== '') {
    $stmt = $pdo->prepare('SELECT data FROM data_objects WHERE name = ?');
    $stmt->execute([$objectName]);
    $raw = $stmt->fetchColumn();
    $objectData = $raw === false ? null : (json_encode(json_decode((string) $raw, true), JSON_PRETTY) ?: (string) $raw);
}

$prettify = static fn (string $raw): string => json_encode(json_decode($raw, true), JSON_PRETTY) ?: $raw;
$base = '/database.php';

pageHeader(t('database.title'));
if ($message !== ''): ?><div class="<?= e($messageClass); ?>"><?= e($message); ?></div><?php endif; ?>

<section class="card">
    <h2><?= e(t('database.tables')); ?></h2>
    <p class="form-hint"><?= e(t('database.hint')); ?></p>
    <div class="table-wrap"><table>
        <thead><tr><th><?= e(t('database.name')); ?></th><th><?= e(t('database.type')); ?></th><th><?= e(t('database.size')); ?></th></tr></thead>
        <tbody>
        <?php foreach ($collections as $row): ?>
            <tr><td><a href="<?= e($base . '?collection=' . rawurlencode($row['collection'])); ?>"><?= e($row['collection']); ?></a></td><td><?= e(t('database.type_records')); ?></td><td><?= (int) $row['cnt']; ?></td></tr>
        <?php endforeach; ?>
        <?php foreach ($objects as $row): ?>
            <tr><td><a href="<?= e($base . '?object=' . rawurlencode($row['name'])); ?>"><?= e($row['name']); ?></a></td><td><?= e(t('database.type_object')); ?></td><td><?= (int) $row['size']; ?> B</td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<?php if ($collection !== '' && ($editRecord !== null || $newRecord)): ?>
<section class="card edit-surface">
    <div class="edit-header"><div><p class="eyebrow"><?= e($collection); ?></p><h2><?= e($editRecord ? t('database.edit_record', ['id' => $editRecord['record_id']]) : t('database.new_record')); ?></h2></div>
        <a class="button-link button-secondary" href="<?= e($base . '?collection=' . rawurlencode($collection)); ?>"><?= e(t('common.cancel')); ?></a></div>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e($csrf); ?>" />
        <input type="hidden" name="collection" value="<?= e($collection); ?>" />
        <?php if ($editRecord): ?>
            <input type="hidden" name="record_id" value="<?= e($editRecord['record_id']); ?>" />
        <?php else: ?>
            <label><?= e(t('database.record_id')); ?><input type="number" name="record_id" required /></label>
        <?php endif; ?>
        <label><?= e(t('database.json')); ?><textarea name="data" rows="24" spellcheck="false" style="font-family:monospace"><?= e($editRecord ? $prettify($editRecord['data']) : '{}'); ?></textarea></label>
        <div class="button-row"><button type="submit" name="action" value="save_record"><?= e(t('database.save')); ?></button></div>
    </form>
</section>
<?php elseif ($collection !== ''): ?>
<section class="card">
    <div class="list-toolbar"><div><h2><?= e($collection); ?> (<?= $total; ?>)</h2></div>
        <a class="button-link" href="<?= e($base . '?collection=' . rawurlencode($collection) . '&new=1'); ?>"><?= e(t('database.new_record')); ?></a></div>
    <div class="table-wrap"><table>
        <thead><tr><th>ID</th><th><?= e(t('database.preview')); ?></th><th></th></tr></thead>
        <tbody>
        <?php foreach ($records as $row): ?>
            <tr>
                <td><?= e($row['record_id']); ?></td>
                <td><code><?= e(preg_replace('/\s+/', ' ', $row['preview'])); ?></code></td>
                <td>
                    <a class="button-link" href="<?= e($base . '?collection=' . rawurlencode($collection) . '&edit=' . rawurlencode((string) $row['record_id'])); ?>"><?= e(t('common.edit')); ?></a>
                    <form method="post" class="action-form" data-confirm="<?= e(t('database.confirm_delete')); ?>">
                        <input type="hidden" name="csrf" value="<?= e($csrf); ?>" />
                        <input type="hidden" name="collection" value="<?= e($collection); ?>" />
                        <input type="hidden" name="record_id" value="<?= e($row['record_id']); ?>" />
                        <button type="submit" name="action" value="delete_record" class="button-danger"><?= e(t('common.delete')); ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php if ($page > 1 || $page * DB_PAGE_SIZE < $total): ?>
    <nav class="audit-pagination">
        <?php if ($page > 1): ?><a class="button-link button-secondary" href="<?= e($base . '?collection=' . rawurlencode($collection) . '&page=' . ($page - 1)); ?>"><?= e(t('audit.previous')); ?></a><?php endif; ?>
        <?php if ($page * DB_PAGE_SIZE < $total): ?><a class="button-link" href="<?= e($base . '?collection=' . rawurlencode($collection) . '&page=' . ($page + 1)); ?>"><?= e(t('audit.next')); ?></a><?php endif; ?>
    </nav>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($objectName !== '' && $objectData !== null): ?>
<section class="card edit-surface">
    <div class="edit-header"><div><p class="eyebrow"><?= e(t('database.type_object')); ?></p><h2><?= e($objectName); ?></h2></div>
        <a class="button-link button-secondary" href="<?= e($base); ?>"><?= e(t('common.cancel')); ?></a></div>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= e($csrf); ?>" />
        <input type="hidden" name="object" value="<?= e($objectName); ?>" />
        <label><?= e(t('database.json')); ?><textarea name="data" rows="24" spellcheck="false" style="font-family:monospace"><?= e($objectData); ?></textarea></label>
        <div class="button-row"><button type="submit" name="action" value="save_object"><?= e(t('database.save')); ?></button></div>
    </form>
</section>
<?php endif; ?>
<?php pageFooter();
