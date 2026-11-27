{{-- Recent whole-school exports, shared by Settings → Data export and the console's school page.
     $downloadUrls holds fresh signed links for the exports the viewer asked for and may download. --}}
@if ($exports->isEmpty())
    <p class="card px-5 py-6 text-sm text-muted">{{ __('No exports yet.') }}</p>
@else
    <x-admin.table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3 font-medium">{{ __('Asked for') }}</th>
                <th class="px-4 py-3 font-medium">{{ __('By') }}</th>
                <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                <th class="px-4 py-3 text-right font-medium">{{ __('Size') }}</th>
                <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Download') }}</span></th>
            </tr>
        </x-slot:head>
        @foreach ($exports as $export)
            <tr class="align-top">
                <td class="px-4 py-3 whitespace-nowrap">
                    {{ \App\Support\NepaliDate::format($export->created_at, withTime: true) }}
                    @if ($export->reason === \App\Models\DataExport::REASON_CLOSURE)<span class="block text-xs text-muted">{{ __('Final export when the school was closed') }}</span>@endif
                </td>
                <td class="px-4 py-3">{{ $export->requester?->name ?? __('removed user') }}</td>
                <td class="px-4 py-3">
                    @php($tone = match ($export->status) { 'ready' => 'badge-success', 'failed' => 'badge-danger', 'expired' => 'badge-neutral', default => 'badge-warning' })
                    <span class="badge {{ $tone }}">{{ $export->statusLabel() }}</span>
                    @if ($export->isReady() && $export->expires_at)
                        <span class="mt-1 block text-xs text-muted">{{ __('Deleted on :date', ['date' => \App\Support\NepaliDate::format($export->expires_at)]) }}</span>
                    @elseif ($export->isInProgress())
                        <span class="mt-1 block text-xs text-muted">{{ __('This page refreshes by itself.') }}</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-right tabular-nums whitespace-nowrap">{{ $export->size ? \Illuminate\Support\Number::fileSize($export->size, precision: 1) : '—' }}</td>
                <td class="px-4 py-3">
                    <div class="flex justify-end gap-3 whitespace-nowrap">
                        @if (isset($downloadUrls[$export->id]))
                            <a href="{{ $downloadUrls[$export->id] }}" class="link-action">{{ __('Download') }}</a>
                        @elseif ($export->isReady())
                            <span class="text-xs text-muted">{{ __('Only :name can download it', ['name' => $export->requester?->name ?? __('the person who asked')]) }}</span>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-admin.table>
@endif
