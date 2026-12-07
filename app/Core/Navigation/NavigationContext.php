<?php
// app/Core/Navigation/NavigationContext.php

declare(strict_types=1);

namespace App\Core\Navigation;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class NavigationContext
{
    public function share(Request $request): array
    {
        $route = $request->route();

        $stable = $route?->parameter('stable')
            ?? $route?->parameter('stable_id');

        $club = $route?->parameter('club')
            ?? $route?->parameter('club_id');

        if ($stable !== null) {
            return [
                'scopeId' => $this->resolveId($stable),
            ];
        }

        if ($club !== null) {
            return [
                'scopeId' => $this->resolveId($club),
            ];
        }

        return [
            'scopeId' => null,
        ];
    }

    private function resolveId(mixed $value): ?string
    {
        if ($value instanceof Model) {
            return (string) $value->getRouteKey();
        }

        return is_scalar($value)
            ? (string) $value
            : null;
    }
}
