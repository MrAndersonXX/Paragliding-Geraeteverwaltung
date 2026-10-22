<?php

require_once __DIR__ . '/I18n.php';

use Glider\I18n;

/** Translated plain text; escape it with e() before output. */
function t(string $key, array $params = []): string
{
    return I18n::t($key, $params);
}

/**
 * Translated text as HTML: the translation itself is escaped, the given
 * parameters are inserted as-is (callers pass already escaped markup).
 */
function th(string $key, array $htmlParams = []): string
{
    $html = htmlspecialchars(I18n::t($key), ENT_QUOTES, 'UTF-8');
    $replacements = [];
    foreach ($htmlParams as $name => $value) {
        $replacements['{' . $name . '}'] = (string) $value;
    }
    return strtr($html, $replacements);
}

/** Translated text as a JavaScript string literal for inline scripts. */
function tj(string $key, array $params = []): string
{
    return json_encode(I18n::t($key, $params), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

/** Renders "DE | EN" links that switch the language while staying on the current page. */
function languageSwitcher(): string
{
    $path = (string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $links = [];
    foreach (I18n::LANGUAGES as $code => $name) {
        $query = http_build_query(array_merge($_GET, ['lang' => $code]));
        $active = I18n::locale() === $code;
        $links[] = '<a href="' . htmlspecialchars($path . '?' . $query, ENT_QUOTES, 'UTF-8') . '" hreflang="' . $code . '" lang="' . $code . '" title="' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '"' . ($active ? ' aria-current="true" class="active"' : '') . '>' . strtoupper($code) . '</a>';
    }
    return '<nav class="language-switcher" aria-label="' . htmlspecialchars(I18n::t('nav.language'), ENT_QUOTES, 'UTF-8') . '">' . implode('<span aria-hidden="true">|</span>', $links) . '</nav>';
}
