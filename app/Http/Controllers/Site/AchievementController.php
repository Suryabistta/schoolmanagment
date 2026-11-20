<?php

namespace App\Http\Controllers\Site;

use App\Enums\AchievementCategory;
use App\Http\Controllers\Controller;
use App\Models\Achievement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AchievementController extends Controller
{
    public function __invoke(Request $request): View
    {
        $category = AchievementCategory::tryFrom((string) $request->query('category'));

        return view('site.achievements', [
            'achievements' => Achievement::published()
                ->when($category, fn ($q) => $q->where('category', $category))
                ->ordered()
                ->paginate(12)
                ->withQueryString(),
            'categories' => Achievement::published()->distinct()->pluck('category'),
            'activeCategory' => $category,
        ]);
    }
}
