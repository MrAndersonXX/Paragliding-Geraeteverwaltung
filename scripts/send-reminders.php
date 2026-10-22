<?php

require __DIR__ . '/../src/Storage.php';
require __DIR__ . '/../src/NotificationService.php';

use Glider\I18n;
use Glider\NotificationService;
use Glider\Storage;

$settings = Storage::readSettings();
$equipment = Storage::readEquipment();
$users = Storage::readUsers();
$usersById = [];
foreach ($users as $user) {
    $usersById[(int) ($user['id'] ?? 0)] = $user;
}

$today = new DateTimeImmutable('today');
$service = new NotificationService($settings['mail'] ?? []);
$sent = 0;
foreach ($equipment as $item) {
    if (($item['status'] ?? 'active') === 'retired' || empty($item['notifications']['due'])) {
        continue;
    }
    $dueDate = (string) ($item['next_inspection_date'] ?? '');
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
    if (!$date || $date > $today) {
        continue;
    }
    $user = $usersById[(int) ($item['user_id'] ?? 0)] ?? null;
    if (!$user || !filter_var($user['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
        continue;
    }
    $locale = I18n::forUser($user);
    $result = $service->sendInspectionReminder($user['email'], (string) ($item['name'] ?? I18n::t('equipment.fallback_name', [], $locale)), $dueDate, $locale);
    if ($result['success']) {
        $sent++;
    }
    echo t($result['success'] ? 'reminders.ok' : 'reminders.error') . ': ' . ($item['name'] ?? t('equipment.fallback_name')) . ' -> ' . $result['message'] . PHP_EOL;
}
echo t('reminders.sent_total', ['count' => $sent]) . PHP_EOL;