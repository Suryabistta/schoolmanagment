<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NewsArticleRequest;
use App\Models\NewsArticle;
use App\Models\NewsCategory;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsController extends Controller
{
    private const FILES = ['featured_image' => ['folder' => 'news']];

    private const SORTABLE = ['title', 'published_at', 'updated_at'];

    public function __construct(private ContentService $content) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', NewsArticle::class);

        $search = mb_substr((string) $request->query('q'), 0, 100);
        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'published_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $articles = NewsArticle::query()
            ->with('category:id,name')
            ->search($search)
            ->when($request->query('category'), fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->query('status'), fn ($q, $status) => match ($status) {
                'draft' => $q->where('status', PublishStatus::Draft),
                'scheduled' => $q->where('status', PublishStatus::Published)->where('published_at', '>', now()),
                'published' => $q->published(),
                default => $q,
            })
            ->orderBy($sort, $dir)->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('admin.news.index', [
            'articles' => $articles,
            'categories' => NewsCategory::orderBy('name')->pluck('name', 'id'),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', NewsArticle::class);

        return $this->form(new NewsArticle(['status' => PublishStatus::Draft]));
    }

    public function store(NewsArticleRequest $request): RedirectResponse
    {
        $this->authorize('create', NewsArticle::class);

        $article = $this->content->save(new NewsArticle(['author_id' => $request->user()->id]), $this->data($request), self::FILES);

        return redirect()->route('admin.news.edit', $article)->with('success', $this->savedMessage($article));
    }

    public function edit(NewsArticle $news): View
    {
        $this->authorize('update', $news);

        return $this->form($news);
    }

    public function update(NewsArticleRequest $request, NewsArticle $news): RedirectResponse
    {
        $this->authorize('update', $news);

        $this->content->save($news, $this->data($request), self::FILES, $request->boolean('remove_featured_image') ? ['featured_image'] : []);

        return redirect()->route('admin.news.edit', $news)->with('success', $this->savedMessage($news));
    }

    public function status(Request $request, NewsArticle $news): RedirectResponse
    {
        $this->authorize('update', $news);
        $status = PublishStatus::from($request->validate(['status' => ['required', 'in:draft,published']])['status']);

        $this->content->setStatus($news, $status);

        return back()->with('success', $status === PublishStatus::Published ? 'Article published.' : 'Article moved to drafts.');
    }

    public function destroy(NewsArticle $news): RedirectResponse
    {
        $this->authorize('delete', $news);
        $this->content->delete($news);

        return redirect()->route('admin.news.index')->with('success', 'Article deleted.');
    }

    /** Shows the article exactly as the public page would, even if it is a draft. */
    public function preview(NewsArticle $news): View
    {
        $this->authorize('view', $news);

        return view('site.news.show', ['article' => $news->load('category', 'author:id,name'), 'related' => collect(), 'preview' => true]);
    }

    private function form(NewsArticle $article): View
    {
        return view('admin.news.form', ['article' => $article, 'categories' => NewsCategory::orderBy('name')->pluck('name', 'id')]);
    }

    private function data(NewsArticleRequest $request): array
    {
        $data = $request->safe()->except('remove_featured_image');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['slug'] = $data['slug'] ?? null ?: null;

        if ($data['status'] === PublishStatus::Published->value && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }

    private function savedMessage(NewsArticle $article): string
    {
        return match (true) {
            $article->status === PublishStatus::Draft => 'Draft saved.',
            $article->published_at?->isFuture() => __('Article scheduled for :date.', ['date' => $article->published_at->format('j M Y, g:i A')]),
            default => 'Article published.',
        };
    }
}
