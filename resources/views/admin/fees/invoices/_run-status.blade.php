{{-- One-line status of an invoice generation run. Expects $run. --}}
@switch($run->status)
    @case(\App\Models\Fees\FeeInvoiceRun::COMPLETED)
        <span class="font-medium text-emerald-700">{{ __('Done') }}</span>: {{ __(':created created, :updated updated, :skipped skipped', ['created' => number_format($run->created_count), 'updated' => number_format($run->updated_count), 'skipped' => number_format($run->skipped_count)]) }}
        @break
    @case(\App\Models\Fees\FeeInvoiceRun::FAILED)
        {!! __(':status after :processed of :total students', ['status' => '<span class="font-medium text-rose-700">'.e(__('Stopped')).'</span>', 'processed' => e(number_format($run->processed)), 'total' => e(number_format($run->total))]) !!}
        @break
    @case(\App\Models\Fees\FeeInvoiceRun::RUNNING)
        <span class="font-medium text-amber-700">{{ __('Generating…') }}</span> {{ __(':processed of :total', ['processed' => number_format($run->processed), 'total' => number_format($run->total)]) }}
        @break
    @default
        <span class="font-medium text-amber-700">{{ __('Waiting to start') }}</span> ({{ trans_choice(':count student|:count students', $run->total, ['count' => number_format($run->total)]) }})
@endswitch
