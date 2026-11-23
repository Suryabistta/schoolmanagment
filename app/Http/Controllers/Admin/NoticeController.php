<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NoticeRequest;
use App\Models\Notice;
use App\Models\NoticeCategory;
use App\Services\ContentService;
use App\Support\ClassAudience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NoticeController extends Controller
{
    private const FILES = ['attachment' => ['folder' => 'notices', 'type' => 'file']];

    private const SORTABLE = ['title', 'published_at', 'expires_at'];

    public function __construct(private ContentService $content) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Notice::class);

        $search = mb_substr((string) $request->query('q'), 0, 100);
        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'published_at';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $notices = Notice::query()
            ->with('category:id,name')
            ->search($search)
            ->when($request->query('category'), fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->query('status'), fn ($q, $status) => match ($status) {
                'draft' => $q->where('status', PublishStatus::Draft),
                'scheduled' => $q->where('status', PublishStatus::Published)->where('published_at', '>', now()),
                'published' => $q->published()->current(),
                'expired' => $q->expired(),
                default => $q,
            })
            ->orderByDesc('is_pinned')->orderBy($sort, $dir)->orderByDesc('id')
            ->paginate(20)->withQueryString();

        return view('admin.notices.index', [
            'notices' => $notices,
            'categories' => NoticeCategory::orderBy('sort_order')->pluck('name', 'id'),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Notice::class);

        return $this->form(new Notice(['status' => PublishStatus::Draft]));
    }

    public function store(NoticeRequest $request): RedirectResponse
    {
        $this->authorize('create', Notice::class);
        $notice = $this->content->save(new Notice, $this->data($request), self::FILES);

        return redirect()->route('admin.notices.edit', $notice)->with('success', $notice->status === PublishStatus::Published ? 'Notice published.' : 'Draft saved.');
    }

    public function edit(Notice $notice): View
    {
        $this->authorize('update', $notice);

        return $this->form($notice);
    }

    public function update(NoticeRequest $request, Notice $notice): RedirectResponse
    {
        $this->authorize('update', $notice);
        $this->content->save($notice, $this->data($request), self::FILES, $request->boolean('remove_attachment') ? ['attachment'] : []);

        return redirect()->route('admin.notices.edit', $notice)->with('success', 'Notice saved.');
    }

    public function status(Request $request, Notice $notice): RedirectResponse
    {
        $this->authorize('update', $notice);
        $status = PublishStatus::from($request->validate(['status' => ['required', 'in:draft,published']])['status']);
        $this->content->setStatus($notice, $status);

        return back()->with('success', $status === PublishStatus::Published ? 'Notice published.' : 'Notice moved to drafts.');
    }

    public function destroy(Notice $notice): RedirectResponse
    {
        $this->authorize('delete', $notice);
        $this->content->delete($notice);

        return redirect()->route('admin.notices.index')->with('success', 'Notice deleted.');
    }

    private function form(Notice $notice): View
    {
        return view('admin.notices.form', [
            'notice' => $notice,
            'categories' => NoticeCategory::orderBy('sort_order')->pluck('name', 'id'),
            'audiences' => ClassAudience::options(),
            'audience' => ClassAudience::valueFor($notice->school_class_id, $notice->section_id),
        ]);
    }

    private function data(NoticeRequest $request): array
    {
        $data = $request->safe()->except(['remove_attachment', 'audience']);
        [$class, $section] = ClassAudience::resolve($request->validated('audience'));
        [$data['school_class_id'], $data['section_id']] = [$class?->id, $section?->id];
        $data['is_pinned'] = $request->boolean('is_pinned');
        $data['slug'] = ($data['slug'] ?? null) ?: null;

        if ($data['status'] === PublishStatus::Published->value && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }
}
