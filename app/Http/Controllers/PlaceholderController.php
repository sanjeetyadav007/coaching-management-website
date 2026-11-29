<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;

class PlaceholderController extends Controller
{
    /**
     * Honest placeholder for Phase 2+ modules: states the module name and
     * the phase it ships in. Never a fake module UI.
     */
    public function show(string $module)
    {
        $menu = collect(config('schoolos.menu', []));

        $found = null;
        foreach ($menu as $item) {
            if (($item['route_params']['module'] ?? null) === $module) {
                $found = $item;
                break;
            }
            foreach ($item['children'] ?? [] as $child) {
                if (($child['route_params']['module'] ?? null) === $module) {
                    $found = $child;
                    break 2;
                }
            }
        }

        return view('placeholder.show', [
            'module' => $module,
            'moduleLabel' => $found['label'] ?? Str::headline($module),
            'phase' => $found['phase'] ?? 2,
        ]);
    }
}
