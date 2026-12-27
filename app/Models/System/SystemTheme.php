<?php
// app/Models/System/SystemTheme.php

declare(strict_types=1);

namespace App\Models\System;

use Illuminate\Database\Eloquent\Model;

/**
 * SystemTheme
 */
final class SystemTheme extends Model
{
    protected $table = 'system_themes';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'name',
        'description',
        'is_active', 
    ];

    /**
     * casts
     *
     * @return array
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean', 
        ]; 
    }
}
