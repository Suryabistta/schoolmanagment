{{-- One-line status of an invoice generation run. Expects $run. --}}
@switch($run->status)
    @case(\App\Models\Fees\FeeInvoiceRun::COMPLETED)
        <span class="font-medium text-emerald-700">Done</span>: {{ number_format($run->created_count) }} created, {{ number_format($run->updated_count) }} updated, {{ number_format($run->skipped_count) }} skipped
        @break
    @case(\App\Models\Fees\FeeInvoiceRun::FAILED)
        <span class="font-medium text-rose-700">Stopped</span> after {{ number_format($run->processed) }} of {{ number_format($run->total) }} students
        @break
    @case(\App\Models\Fees\FeeInvoiceRun::RUNNING)
        <span class="font-medium text-amber-700">Generating…</span> {{ number_format($run->processed) }} of {{ number_format($run->total) }}
        @break
    @default
        <span class="font-medium text-amber-700">Waiting to start</span> ({{ number_format($run->total) }} students)
@endswitch
