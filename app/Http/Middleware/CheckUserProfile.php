<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckUserProfile
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        config(['adminlte.menu' => config('adminlte.menu')]);

        $userAccess = auth()->user();

        // If Super Admin, load all menus directly
        if ($userAccess && $userAccess->Super_Admin) {
            config(['adminlte.menu' => config('adminlte.menu')]);
            return $next($request);
        }

        // Otherwise, filter menus based on access level
        $availableMenus = config('adminlte.menu');
        $menus = [];
        $adminSettings = [];

        foreach ($availableMenus as $menu) {
            // Default menu — accessible by everyone
            if (!isset($menu["id"])) {
                $menus[] = $menu;
                continue;
            }

            // Menu without submenu — check access
            if (!isset($menu["submenu"]) && !empty($userAccess[$menu["id"]]) && $userAccess[$menu["id"]] > 0) {
                $menus[] = $menu;
                continue;
            }

            // Menu with submenu — check each sub item
            if (isset($menu["submenu"])) {
                $mainMenu = $menu;
                $mainMenu["submenu"] = [];

                foreach ($menu["submenu"] as $subMenu) {
                    if (!empty($userAccess[$subMenu["id"]]) && $userAccess[$subMenu["id"]] > 0) {
                        $mainMenu["submenu"][] = $subMenu;
                    }
                }

                if (count($mainMenu["submenu"]) > 0) {
                    $adminSettings[] = $mainMenu;
                }
            }
        }

        if (count($adminSettings) > 0) {
            $menus = array_merge($menus, $adminSettings);
        }

        config(['adminlte.menu' => $menus]);

        return $next($request);
    }
}
