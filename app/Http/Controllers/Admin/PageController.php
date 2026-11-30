<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageType;
use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PageRequest;
use App\Models\Page;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    /** Pages the public site links to by slug: they can be edited but not deleted, re-typed or re-addressed. */
    public const CORE = [Page::INTRODUCTION, Page::PRINCIPAL_MESSAGE, Page::PRIVACY_POLICY];

    private const FILES = ['image' => ['folder' => 'pages']];

    public function __construct(private ContentService $content) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Page::class);

        $search = mb_substr((string) $request->query('q'), 0, 100);
        $type = PageType::tryFrom((string) $request->query('type'));

        $pages = Page::query()
            ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', PublishStatus::tryFrom($s) ?? PublishStatus::Draft))
            ->orderBy('type')->orderBy('sort_order')->orderBy('id')
            ->get()
            ->groupBy(fn (Page $p) => $p->type->value);

        return view('admin.pages.index', ['groups' => $pages, 'search' => $search, 'type' => $type]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Page::class);

        return view('admin.pages.form', ['page' => new Page([
            'type' => PageType::tryFrom((string) $request->query('type')) ?? PageType::About,
            'status' => PublishStatus::Draft,
        ])]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $this->authorize('create', Page::class);

        $data = $this->data($request, new Page);
        $data['sort_order'] = (int) Page::where('type', $data['type'])->max('sort_order') + 1;
        $page = $this->content->save(new Page, $data, self::FILES);

        return redirect()->route('admin.pages.edit', $page)->with('success', $page->status === PublishStatus::Published ? 'Page published.' : 'Draft saved.');
    }

    public function edit(Page $page): View
    {
        $this->authorize('update', $page);

        return view('admin.pages.form', ['page' => $page]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $this->authorize('update', $page);

        $this->content->save($page, $this->data($request, $page), self::FILES, $request->boolean('remove_image') ? ['image'] : []);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Page saved.');
    }

    public function status(Request $request, Page $page): RedirectResponse
    {
        $this->authorize('update', $page);
        $status = PublishStatus::from($request->validate(['status' => ['required', 'in:draft,published']])['status']);
        $this->content->setStatus($page, $status);

        return back()->with('success', $status === PublishStatus::Published ? 'Page published.' : 'Page moved to drafts.');
    }

    public function move(Request $request, Page $page): RedirectResponse
    {
        $this->authorize('update', $page);
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];
        $this->content->move($page, $direction, fn ($q) => $q->where('type', $page->type));

        return back();
    }

    public function destroy(Page $page): RedirectResponse
    {
        $this->authorize('delete', $page);
        abort_if(self::isCore($page), 403, __('This page is used by the website and cannot be deleted. Move it to drafts instead.'));

        $this->content->delete($page);

        return redirect()->route('admin.pages.index')->with('success', 'Page deleted.');
    }

    public static function isCore(Page $page): bool
    {
        return $page->exists && in_array($page->getOriginal('slug'), self::CORE, true);
    }

    private function data(PageRequest $request, Page $page): array
    {
        $data = $request->safe()->except(['remove_image', 'data']);
        $data['slug'] = ($data['slug'] ?? null) ?: null;

        // Core pages keep their address and type, whatever the form sends.
        if (self::isCore($page)) {
            $data['slug'] = $page->getOriginal('slug');
            $data['type'] = $page->getOriginal('type');
        } elseif ($page->exists && $data['slug'] === null) {
            unset($data['slug']); // keep the existing address when the field is cleared
        }

        $isPrincipal = ($data['slug'] ?? $page->slug) === Page::PRINCIPAL_MESSAGE;
        $data['data'] = $isPrincipal ? array_filter($request->validated('data') ?? [], fn ($v) => filled($v)) : $page->data;

        return $data;
    }
}
