<?php
// app/Services/System/SystemSettingService.php

declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\SystemSetting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * SystemSettingService
 */
final class SystemSettingService
{
    /**
     * getValue
     * 
     * Get a system setting.
     *
     * @param string $key
     * @return ?string
     */
    public function getValue(string $key): ?string
    {
        return SystemSetting::query()
            ->where('key', $key)
            ->value('value');
    }

    /**
     * getRequiredValue
     * 
     * Get a required system setting.
     *
     * @param string $key
     * @return string
     */
    public function getRequiredValue(string $key): string
    {
        $value = $this->getValue($key);

        if ($value === null) {
            throw new RuntimeException(
                "Required system setting [{$key}] does not exist.",
            );
        }

        return $value;
    }

    /**
     * getValues
     * 
     * Get multiple system settings.
     *
     * @param array $keys
     * @return array
     */
    public function getValues(array $keys): array
    {
        return SystemSetting::query()
            ->whereIn('key', $keys)
            ->pluck('value', 'key')
            ->all();
    }

    /**
     * all
     * 
     * Get all system settings.
     *
     * @return array
     */
    public function all(): array
    {
        return SystemSetting::query()
            ->pluck('value', 'key')
            ->all();
    }

    /**
     * exists
     * 
     * Check whether a system setting exists.
     *
     * @param string $key
     * @return bool
     */
    public function exists(string $key): bool
    {
        return SystemSetting::query()
            ->where('key', $key)
            ->exists();
    }

    /**
     * getBoolean
     * 
     * Get a boolean system setting.
     *
     * @param string $key
     * @return ?bool
     */
    public function getBoolean(string $key): ?bool
    {
        $value = $this->getValue($key);

        return match ($value) {
            'true' => true,
            'false' => false,
            default => null,
        };
    }

    /**
     * setValue
     * 
     * Set a system setting.
     *
     * @param string $key
     * @param string|int|float|bool $value
     * @param ?string $updatedBy
     * @return SystemSetting
     */
    public function setValue(
        string $key,
        string|int|float|bool $value,
        ?string $updatedBy = null,
    ): SystemSetting {
        $attributes = [
            'value' => $this->normalizeValue($value),
        ];

        if ($updatedBy !== null) {
            $attributes['updated_by'] = $updatedBy;
        }

        return SystemSetting::query()->updateOrCreate(
            ['key' => $key],
            $attributes,
        );
    }

    /**
     * setValues
     * 
     * Set multiple system settings.
     *
     * @param array $settings
     * @param ?string $updatedBy
     * @return void
     */
    public function setValues(
        array $settings,
        ?string $updatedBy = null,
    ): void {
        DB::transaction(function () use ($settings, $updatedBy): void {
            foreach ($settings as $key => $value) {
                $this->setValue($key, $value, $updatedBy);
            }
        });
    }

    /**
     * setBoolean
     * 
     * Set a boolean system setting.
     *
     * @param string $key
     * @param bool $value
     * @param ?string $updatedBy
     * @return SystemSetting
     */
    public function setBoolean(
        string $key,
        bool $value,
        ?string $updatedBy = null,
    ): SystemSetting {
        return $this->setValue($key, $value, $updatedBy);
    }

    /**
     * getDefaultTheme
     * 
     * Get the default system theme.
     *
     * @return string
     */
    public function getDefaultTheme(): string
    {
        return $this->getRequiredValue('default_theme');
    }

    /**
     * Set the default system theme.
     */
    public function setDefaultTheme(
        string $theme,
        ?string $updatedBy = null,
    ): SystemSetting {
        $exists = app(SystemThemeService::class)
            ->isActive($theme);

        if (!$exists) {
            throw new InvalidArgumentException(
                "System theme [{$theme}] does not exist or is inactive.",
            );
        }

        return $this->setValue('default_theme', $theme, $updatedBy);
    }

    /**
     * getDefaultThemeMode
     * 
     * Get the default system theme mode.
     *
     * @return string
     */
    public function getDefaultThemeMode(): string
    {
        return $this->getRequiredValue('default_theme_mode');
    }

    /**
     * setDefaultThemeMode
     * 
     * Set the default system theme mode.
     *
     * @param string $mode
     * @param ?string $updatedBy
     * @return SystemSetting
     */
    public function setDefaultThemeMode(
        string $mode,
        ?string $updatedBy = null,
    ): SystemSetting {
        if (!in_array($mode, ['system', 'light', 'dark'], true)) {
            throw new InvalidArgumentException(
                "Invalid system theme mode [{$mode}].",
            );
        }

        return $this->setValue('default_theme_mode', $mode, $updatedBy);
    }

    /**
     * getThemeSettings
     * 
     * Get theme settings for the frontend.
     *
     * @return array
     */
    public function getThemeSettings(): array
    {
        return [
            'default_theme' => $this->getDefaultTheme(),
            'default_theme_mode' => $this->getDefaultThemeMode(),
        ];
    }

    /**
     * delete
     * 
     * Delete a system setting.
     *
     * @param string $key
     * @return bool
     */
    public function delete(string $key): bool
    {
        return SystemSetting::query()
            ->where('key', $key)
            ->delete() > 0;
    }

    /**
     * normalizeValue
     * 
     * Normalize a setting value for database storage.
     *
     * @param string|int|float|bool $value
     * @return string
     */
    private function normalizeValue(
        string|int|float|bool $value,
    ): string {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }
}
