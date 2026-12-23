<?php

require_once __DIR__ . '/../src/Storage.php';
require_once __DIR__ . '/../src/I18n.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/Auth.php';

use Glider\Auth;
use Glider\I18n;
use Glider\Storage;

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function pageHeader(string $title): void
{
    Auth::requireLogin();
    Storage::ensure();
    $locale = I18n::locale();
    $settings = Storage::readSettings();
    $appName = $settings['app']['name'] ?? 'Glider Equipment Tracker';
    ?>
    <!DOCTYPE html>
    <html lang="<?= e($locale); ?>">
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title><?= e($title); ?> | <?= e($appName); ?></title>
        <link rel="stylesheet" href="/assets/styles.css?v=<?= (int) @filemtime(__DIR__ . '/assets/styles.css'); ?>" />
    </head>
    <body>
    <?php
    $currentUser = Auth::user();
    $script = '/' . basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $activePage = ['/index.php' => '/', '/equipment_form.php' => '/equipment_list.php', '/inspection.php' => '/equipment_list.php'][$script] ?? $script;
    $current = static fn (string $page): string => $page === $activePage ? ' aria-current="page"' : '';
    $adminPages = ['/equipment_types.php', '/users.php', '/categories.php', '/settings.php', '/backup.php', '/database.php', '/audit_log.php'];
    ?>
    <header class="topbar" data-nav>
        <div class="topbar-inner">
        <a class="brand" href="/"><?= e($appName); ?></a>
        <button class="nav-toggle" type="button" data-nav-toggle aria-controls="primary-navigation" aria-expanded="false"><?= e(__('app.menu')); ?></button>
        <nav class="topnav" id="primary-navigation">
            <a href="/"<?= $current('/'); ?>><?= e(__('nav.overview')); ?></a>
            <a href="/equipment_list.php"<?= $current('/equipment_list.php'); ?>><?= e(__('nav.equipment')); ?></a>
            <a href="/calendar.php"<?= $current('/calendar.php'); ?>><?= e(__('nav.calendar')); ?></a>
            <?php if (Auth::isAdmin()): ?>
                <details class="topmenu<?= in_array($activePage, $adminPages, true) ? ' current' : ''; ?>">
                    <summary><?= e(__('layout.eyebrow')); ?></summary>
                    <div class="topmenu-list">
                        <a href="/equipment_types.php"<?= $current('/equipment_types.php'); ?>><?= e(__('nav.equipment_types')); ?></a>
                        <a href="/users.php"<?= $current('/users.php'); ?>><?= e(__('nav.users')); ?></a>
                        <a href="/categories.php"<?= $current('/categories.php'); ?>><?= e(__('nav.documents')); ?></a>
                        <a href="/settings.php"<?= $current('/settings.php'); ?>><?= e(__('nav.settings')); ?></a>
                        <a href="/backup.php"<?= $current('/backup.php'); ?>><?= e(__('nav.import_export')); ?></a>
                        <a href="/database.php"<?= $current('/database.php'); ?>><?= e(__('nav.database')); ?></a>
                        <a href="/audit_log.php"<?= $current('/audit_log.php'); ?>><?= e(__('nav.audit_log')); ?></a>
                    </div>
                </details>
            <?php endif; ?>
        </nav>
        <div class="topnav-end">
            <?php if (Auth::hubMode()): ?><a href="/home/">Idea Hub</a><?php else: ?><a href="/logout.php"><?= e(__('nav.logout')); ?></a><?php endif; ?>
            <a class="nav-user" href="/profile.php"<?= $current('/profile.php'); ?>>
                <span aria-hidden="true"><?= e($currentUser['emoji'] ?? '👤'); ?></span>
                <span><?= e(trim(($currentUser['first_name'] ?? '') . ' ' . ($currentUser['last_name'] ?? ''))); ?></span>
                <?php if (Auth::isAdmin()): ?><span class="role-badge"><?= e(__('nav.administrator')); ?></span><?php endif; ?>
            </a>
            <details class="language-switcher">
                <summary aria-label="<?= e(__('language.choose')); ?>" title="<?= e(__('language.choose')); ?>"><img src="<?= e(I18n::locales()[$locale]['flag']); ?>" alt="" /></summary>
                <div class="language-options">
                    <?php foreach (I18n::locales() as $language => $languageInfo): ?>
                        <?php if ($language === $locale) { continue; } ?>
                        <form method="post" action="/language.php">
                            <input type="hidden" name="language" value="<?= e($language); ?>" />
                            <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? '/'); ?>" />
                            <button type="submit" class="language-option" aria-label="<?= e($languageInfo['label']); ?>" title="<?= e($languageInfo['label']); ?>"><img src="<?= e($languageInfo['flag']); ?>" alt="" /></button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </details>
        </div>
        </div>
    </header>
    <main class="container">
        <div class="page-heading">
            <h1><?= e($title); ?></h1>
        </div>
    <?php
}

/**
 * Renders a compact popup emoji picker: categories as tabs, skin-tone variants
 * are hidden behind the base emoji and only offered once that emoji is chosen.
 */
function emojiPicker(array $groups, string $selected, string $fieldName = 'emoji'): void
{
    $fieldId = 'selected-' . preg_replace('/[^a-z0-9_-]/i', '', $fieldName);
    ?>
    <div class="emoji-picker" data-emoji-picker>
        <input type="hidden" name="<?= e($fieldName); ?>" id="<?= e($fieldId); ?>" value="<?= e($selected); ?>" required />
        <button type="button" class="emoji-picker-trigger" data-emoji-trigger aria-haspopup="true" aria-expanded="false">
            <span class="emoji-picker-preview" data-emoji-preview><?= e($selected !== '' ? $selected : '😀'); ?></span>
            <span><?= e(__('emoji.choose')); ?></span>
        </button>
        <div class="emoji-popup" data-emoji-popup hidden>
            <div class="emoji-popup-tabs" role="tablist">
                <?php $first = true;
                foreach ($groups as $groupName => $subgroups): ?>
                    <button type="button" class="emoji-tab<?= $first ? ' active' : ''; ?>" data-emoji-tab="<?= e($groupName); ?>" role="tab"><?= e(emojiGroupLabel($groupName)); ?></button>
                    <?php $first = false;
                endforeach; ?>
            </div>
            <div class="emoji-popup-body">
                <?php $first = true;
                foreach ($groups as $groupName => $subgroups): ?>
                    <div class="emoji-tab-panel<?= $first ? ' active' : ''; ?>" data-emoji-panel="<?= e($groupName); ?>">
                        <?php foreach ($subgroups as $subgroupName => $items): ?>
                            <?php if (count($subgroups) > 1): ?><h4 class="emoji-subgroup-title"><?= e($subgroupName); ?></h4><?php endif; ?>
                            <div class="emoji-grid">
                                <?php foreach ($items as $item):
                                    $variantEmojis = array_column($item['variants'], 'emoji');
                                    $isSelected = $selected === $item['emoji'] || in_array($selected, $variantEmojis, true);
                                    $swatches = $item['variants'] ? array_merge([['emoji' => $item['emoji'], 'name' => $item['name']]], $item['variants']) : [];
                                    ?>
                                    <button type="button" class="emoji-option<?= $isSelected ? ' selected' : ''; ?>" data-emoji="<?= e($item['emoji']); ?>" title="<?= e($item['name']); ?>" aria-label="<?= e($item['name']); ?>"<?= $swatches ? ' data-variants="' . e(json_encode($swatches, JSON_UNESCAPED_UNICODE)) . '"' : ''; ?>><?= e($item['emoji']); ?></button>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php $first = false;
                endforeach; ?>
            </div>
        </div>
    </div>
    <?php
}

/** Unicode emoji group names (e.g. "Smileys & Emotion") shown in the active language. */
function emojiGroupLabel(string $groupName): string
{
    $key = 'emoji.group.' . trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($groupName)), '_');
    return I18n::has($key) ? t($key) : $groupName;
}

function equipmentStatusLabel(string $status): string
{
    $key = 'equipment_status.' . $status;
    return I18n::has($key) ? t($key) : $status;
}

function accountStatusLabel(string $status): string
{
    $key = 'account_status.' . $status;
    return t(I18n::has($key) ? $key : 'account_status.active');
}

function roleLabel(?string $role): string
{
    return t($role === 'admin' ? 'role.admin' : 'role.user');
}

function pageFooter(): void
{
    ?>
    <script src="/assets/emoji-picker.js"></script>
    <script src="/assets/table-sort.js"></script>
    <script>
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
    document.querySelectorAll('form[data-edit-form]').forEach(function (form) {
        let changed = false;
        form.addEventListener('input', function () { changed = true; });
        form.addEventListener('change', function () { changed = true; });
        form.addEventListener('submit', function () { changed = false; });
        document.querySelectorAll('a[href]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                if (!changed || link.target === '_blank' || link.href === window.location.href) {
                    return;
                }
                const leaveAndSave = window.confirm(<?= json_encode(__('form.leave_without_saving'), JSON_UNESCAPED_UNICODE); ?>);
                if (!leaveAndSave) {
                    event.preventDefault();
                    return;
                }
                event.preventDefault();
                const returnTo = form.querySelector('input[name="return_to"]');
                if (returnTo) {
                    const target = new URL(link.href);
                    returnTo.value = target.pathname + target.search;
                }
                form.submit();
            });
        });
    });
    document.querySelectorAll('[data-nav-toggle]').forEach(function (toggle) {
        const bar = toggle.closest('[data-nav]');
        toggle.addEventListener('click', function () {
            toggle.setAttribute('aria-expanded', String(bar.classList.toggle('menu-open')));
        });
        const menus = bar.querySelectorAll('details');
        document.addEventListener('click', function (event) {
            menus.forEach(function (menu) { if (!menu.contains(event.target)) { menu.open = false; } });
        });
        bar.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') { return; }
            menus.forEach(function (menu) {
                if (menu.open) { menu.open = false; menu.querySelector('summary').focus(); }
            });
        });
    });
    </script>
    </main>
    </body>
    </html>
    <?php
}
