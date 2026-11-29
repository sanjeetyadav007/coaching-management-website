<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Filters the sidebar menu by the signed-in user's permissions.
 * Phase 1: no Spatie yet — a user is treated as admin (sees all) when they
 * have no permission-checking capability; once Gate abilities / a
 * hasPermission() method exist they are honoured. Items without a
 * `permission` key are always visible.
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
            return true;
        }

        if (method_exists($user, 'hasPermission')) {
            try {
                return (bool) $user->hasPermission($permission);
            } catch (\Throwable) {
                return true;
            }
        }

        if (method_exists($user, 'can')) {
            try {
                if (Gate::has($permission)) {
                    return (bool) $user->can($permission);
                }
            } catch (\Throwable) {
                return true;
            }
        }

        // Phase 1 fallback: no permission system wired yet — show everything.
        return true;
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
            return false;
        }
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

        foreach ($item['children'] ?? [] as $child) {
            if (self::isActive($child)) {
                return true;
            }
        }

        return false;
    }
}
