<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\AuditLogger;
use App\Services\ModuleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SchoolModuleController extends Controller
{
    /** modules[key] = "plan" (follow the plan) | "on" | "off" */
    public function update(Request $request, School $school, ModuleManager $modules, AuditLogger $audit): RedirectResponse
    {
        $configurable = collect($modules->catalogue())
            ->reject(fn ($m) => ($m['core'] ?? false) || ($m['available'] ?? true) === false)
            ->keys();

        $data = $request->validate([
            'modules' => ['required', 'array'],
            'modules.*' => ['in:plan,on,off'],
        ]);

        $changes = collect($data['modules'])->only($configurable)->all();

        DB::transaction(function () use ($changes, $school, $modules, $request) {
            foreach ($changes as $key => $value) {
                $modules->override($school, $key, match ($value) {
                    'on' => true, 'off' => false, default => null
                }, $request->user()->id);
            }
        });

        $audit->log('school.modules_updated', $school, $changes);

        return redirect()->route('console.schools.show', $school)->with('success', 'Modules updated.');
    }
}
