@if ($schools->isEmpty())
    <x-admin.empty :title="__('No schools found')" icon="building-office-2" :action="route('console.schools.create')" :action-label="__('Add the first school')" />
@else
    <x-admin.table>
        <x-slot:head>
            <tr>
                <th class="px-4 py-3 font-medium">{{ __('School') }}</th>
                <th class="px-4 py-3 font-medium">{{ __('Address') }}</th>
                <th class="px-4 py-3 font-medium">{{ __('Plan') }}</th>
                <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
            </tr>
        </x-slot:head>
        @foreach ($schools as $school)
            <tr>
                <td class="px-4 py-3"><a href="{{ route('console.schools.show', $school) }}" class="font-medium text-ink hover:text-brand">{{ $school->name }}</a></td>
                <td class="px-4 py-3 break-all text-muted">{{ $school->canonicalHost() }}</td>
                <td class="px-4 py-3">{{ $school->plan?->name ?? __('None') }}</td>
                <td class="px-4 py-3">@include('console.schools.status', ['status' => $school->status])</td>
            </tr>
        @endforeach
    </x-admin.table>
@endif
