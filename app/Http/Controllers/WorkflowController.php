<?php

namespace App\Http\Controllers;

use App\Services\Hie\EndpointCatalog;
use App\Services\Hie\VariableStore;

class WorkflowController extends Controller
{
    public function __construct(
        private EndpointCatalog $catalog,
        private VariableStore $variables,
    ) {}

    public function index()
    {
        $latest = DashboardController::latestRuns();

        $steps = collect($this->catalog->workflow())->map(function ($step) use ($latest) {
            $step['endpoints'] = collect($step['endpoints'])
                ->map(fn ($k) => $this->catalog->endpoint($k))
                ->filter()
                ->map(fn ($e) => $e + ['last' => $latest[$e['key']] ?? null])
                ->all();

            return $step;
        });

        return view('workflow', [
            'steps' => $steps,
            'scenarios' => $this->catalog->scenarios(),
            'variables' => $this->variables->all(),
        ]);
    }

    public function applyScenario(string $key)
    {
        $scenario = $this->catalog->scenarios()[$key] ?? abort(404);
        $this->variables->putMany($scenario['variables']);

        return redirect()->route('workflow')->with('status', "Scenario \"{$scenario['title']}\" applied: ".collect($scenario['variables'])->map(fn ($v, $k) => "$k = $v")->implode(', ').'.');
    }
}
