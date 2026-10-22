<?php

namespace Glider;

final class VersionInfo
{
    public static function collect(): array
    {
        return [
            'app' => self::appVersion(),
            'php' => PHP_VERSION,
            'web_server' => self::webServerVersion(),
            'composer_cli' => self::composerCliVersion(),
            'extensions' => self::phpExtensions(),
            'composer_packages' => self::composerPackages(),
            'alpine_packages' => self::alpinePackages(),
        ];
    }

    private static function appVersion(): string
    {
        $path = dirname(__DIR__) . '/VERSION';
        $version = is_file($path) ? trim((string) file_get_contents($path)) : '';
        return $version !== '' ? $version : 'unknown';
    }

    private static function composerCliVersion(): ?string
    {
        $binary = '/usr/local/bin/composer';
        if (!is_executable($binary) || !function_exists('proc_open')) {
            return null;
        }

        $process = @proc_open([$binary, '--version', '--no-ansi'], [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes);
        if (!is_resource($process)) {
            return null;
        }

        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        return $exitCode === 0 && preg_match('/Composer version\s+([^\s]+)/', $output, $matches)
            ? $matches[1]
            : null;
    }

    private static function webServerVersion(): ?string
    {
        $software = (string) ($_SERVER['SERVER_SOFTWARE'] ?? '');
        return preg_match('/^nginx\/([0-9][0-9A-Za-z.+~-]*)$/', $software, $matches)
            ? $matches[1]
            : null;
    }

    private static function phpExtensions(): array
    {
        $extensions = [];
        foreach (get_loaded_extensions() as $name) {
            $version = phpversion($name);
            $extensions[] = [
                'name' => $name,
                'version' => is_string($version) && $version !== '' ? $version : PHP_VERSION,
            ];
        }
        usort($extensions, static fn (array $left, array $right): int => strcasecmp($left['name'], $right['name']));
        return $extensions;
    }

    private static function composerPackages(): array
    {
        $path = dirname(__DIR__) . '/vendor/composer/installed.json';
        if (!is_file($path)) {
            return [];
        }

        $installed = json_decode((string) file_get_contents($path), true);
        $packages = is_array($installed['packages'] ?? null) ? $installed['packages'] : (is_array($installed) ? $installed : []);
        $result = [];
        foreach ($packages as $package) {
            if (!is_array($package) || !isset($package['name'])) {
                continue;
            }
            $result[] = [
                'name' => (string) $package['name'],
                'version' => (string) ($package['pretty_version'] ?? $package['version'] ?? 'unknown'),
            ];
        }
        usort($result, static fn (array $left, array $right): int => strcasecmp($left['name'], $right['name']));
        return $result;
    }

    private static function alpinePackages(): array
    {
        $path = '/lib/apk/db/installed';
        if (!is_file($path)) {
            return [];
        }

        $contents = file_get_contents($path);
        if (!is_string($contents)) {
            return [];
        }

        $packages = [];
        foreach (preg_split('/\n\n+/', trim($contents)) ?: [] as $record) {
            $name = null;
            $version = null;
            foreach (explode("\n", $record) as $line) {
                if (str_starts_with($line, 'P:')) {
                    $name = substr($line, 2);
                } elseif (str_starts_with($line, 'V:')) {
                    $version = substr($line, 2);
                }
            }
            if ($name !== null && $version !== null) {
                $packages[] = ['name' => $name, 'version' => $version];
            }
        }

        usort($packages, static fn (array $left, array $right): int => strcasecmp($left['name'], $right['name']));
        return $packages;
    }
}