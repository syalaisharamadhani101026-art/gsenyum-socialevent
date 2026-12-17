<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PlannedModuleController extends Controller
{
    public function __invoke(string $module): View|RedirectResponse
    {
        if (isset(AdminNavigation::ACTIVE_ROUTES[$module])) {
            return to_route(AdminNavigation::ACTIVE_ROUTES[$module]);
        }
        $groups = AdminNavigation::groups();
        foreach ($groups as $group => $modules) {
            if (isset($modules[$module])) {
                return view('admin.planned', ['groups' => $groups, 'module' => $module, 'item' => $modules[$module], 'group' => $group]);
            }
        }

        abort(404);
    }
}
