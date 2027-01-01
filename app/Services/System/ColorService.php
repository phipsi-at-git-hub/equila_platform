<?php
// app/Services/System/ColorService.php

declare(strict_types=1);

namespace App\Services\System;

use Illuminate\Validation\ValidationException;

/**
 * ColorService
 *
 * Centralized validation and normalization of color specifications
 *
 * Supported color sources:
 * - theme: A semantic key from te theme palette. 
 * - individual: A specific HEX color value.
 *
 * Theme colors are resolved exclusively on the frontend, 
 * based on the active theme. 
 */
final class ColorService
{
    /**
     * Supported semantic keys for theme palettes.
     */
    private const THEME_COLOR_KEYS = [
        'ocean',
        'leaf',
        'coral',
        'amber',
        'violet',
        'rose',
        'lagoon',
        'lime',
        'plum',
        'slate',
    ];

    /**
     * Supported colors origin.
     */
    private const COLOR_ORIGINS = [
        'theme',
        'individual',
    ];

    /**
     * normalize
     * 
     * Validates and normalizes a color definition.
     * 
     * When colors are optional, both values may be null.
     * Otherwise, a valid color origin and value are required.
     *
     * @param ?string $colorOrigin
     * @param ?string $colorValue
     * @param bool $required
     * @return array
     */
    public function normalize(
        ?string $colorOrigin,
        ?string $colorValue,
        bool $required = true,
    ): array {
        if ($colorOrigin === null && $colorValue === null) {
            if ($required) {
                throw ValidationException::withMessages([
                    'color_origin' => 'A color definition is required.',
                ]);
            }

            return [
                'color_origin' => null,
                'color_value' => null,
            ];
        }

        if ($colorOrigin === null || $colorValue === null) {
            throw ValidationException::withMessages([
                'color_value' => 'Both color fields must be provided.',
            ]);
        }

        $colorOrigin = strtolower(trim($colorOrigin));
        $colorValue = trim($colorValue);

        $this->validateColorOrigin($colorOrigin);

        if ($colorOrigin === 'theme') {
            $colorValue = strtolower($colorValue);
            $this->validateThemeColor($colorValue);
        }

        if ($colorOrigin === 'individual') {
            $colorValue = strtoupper($colorValue);
            $this->validateIndividualColor($colorValue);
        }

        return [
            'color_origin' => $colorOrigin,
            'color_value' => $colorValue,
        ];
    }

    /**
     * validateColorOrigin
     * 
     * Validates the color origin.
     *
     * @throws ValidationException
     *
     * @param string $colorOrigin
     * @return void
     */
    private function validateColorOrigin(string $colorOrigin): void
    {
        if (! in_array($colorOrigin, self::COLOR_ORIGINS, true)) {
            throw ValidationException::withMessages([
                'color_origin' => 'The selected color origin is invalid.',
            ]);
        }
    }

    /**
     * validateThemeColor
     * 
     * Validates a semantic theme color key.
     *
     * @throws ValidationException
     *
     * @param string $colorValue
     * @return void
     */
    private function validateThemeColor(string $colorValue): void
    {
        if (! in_array($colorValue, self::THEME_COLOR_KEYS, true)) {
            throw ValidationException::withMessages([
                'color_value' => 'The selected theme color is invalid.',
            ]);
        }
    }

    /**
     * validateIndividualColor
     * 
     * Validates an individual HEX color value
     *
     * Supports six-digit HEX value in the format #RRGGBB.
     *
     * @throws ValidationException
     *
     * @param string $colorValue
     * @return void
     */
    private function validateIndividualColor(string $colorValue): void
    {
        if (! preg_match('/^#[0-9A-F]{6}$/', $colorValue)) {
            throw ValidationException::withMessages([
                'color_value' => 'The individual color must be a valid HEX color in the format #RRGGBB.',
            ]);
        }
    }
}
