{{-- Recent whole-school exports, shared by Settings → Your school's data and the console's school page.
     $downloadUrls holds fresh signed links for the exports the viewer asked for and may download. --}}
@if ($exports->isEmpty())
    <p class="mt-5 text-sm text-muted">{{ __('No exports yet.') }}</p>
@else
    <div class="mt-5 overflow-x-auto table-stack relative">
        <table class="w-full min-w-[36rem] text-left text-sm">
            <thead class="text-xs text-muted">
                <tr>
                    <th class="py-2 pr-3 font-medium">{{ __('Asked for') }}</th>
                    <th class="py-2 pr-3 font-medium">{{ __('By') }}</th>
                    <th class="py-2 pr-3 font-medium">{{ __('Status') }}</th>
                    <th class="py-2 pr-3 text-right font-medium">{{ __('Size') }}</th>
                    <th class="py-2"><span class="sr-only">{{ __('Download') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($exports as $export)
                    <tr class="border-t border-line align-top">
                        <td class="py-3 pr-3 whitespace-nowrap">
                            {{ \App\Support\NepaliDate::format($export->created_at, withTime: true) }}
                            @if ($export->reason === \App\Models\DataExport::REASON_CLOSURE)<span class="block text-xs text-muted">{{ __('Final export when the school was closed') }}</span>@endif
                        </td>
                        <td class="py-3 pr-3">{{ $export->requester?->name ?? __('removed user') }}</td>
                        <td class="py-3 pr-3">
                            @php($badge = match ($export->status) { 'ready' => 'bg-emerald-50 text-emerald-800', 'failed' => 'bg-red-50 text-red-800', 'expired' => 'bg-slate-100 text-slate-600', default => 'bg-amber-50 text-amber-800' })
                            <span class="badge {{ $badge }}">{{ $export->statusLabel() }}</span>
                            @if ($export->isReady() && $export->expires_at)
                                <span class="block text-xs text-muted">{{ __('Deleted on :date', ['date' => \App\Support\NepaliDate::format($export->expires_at)]) }}</span>
                            @elseif ($export->isInProgress())
                                <span class="block text-xs text-muted">{{ __('This page refreshes by itself.') }}</span>
                            @endif
                        </td>
                        <td class="py-3 pr-3 text-right tabular-nums whitespace-nowrap">{{ $export->size ? \Illuminate\Support\Number::fileSize($export->size, precision: 1) : '—' }}</td>
                        <td class="py-3 text-right whitespace-nowrap">
                            @if (isset($downloadUrls[$export->id]))
                                <a href="{{ $downloadUrls[$export->id] }}" class="text-link hover:underline">{{ __('Download') }}</a>
                            @elseif ($export->isReady())
                                <span class="text-xs text-muted">{{ __('Only :name can download it', ['name' => $export->requester?->name ?? __('the person who asked')]) }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
