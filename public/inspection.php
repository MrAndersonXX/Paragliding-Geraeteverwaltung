<?php

require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../src/InspectionCalculator.php';
require_once __DIR__ . '/../src/Auth.php';

use Glider\InspectionCalculator;
use Glider\Storage;
use Glider\Auth;

Auth::requireActiveAccount();
Storage::ensure();
$equipment = Storage::readEquipment();
$documentCategories = Storage::readDocumentCategories();
$selectedCategoryId = 0;
if (($_GET['document_category'] ?? '') === 'inspection') {
    foreach ($documentCategories as $category) {
        if (($category['slug'] ?? '') === 'pruefprotokoll' || ($category['name'] ?? '') === 'Prüfprotokoll') {
            $selectedCategoryId = (int) ($category['id'] ?? 0);
            break;
        }
    }
}
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$itemIndex = null;
$item = null;
foreach ($equipment as $index => $existing) {
    if ((int) ($existing['id'] ?? 0) === $id) {
        $itemIndex = $index;
        $item = $existing;
        break;
    }
}

if ($item === null) {
    header('Location: /equipment_list.php');
    exit;
}
if (!Auth::isAdmin() && (int) ($item['user_id'] ?? 0) !== (int) (Auth::user()['id'] ?? 0)) {
    http_response_code(403);
    exit(t('error.access_denied'));
}

$message = '';
$lastInspectionDate = (string) ($item['last_inspection_date'] ?? '');
$inspectionIntervalMonths = (int) ($item['inspection_interval_months'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lastInspectionDate = trim((string) ($_POST['last_inspection_date'] ?? ''));
    $inspectionIntervalMonths = (int) ($_POST['inspection_interval_months'] ?? 0);
    $purchaseDate = trim((string) ($item['purchase_date'] ?? ''));
    $nextInspectionDate = InspectionCalculator::nextDate($lastInspectionDate, $inspectionIntervalMonths);
    $uploadedDocuments = $_FILES['documents'] ?? [];
    $documentCategoryIds = $_POST['document_category_ids'] ?? [];
    $documentCategoryIds = is_array($documentCategoryIds) ? $documentCategoryIds : [];
    $documents = Storage::readEquipmentDocuments();
    $newDocuments = [];
    $allowedMimeTypes = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'text/plain',
    ];
    $uploadCount = is_array($uploadedDocuments['name'] ?? null) ? count($uploadedDocuments['name']) : 0;
    if ($purchaseDate === '' || InspectionCalculator::nextDate($purchaseDate, 1) === '') {
        $message = t('inspection.purchase_date_missing');
    } elseif ($inspectionIntervalMonths <= 0) {
        $message = t('validation.interval_required');
    } elseif ($lastInspectionDate === '' || $lastInspectionDate < $purchaseDate || $nextInspectionDate === '') {
        $message = t('inspection.invalid_date');
    } elseif ($uploadCount !== count($documentCategoryIds)) {
        $message = t('inspection.category_required_each');
    } else {
        $categoryIds = array_fill_keys(array_map('intval', array_column($documentCategories, 'id')), true);
        $pendingDocuments = [];
        foreach ($documentCategoryIds as $index => $categoryId) {
            $error = (int) ($uploadedDocuments['error'][$index] ?? UPLOAD_ERR_NO_FILE);
            if ($error === UPLOAD_ERR_NO_FILE) {
                if (trim((string) $categoryId) !== '') {
                    $message = t('inspection.file_required_each');
                    break;
                }
                continue;
            }
            if ($error !== UPLOAD_ERR_OK || !isset($categoryIds[(int) $categoryId])) {
                $message = t('inspection.upload_invalid');
                break;
            }
            if ((int) ($uploadedDocuments['size'][$index] ?? 0) > 10 * 1024 * 1024) {
                $message = t('inspection.file_too_large');
                break;
            }
            $temporaryPath = $uploadedDocuments['tmp_name'][$index] ?? '';
            $mimeType = $temporaryPath !== '' ? (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath) : false;
            if (!is_string($mimeType) || !in_array($mimeType, $allowedMimeTypes, true)) {
                $message = t('inspection.file_type_not_allowed');
                break;
            }
            $originalName = basename((string) ($uploadedDocuments['name'][$index] ?? t('inspection.document_fallback_name')));
            $storedName = bin2hex(random_bytes(16)) . '-' . preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);
            $pendingDocuments[] = [
                'equipment_id' => $id,
                'category_id' => (int) $categoryId,
                'original_name' => $originalName,
                'stored_name' => $storedName,
                'mime_type' => $mimeType,
                'file_size' => (int) $uploadedDocuments['size'][$index],
                'uploaded_at' => date('c'),
                'inspection_date' => $lastInspectionDate,
                'temporary_path' => $temporaryPath,
            ];
        }
        if ($message === '') {
            $nextDocumentId = $documents === [] ? 0 : max(array_map(fn ($document) => (int) ($document['id'] ?? 0), $documents));
            foreach ($pendingDocuments as $pendingDocument) {
                $storedPath = Storage::equipmentUploadDirectory() . '/' . $pendingDocument['stored_name'];
                if (!move_uploaded_file($pendingDocument['temporary_path'], $storedPath)) {
                    $message = t('inspection.store_failed');
                    break;
                }
                unset($pendingDocument['temporary_path']);
                $pendingDocument['id'] = ++$nextDocumentId;
                $newDocuments[] = $pendingDocument;
            }
            if ($message !== '') {
                foreach ($newDocuments as $newDocument) {
                    @unlink(Storage::equipmentUploadDirectory() . '/' . $newDocument['stored_name']);
                }
                $newDocuments = [];
            }
        }
        if ($message === '') {
            $equipment[$itemIndex]['last_inspection_date'] = $lastInspectionDate;
            $equipment[$itemIndex]['inspection_interval_months'] = $inspectionIntervalMonths;
            $equipment[$itemIndex]['next_inspection_date'] = $nextInspectionDate;
            $inspectionHistory = is_array($equipment[$itemIndex]['inspection_history'] ?? null)
                ? $equipment[$itemIndex]['inspection_history']
                : [];
            $historyExists = false;
            foreach ($inspectionHistory as $inspection) {
                if (trim((string) ($inspection['date'] ?? '')) === $lastInspectionDate) {
                    $historyExists = true;
                    break;
                }
            }
            if (!$historyExists) {
                $nextHistoryId = $inspectionHistory === []
                    ? 0
                    : max(array_map(static fn ($inspection) => (int) ($inspection['id'] ?? 0), $inspectionHistory));
                $inspectionHistory[] = [
                    'id' => $nextHistoryId + 1,
                    'date' => $lastInspectionDate,
                    'label' => '',
                    'recorded_at' => date('c'),
                ];
                $equipment[$itemIndex]['inspection_history'] = $inspectionHistory;
            }
            if ($newDocuments !== []) {
                $documents = array_merge($documents, $newDocuments);
                Storage::saveEquipmentDocuments($documents);
            }
            Storage::saveEquipment($equipment);
            header('Location: /equipment_list.php?saved=1');
            exit;
        }
    }
}

pageHeader(t('page.inspection'));
if ($message !== ''): ?><div class="alert alert-error"><?= e($message); ?></div><?php endif; ?>
<section class="card">
    <h2><?= e($item['name'] ?? t('equipment.fallback_name')); ?></h2>
    <p><?= e(t('inspection.intro')); ?></p>
    <form method="post" class="stacked-form" enctype="multipart/form-data">
        <input type="hidden" name="id" value="<?= (int) $id; ?>" />
        <label><?= e(t('inspection.performed')); ?><input type="date" name="last_inspection_date" value="<?= e($lastInspectionDate); ?>" required /></label>
        <label><?= e(t('inspection.interval_future')); ?><input type="number" name="inspection_interval_months" min="1" value="<?= $inspectionIntervalMonths; ?>" required /></label>
        <p class="form-hint"><?= e(t('inspection.purchase_date_hint', ['date' => $item['purchase_date'] ?? t('common.not_set')])); ?></p>
        <fieldset>
            <legend><?= e(t('inspection.documents_legend')); ?></legend>
            <div id="document-upload-list">
                <div class="document-upload-row">
                    <input type="file" name="documents[]" accept=".pdf,.jpg,.jpeg,.png,.webp,.txt" />
                    <select name="document_category_ids[]"><option value=""><?= e(t('inspection.choose_category')); ?></option><?php foreach ($documentCategories as $category): ?><option value="<?= (int) ($category['id'] ?? 0); ?>" <?= (int) ($category['id'] ?? 0) === $selectedCategoryId ? 'selected' : ''; ?>><?= e($category['name'] ?? ''); ?></option><?php endforeach; ?></select>
                </div>
            </div>
            <button type="button" class="button-muted" id="add-document"><?= e(t('inspection.add_document')); ?></button>
        </fieldset>
        <div class="button-row"><button type="submit"><?= e(t('inspection.save')); ?></button><a class="button-link" href="/equipment_list.php"><?= e(t('common.cancel')); ?></a></div>
    </form>
</section>
<script>
const documentUploadList = document.getElementById('document-upload-list');
const addDocumentButton = document.getElementById('add-document');
if (documentUploadList && addDocumentButton) {
    const updateDocumentRequirement = function (row) {
        const file = row.querySelector('input[type="file"]');
        const category = row.querySelector('select');
        category.required = file.files.length > 0;
    };
    documentUploadList.querySelectorAll('.document-upload-row').forEach(function (row) {
        row.querySelector('input[type="file"]').addEventListener('change', function () { updateDocumentRequirement(row); });
    });
    addDocumentButton.addEventListener('click', function () {
        const row = documentUploadList.firstElementChild.cloneNode(true);
        row.querySelector('input').value = '';
        row.querySelector('select').value = '';
        row.querySelector('input[type="file"]').addEventListener('change', function () { updateDocumentRequirement(row); });
        documentUploadList.appendChild(row);
    });
}
</script>
<?php pageFooter();
