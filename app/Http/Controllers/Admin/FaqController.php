<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FaqRequest;
use App\Models\Faq;
use App\Services\ContentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function __construct(private ContentService $content) {}

    public function index(): View
    {
        $this->authorize('viewAny', Faq::class);

        return view('admin.faqs.index', ['faqs' => Faq::where('group', 'admission')->orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        $this->authorize('create', Faq::class);

        return view('admin.faqs.form', ['faq' => new Faq(['is_active' => true])]);
    }

    public function store(FaqRequest $request): RedirectResponse
    {
        $this->authorize('create', Faq::class);

        $this->content->save(new Faq, [
            ...$request->validated(),
            'is_active' => $request->boolean('is_active'),
            'group' => 'admission',
            'sort_order' => (int) Faq::where('group', 'admission')->max('sort_order') + 1,
        ]);

        return redirect()->route('admin.faqs.index')->with('success', 'Question added.');
    }

    public function edit(Faq $faq): View
    {
        $this->authorize('update', $faq);

        return view('admin.faqs.form', ['faq' => $faq]);
    }

    public function update(FaqRequest $request, Faq $faq): RedirectResponse
    {
        $this->authorize('update', $faq);
        $this->content->save($faq, [...$request->validated(), 'is_active' => $request->boolean('is_active')]);

        return redirect()->route('admin.faqs.index')->with('success', 'Question saved.');
    }

    public function move(Request $request, Faq $faq): RedirectResponse
    {
        $this->authorize('update', $faq);
        $this->content->move($faq, $request->validate(['direction' => ['required', 'in:up,down']])['direction'], fn ($q) => $q->where('group', $faq->group));

        return back();
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $this->authorize('delete', $faq);
        $this->content->delete($faq);

        return redirect()->route('admin.faqs.index')->with('success', 'Question deleted.');
    }
}
