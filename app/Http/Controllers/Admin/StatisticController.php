<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StatisticRequest;
use App\Models\Statistic;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatisticController extends Controller
{
    public function __construct(private ContentService $content) {}

    public function create(): View
    {
        $this->authorize('create', Statistic::class);

        return view('admin.homepage.statistic-form', ['statistic' => new Statistic(['is_active' => true])]);
    }

    public function store(StatisticRequest $request): RedirectResponse
    {
        $this->authorize('create', Statistic::class);

        $this->content->save(new Statistic, [
            ...$request->validated(),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) Statistic::max('sort_order') + 1,
        ]);

        return redirect()->route('admin.homepage.index')->with('success', 'Statistic added.');
    }

    public function edit(Statistic $statistic): View
    {
        $this->authorize('update', $statistic);

        return view('admin.homepage.statistic-form', ['statistic' => $statistic]);
    }

    public function update(StatisticRequest $request, Statistic $statistic): RedirectResponse
    {
        $this->authorize('update', $statistic);
        $this->content->save($statistic, [...$request->validated(), 'is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.homepage.index')->with('success', 'Statistic saved.');
    }

    public function move(Request $request, Statistic $statistic): RedirectResponse
    {
        $this->authorize('update', $statistic);
        $this->content->move($statistic, $request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back();
    }

    public function destroy(Statistic $statistic): RedirectResponse
    {
        $this->authorize('delete', $statistic);
        $this->content->delete($statistic);

        return redirect()->route('admin.homepage.index')->with('success', 'Statistic deleted.');
    }
}
