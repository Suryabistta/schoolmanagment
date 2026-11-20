<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AchievementCategory;
use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AchievementRequest;
use App\Models\Achievement;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AchievementController extends Controller
{
    private const FILES = ['image' => ['folder' => 'achievements']];

    public function __construct(private ContentService $content) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Achievement::class);
        $search = mb_substr((string) $request->query('q'), 0, 100);
        $category = AchievementCategory::tryFrom((string) $request->query('category'));

        return view('admin.achievements.index', [
            'achievements' => Achievement::query()
                ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
                ->when($category, fn ($q) => $q->where('category', $category))
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', PublishStatus::tryFrom($s) ?? PublishStatus::Draft))
                ->ordered()
                ->paginate(30)->withQueryString(),
            'search' => $search,
            'category' => $category,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Achievement::class);

        return view('admin.achievements.form', ['achievement' => new Achievement(['status' => PublishStatus::Draft, 'category' => AchievementCategory::Academic])]);
    }

    public function store(AchievementRequest $request): RedirectResponse
    {
        $this->authorize('create', Achievement::class);
        $achievement = new Achievement(['sort_order' => (Achievement::max('sort_order') ?? -1) + 1]);
        $this->content->save($achievement, $this->data($request), self::FILES);

        return redirect()->route('admin.achievements.edit', $achievement)->with('success', 'Achievement saved.');
    }

    public function edit(Achievement $achievement): View
    {
        $this->authorize('update', $achievement);

        return view('admin.achievements.form', ['achievement' => $achievement]);
    }

    public function update(AchievementRequest $request, Achievement $achievement): RedirectResponse
    {
        $this->authorize('update', $achievement);
        $this->content->save($achievement, $this->data($request), self::FILES, $request->boolean('remove_image') ? ['image'] : []);

        return redirect()->route('admin.achievements.edit', $achievement)->with('success', 'Achievement saved.');
    }

    public function status(Request $request, Achievement $achievement): RedirectResponse
    {
        $this->authorize('update', $achievement);
        $status = PublishStatus::from($request->validate(['status' => ['required', 'in:draft,published']])['status']);
        $this->content->setStatus($achievement, $status);

        return back()->with('success', $status === PublishStatus::Published ? 'Achievement published.' : 'Achievement moved to drafts.');
    }

    public function move(Request $request, Achievement $achievement): RedirectResponse
    {
        $this->authorize('update', $achievement);
        $this->content->move($achievement, $request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back();
    }

    public function destroy(Achievement $achievement): RedirectResponse
    {
        $this->authorize('delete', $achievement);
        $this->content->delete($achievement);

        return redirect()->route('admin.achievements.index')->with('success', 'Achievement deleted.');
    }

    private function data(AchievementRequest $request): array
    {
        $data = $request->safe()->except('remove_image');
        $data['is_highlighted'] = $request->boolean('is_highlighted');

        return $data;
    }
}
