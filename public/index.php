<?php

require __DIR__ . '/_layout.php';
require_once __DIR__ . '/../src/Auth.php';

use Glider\Storage;
use Glider\Auth;

Auth::requireActiveAccount();
Storage::ensure();
$settings = Storage::readSettings();
$appName = $settings['app']['name'] ?? 'Glider Equipment Tracker';
$timezone = $settings['app']['timezone'] ?? 'Europe/Berlin';
$equipment = Storage::readEquipment();
$currentUser = Auth::user();
if (!Auth::isAdmin()) {
    $equipment = array_values(array_filter($equipment, static fn ($item) => (int) ($item['user_id'] ?? 0) === (int) ($currentUser['id'] ?? 0)));
}
$counts = ['active' => 0, 'inspection' => 0, 'retired' => 0];
foreach ($equipment as $item) {
    $status = $item['status'] ?? 'active';
    if (isset($counts[$status])) {
        $counts[$status]++;
    }
}
?>
<?php pageHeader(t('page.overview')); ?>
        <section class="card page-intro">
            <p class="eyebrow"><?= e(t('index.eyebrow')); ?></p>
            <h2><?= htmlspecialchars($appName); ?></h2>
            <p><?= e(t('index.intro')); ?></p>
        </section>
        <section class="card stats-grid">
            <div class="stat-box"><span><?= e(t('index.stat_active')); ?></span><strong><?= $counts['active']; ?></strong></div>
            <div class="stat-box"><span><?= e(t('index.stat_inspection')); ?></span><strong><?= $counts['inspection']; ?></strong></div>
            <div class="stat-box"><span><?= e(t('index.stat_retired')); ?></span><strong><?= $counts['retired']; ?></strong></div>
        </section>
        <section class="card">
            <h2><?= e(t('index.system')); ?></h2>
            <ul>
                <li><?= e(t('index.timezone', ['value' => $timezone])); ?></li>
                <li><?= e(t('index.smtp', ['value' => t(!empty($settings['mail']['host']) ? 'common.configured' : 'common.not_configured_lower')])); ?></li>
                <li><?= e(t('index.calendar', ['value' => t(!empty($settings['calendar']['url']) ? 'common.configured' : 'common.not_configured_lower')])); ?></li>
            </ul>
        </section>
<?php pageFooter(); ?>
