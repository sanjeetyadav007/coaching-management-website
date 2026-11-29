<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;

/**
 * Filters the sidebar menu by the signed-in user's Spatie permissions.
 * Phase 2: enforcement is server-side (route middleware + policies); the
 * sidebar only reflects it — a hidden item is never the only protection.
 * Items without a `permission` key are visible to any signed-in user.
 */
class MenuService
{
    public static function items(): array
    {
        $menu = config('schoolos.menu', []);

        return array_values(array_filter(array_map(function (array $item) {
            if (! self::canSee($item)) {
                return null;
            }
            if (! empty($item['children'])) {
                $item['children'] = array_values(array_filter(array_map(function (array $child) {
                    return self::canSee($child) ? $child : null;
                }, $item['children'])));
                if (empty($item['children']) && empty($item['route'])) {
                    return null;
                }
            }

            return $item;
        }, $menu)));
    }

    public static function canSee(array $item): bool
    {
        $permission = $item['permission'] ?? null;
        if ($permission === null || $permission === '') {
            return true;
        }

        $user = Auth::user();
        if ($user === null) {
            return false;
        }

        try {
            return (bool) $user->can($permission);
        } catch (\Throwable) {
            return false;
        }
    }

    /** Resolve a menu item to a URL; falls back to '#' only if the route is missing. */
    public static function url(array $item): string
    {
        if (empty($item['route'])) {
            return '#';
        }
        try {
            return route($item['route'], $item['route_params'] ?? []);
        } catch (\Throwable) {
            return '#';
        }
    }

    public static function isActive(array $item): bool
    {
        if (empty($item['route'])) {
            $active = false;
        } else {
            try {
                if (request()->routeIs($item['route'])) {
                    return true;
                }
                if (! empty($item['route_params']['module'] ?? null)
                    && request()->routeIs('placeholder.show')
                    && (string) request()->route('module') === (string) $item['route_params']['module']) {
                    return true;
                }
            } catch (\Throwable) {
                return false;
            }
            $active = false;
        }

        foreach ($item['children'] ?? [] as $child) {
            if (self::isActive($child)) {
                return true;
            }
        }

        return $active;
    }
}
