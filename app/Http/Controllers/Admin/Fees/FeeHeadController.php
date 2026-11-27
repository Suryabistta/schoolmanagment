<?php

namespace App\Http\Controllers\Admin\Fees;

use App\Enums\Fees\FeeFrequency;
use App\Http\Controllers\Controller;
use App\Models\Fees\FeeHead;
use App\Models\Fees\FeeInvoiceItem;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeeHeadController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): View
    {
        return view('admin.fees.heads.index', ['heads' => FeeHead::ordered()->get()]);
    }

    public function create(): View
    {
        return view('admin.fees.heads.form', ['head' => new FeeHead(['frequency' => FeeFrequency::Monthly, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $head = FeeHead::create($this->validated($request));
        $this->audit->log('fee.head.created', $head, ['name' => $head->name]);

        return redirect()->route('admin.fees.heads.index')->with('success', __('Fee head ":name" added.', ['name' => $head->name]));
    }

    public function edit(FeeHead $feeHead): View
    {
        return view('admin.fees.heads.form', ['head' => $feeHead]);
    }

    public function update(Request $request, FeeHead $feeHead): RedirectResponse
    {
        $feeHead->update($this->validated($request, $feeHead));
        $this->audit->log('fee.head.updated', $feeHead, array_keys($feeHead->getChanges()));

        return redirect()->route('admin.fees.heads.index')->with('success', 'Fee head saved.');
    }

    public function destroy(FeeHead $feeHead): RedirectResponse
    {
        if (FeeInvoiceItem::where('fee_head_id', $feeHead->id)->exists()) {
            return back()->with('error', 'This fee head is on invoices. Switch it off instead of deleting it.');
        }
        $feeHead->delete();
        $this->audit->log('fee.head.deleted', $feeHead, ['name' => $feeHead->name]);

        return redirect()->route('admin.fees.heads.index')->with('success', 'Fee head deleted.');
    }

    private function validated(Request $request, ?FeeHead $head = null): array
    {
        return [...$request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('fee_heads', 'name')->where('school_id', current_school()->id)->ignore($head?->id)],
            'frequency' => ['required', Rule::enum(FeeFrequency::class)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]), 'sort_order' => $request->integer('sort_order'), 'is_active' => $request->boolean('is_active')];
    }
}
