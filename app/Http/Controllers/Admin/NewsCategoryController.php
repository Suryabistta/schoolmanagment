<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Concerns\SchoolRules;
use App\Models\NewsCategory;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsCategoryController extends Controller
{
    use SchoolRules;

    public function __construct(private ContentService $content) {}

    public function index(): View
    {
        $this->authorize('viewAny', NewsCategory::class);

        return view('admin.news.categories', ['categories' => NewsCategory::withCount('articles')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', NewsCategory::class);
        $data = $request->validate(['name' => ['required', 'string', 'max:100', $this->uniqueInSchool('news_categories', 'name')]]);

        $this->content->save(new NewsCategory, $data);

        return back()->with('success', 'Category added.');
    }

    public function update(Request $request, NewsCategory $category): RedirectResponse
    {
        $this->authorize('update', $category);
        $data = $request->validate(['name' => ['required', 'string', 'max:100', $this->uniqueInSchool('news_categories', 'name', $category->id)]]);

        $this->content->save($category, $data);

        return back()->with('success', 'Category renamed.');
    }

    public function destroy(NewsCategory $category): RedirectResponse
    {
        $this->authorize('delete', $category);
        $this->content->delete($category); // articles keep existing, uncategorised (FK nullOnDelete)

        return back()->with('success', 'Category deleted. Its articles are now uncategorised.');
    }
}
