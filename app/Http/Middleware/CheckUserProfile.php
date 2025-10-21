<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckUserProfile
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        config(['adminlte.menu' => config('adminlte.menu')]);
        return $next($request);
        $userAccess = auth()->user();
        if ($userAccess["Super_Admin"]) {
            config(['adminlte.menu' => config('adminlte.menu')]);
            return $next($request);
        }

        $availableMenus = config('adminlte.menu');
        $menus = [];
        $adminSettings = [];

        foreach ($availableMenus as $menu) {
            if (!isset($menu["id"])) { // if id on menu is not set, it's a default menu. All have access to it.
                $menus[] = $menu;
                continue;
            }
            if (
                !isset($menu["submenu"]) // Check if not a sub menu
                && $userAccess[$menu["id"]] > 0 // Check if has access atleast view (1)
            ) {
                $menus[] = $menu;
                continue;
            }

            if (isset($menu["submenu"])) {
                $mainMenu = $menu;
                $mainMenu["submenu"] = []; // reset the submenu
                foreach ($menu["submenu"] as $subMenu) {
                    if ($userAccess[$subMenu["id"]] > 0) {
                        $mainMenu["submenu"][] = $subMenu; // add to submenu
                    }
                }
                if (count($mainMenu["submenu"]) > 0) { // Don't show if submenu has no value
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
