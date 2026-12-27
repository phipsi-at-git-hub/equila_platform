<?php
// app/Services/System/SystemThemeService.php

declare(strict_types=1);

namespace App\Services\System;

use App\Models\System\SystemTheme;
use App\Services\System\SystemSettingService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use LogicException;

/**
 * SystemThemeService
 */
final class SystemThemeService
{
    /**
     * all
     * 
     * Get all system themes.
     *
     * @return Collection
     */
    public function all(): Collection
    {
        return SystemTheme::query()->get();
    }

    /**
     * active
     * 
     * Get all active system themes.
     *
     * @return Collection
     */
    public function active(): Collection
    {
        return SystemTheme::query()
            ->where('is_active', true)
            ->get();
    }

    /**
     * getForFrontend
     * 
     * Get system themes for Inertia.
     *
     * @return array
     */
    public function getForFrontend(): array
    {
        return SystemTheme::query()
            ->get(['name', 'description', 'is_active'])
            ->toArray();
    }

    /**
     * findByName
     * 
     * Find a system theme by name.
     *
     * @param string $name
     * @return ?SystemTheme
     */
    public function findByName(string $name): ?SystemTheme
    {
        return SystemTheme::query()
            ->where('name', $name)
            ->first();
    }

    /**
     * findActiveByName
     * 
     * Find an active system theme by name.
     *
     * @param string $name
     * @return ?SystemTheme
     */
    public function findActiveByName(string $name): ?SystemTheme
    {
        return SystemTheme::query()
            ->where('name', $name)
            ->where('is_active', true)
            ->first();
    }

    /**
     * exists
     * 
     * Check whether a system theme exists.
     *
     * @param string $name
     * @return bool
     */
    public function exists(string $name): bool
    {
        return SystemTheme::query()
            ->where('name', $name)
            ->exists();
    }

    /**
     * isActive
     * 
     * Check whether a system theme is active.
     *
     * @param string $name
     * @return bool
     */
    public function isActive(string $name): bool
    {
        return SystemTheme::query()
            ->where('name', $name)
            ->where('is_active', true)
            ->exists();
    }

    /**
     * create
     * 
     * Create a system theme.
     *
     * @param array $attributes
     * @return SystemTheme
     */
    public function create(array $attributes): SystemTheme
    {
        return SystemTheme::query()->create([
            'id' => (string) Str::uuid(),
            'name' => $attributes['name'],
            'description' => $attributes['description'],
            'is_active' => $attributes['is_active'] ?? true,
        ]);
    }

    /**
     * update
     * 
     * Update a system theme.
     *
     * @param SystemTheme $theme
     * @param array $attributes
     * @return SystemTheme
     */
    public function update(
        SystemTheme $theme,
        array $attributes,
    ): SystemTheme {
        $theme->update(array_intersect_key(
            $attributes,
            array_flip([
                'name',
                'description',
                'is_active',
            ]),
        ));

        return $theme->refresh();
    }

    /**
     * activate
     * 
     * Activate a system theme.
     *
     * @param SystemTheme $theme
     * @return SystemTheme
     */
    public function activate(SystemTheme $theme): SystemTheme
    {
        $theme->update(['is_active' => true]);

        return $theme->refresh();
    }

    /**
     * deactivate
     * 
     * Deactivate a system theme.
     *
     * @param SystemTheme $theme
     * @return SystemTheme
     */
    public function deactivate(SystemTheme $theme): SystemTheme
    {
        if (app(SystemSettingService::class)->getDefaultTheme() === $theme->name) {
            throw new LogicException(
                'The default system theme cannot be deactivated.',
            );
        }

        $theme->update(['is_active' => false]);

        return $theme->refresh();
    }

    /**
     * delete
     * 
     * Delete a system theme.
     *
     * @param SystemTheme $theme
     * @return void
     */
    public function delete(SystemTheme $theme): void
    {
        if (app(SystemSettingService::class)->getDefaultTheme() === $theme->name) {
            throw new LogicException(
                'The default system theme cannot be deleted.',
            );
        }

        $theme->delete();
    }
}
