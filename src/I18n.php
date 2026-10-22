<?php

namespace Glider {

class I18n
{
    public const DEFAULT_LOCALE = 'de';
    public const COOKIE_NAME = 'glider_language';
    public const LANGUAGES = ['de' => 'Deutsch', 'en-GB' => 'English (UK)'];

    private const LOCALES = [
        'de' => ['label' => 'Deutsch', 'flag' => '/assets/flags/de.svg'],
        'en-GB' => ['label' => 'English (UK)', 'flag' => '/assets/flags/gb.svg'],
    ];
    private const LANGUAGE_FILES = ['de' => 'de', 'en-GB' => 'en'];
    private const COOKIE = 'glider_lang';
    private const COOKIE_SECONDS = 31536000;

    private static ?string $locale = null;
    private static array $messages = [];
    public static function locales(): array
    {
        return self::LOCALES;
    }

    public static function locale(): string
    {
        return self::$locale ??= self::detect();
    }

    public static function setLocale(string $locale): bool
    {
        $normalized = self::normalize($locale);
        if ($normalized === null) {
            return false;
        }
        self::$locale = $normalized;
        return true;
    }

    public static function normalize(mixed $locale): ?string
    {
        $locale = strtolower(str_replace('_', '-', trim((string) $locale)));
        return match ($locale) {
            'de', 'de-de' => 'de',
            'en', 'en-gb' => 'en-GB',
            default => null,
        };
    }

    public static function configuredDefault(): ?string
    {
        if (!class_exists(Storage::class)) {
            return null;
        }
        $settings = Storage::readSettings();
        $appSettings = is_array($settings['app'] ?? null) ? $settings['app'] : [];
        if (array_key_exists('language', $appSettings)) {
            return self::normalize($appSettings['language']);
        }
        return self::normalize($settings['regional']['language'] ?? null);
    }

    public static function forUser(?array $user): string
    {
        return self::normalize($user['preferences']['language'] ?? $user['language'] ?? null)
            ?? self::configuredDefault()
            ?? self::DEFAULT_LOCALE;
    }

    public static function applyRequestedLocale(): void
    {
        $requested = self::normalize($_GET['lang'] ?? null);
        if ($requested === null) {
            return;
        }
        self::setLocale($requested);
        setcookie(self::COOKIE, $requested, [
            'expires' => time() + self::COOKIE_SECONDS,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE] = $requested;
    }

    public static function translate(string $key, array $replace = []): string
    {
        $value = self::messages()[$key] ?? self::loadMessages(self::DEFAULT_LOCALE)[$key] ?? $key;
        foreach ($replace as $placeholder => $replacement) {
            $value = str_replace([':' . $placeholder, '{' . $placeholder . '}'], (string) $replacement, $value);
        }
        return $value;
    }

    public static function t(string $key, array $replace = [], ?string $locale = null): string
    {
        if ($locale === null || self::normalize($locale) === self::locale()) {
            return self::translate($key, $replace);
        }
        $messages = self::loadMessages(self::normalize($locale) ?? self::DEFAULT_LOCALE);
        $value = $messages[$key] ?? self::loadMessages(self::DEFAULT_LOCALE)[$key] ?? $key;
        foreach ($replace as $placeholder => $replacement) {
            $value = str_replace([':' . $placeholder, '{' . $placeholder . '}'], (string) $replacement, $value);
        }
        return $value;
    }

    public static function has(string $key): bool
    {
        return isset(self::messages()[$key]) || isset(self::loadMessages(self::DEFAULT_LOCALE)[$key]);
    }

    public static function isSupported(string $locale): bool
    {
        return self::normalize($locale) !== null;
    }

    private static function messages(): array
    {
        if (self::$messages === []) {
            self::$messages = self::loadMessages(self::locale());
        }
        return self::$messages;
    }

    private static function loadMessages(string $locale): array
    {
        $normalizedLocale = self::normalize($locale) ?? self::DEFAULT_LOCALE;
        $legacyLocale = $normalizedLocale === 'en-GB' ? 'en-GB' : 'de';
        $legacyPath = __DIR__ . '/lang/' . $legacyLocale . '.php';
        $legacyMessages = is_file($legacyPath) ? require $legacyPath : [];

        $file = self::LANGUAGE_FILES[$normalizedLocale];
        $path = dirname(__DIR__) . '/lang/' . $file . '.json';
        $jsonMessages = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];

        return array_replace(is_array($legacyMessages) ? $legacyMessages : [], is_array($jsonMessages) ? $jsonMessages : []);
    }

    private static function detect(): string
    {
        $userLocale = self::userLocale();
        if ($userLocale !== null) {
            return $userLocale;
        }
        $storedLocale = $_SESSION['language'] ?? $_COOKIE[self::COOKIE] ?? $_COOKIE[self::COOKIE_NAME] ?? null;
        $normalized = self::normalize($storedLocale);
        if ($normalized !== null) {
            return $normalized;
        }
        $configured = self::configuredDefault();
        if ($configured !== null) {
            return $configured;
        }
        foreach (explode(',', (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')) as $part) {
            $preferred = self::normalize(substr(trim($part), 0, 5));
            if ($preferred !== null) {
                return $preferred;
            }
        }
        return self::DEFAULT_LOCALE;
    }

    private static function userLocale(): ?string
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return null;
        }
        foreach (Storage::readUsers() as $user) {
            if ((int) ($user['id'] ?? 0) === $userId) {
                return self::normalize($user['preferences']['language'] ?? $user['language'] ?? null);
            }
        }
        return null;
    }
}

}

namespace {
    function __(string $key, array $replace = []): string
    {
        return \Glider\I18n::translate($key, $replace);
    }
}
