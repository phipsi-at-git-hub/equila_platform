<?php
// app/Core/Localization/Localization.php

declare(strict_types=1);

namespace App\Core\Localization;

use FilesystemIterator;
use JsonException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

/**
 * Localization
 */
final class Localization
{
    private array $translations;
    private array $fallbackTranslations;

    /**
     * __construct
     *
     * @param string $locale
     * @param string $fallbackLocale
     * @param string $translationsPath
     * @param array $availableLocales
     * @return void
     */
    public function __construct(
        private readonly string $locale,
        private readonly string $fallbackLocale,
        private readonly string $translationsPath,
        private readonly array $availableLocales,
    ) {
        $this->translations = $this->loadLocale($locale);

        $this->fallbackTranslations = $locale === $fallbackLocale
            ? $this->translations
            : $this->loadLocale($fallbackLocale);
    }

    /**
     * locale
     *
     * @return string
     */
    public function locale(): string
    {
        return $this->locale;
    }

    /**
     * fallbackLocale
     *
     * @return string
     */
    public function fallbackLocale(): string
    {
        return $this->fallbackLocale;
    }

    /**
     * availableLocales
     *
     * @return array
     */
    public function availableLocales(): array
    {
        return $this->availableLocales;
    }

    /**
     * get
     *
     * @param string $key
     * @param array $replace
     * @return string
     */
    public function get(string $key, array $replace = []): string
    {
        $value = $this->find($this->translations, $key)
            ?? $this->find($this->fallbackTranslations, $key);

        if (! is_string($value)) {
            return $key;
        }

        foreach ($replace as $name => $replacement) {
            $value = str_replace(
                '{' . $name . '}',
                (string) ($replacement ?? ''),
                $value,
            );
        }

        return $value;
    }

    /**
     * all
     *
     * @return array
     */
    public function all(): array
    {
        return $this->translations;
    }

    /**
     * allLocales
     *
     * @return array
     */
    public function allLocales(): array
    {
        $locales = [];

        foreach ($this->availableLocales as $locale) {
            if ($locale === $this->locale) {
                $locales[$locale] = $this->translations;
                continue;
            }

            if ($locale === $this->fallbackLocale) {
                $locales[$locale] = $this->fallbackTranslations;
                continue;
            }

            $locales[$locale] = $this->loadLocale($locale);
        }

        return $locales;
    }

    /**
     * loadLocale
     *
     * @param string $locale
     * @return array
     */
    private function loadLocale(string $locale): array
    {
        $directory = rtrim($this->translationsPath, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . $locale;

        if (! is_dir($directory)) {
            throw new RuntimeException(
                "Localization directory not found: {$directory}"
            );
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $directory,
                FilesystemIterator::SKIP_DOTS,
            ),
        );

        $files = [];

        foreach ($iterator as $file) {
            if (
                $file->isFile()
                && strtolower($file->getExtension()) === 'json'
            ) {
                $files[] = $file->getPathname();
            }
        }

        sort($files, SORT_STRING);

        $catalogue = [];

        foreach ($files as $file) {
            $contents = file_get_contents($file);

            if ($contents === false) {
                throw new RuntimeException(
                    "Unable to read localization file: {$file}"
                );
            }

            if (trim($contents) === '') {
                continue;
            }

            try {
                $decoded = json_decode(
                    $contents,
                    true,
                    512,
                    JSON_THROW_ON_ERROR,
                );
            } catch (JsonException $exception) {
                throw new RuntimeException(
                    "Invalid localization JSON in {$file}: "
                    . $exception->getMessage(),
                    previous: $exception,
                );
            }

            if (! is_array($decoded)) {
                throw new RuntimeException(
                    "Localization file must contain a JSON object: {$file}"
                );
            }

            $catalogue = $this->mergeWithoutDuplicates(
                $catalogue,
                $decoded,
                $file,
            );
        }

        return $catalogue;
    }

    /**
     * mergeWithoutDuplicates
     *
     * @param array $target
     * @param array $incoming
     * @param string $file
     * @return array
     */
    private function mergeWithoutDuplicates(
        array $target,
        array $incoming,
        string $file,
    ): array {
        foreach ($incoming as $key => $value) {
            if (! array_key_exists($key, $target)) {
                $target[$key] = $value;
                continue;
            }

            if (is_array($target[$key]) && is_array($value)) {
                $target[$key] = $this->mergeWithoutDuplicates(
                    $target[$key],
                    $value,
                    $file,
                );

                continue;
            }

            throw new RuntimeException(
                "Duplicate localization key '{$key}' found in {$file}."
            );
        }

        return $target;
    }

    /**
     * find
     *
     * @param array $translations
     * @param string $key
     * @return mixed
     */
    private function find(array $translations, string $key): mixed
    {
        $value = $translations;

        foreach (explode('.', $key) as $segment) {
            if (
                ! is_array($value)
                || ! array_key_exists($segment, $value)
            ) {
                return null;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}
