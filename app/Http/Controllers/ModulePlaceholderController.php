<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ModulePlaceholderController extends Controller
{
    /**
     * Display a placeholder page for modules not yet built.
     */
    public function __invoke(string $module): View
    {
        $modules = config('modules', []);

        abort_unless(array_key_exists($module, $modules), 404);

        return view('modules.placeholder', [
            'moduleKey' => $module,
            'moduleLabel' => __($modules[$module]),
        ]);
    }
}
