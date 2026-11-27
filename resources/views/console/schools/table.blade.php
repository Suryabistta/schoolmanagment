@if ($schools->isEmpty())
    <div class="panel mt-4 px-6 py-12 text-center">
        <p class="font-medium text-ink">{{ __('No schools found') }}</p>
        <a href="{{ route('console.schools.create') }}" class="mt-2 inline-block text-sm text-link hover:underline">{{ __('Add the first school') }}</a>
    </div>
@else
    <x-admin.table class="mt-4">
        <x-slot:head>
            <tr><th class="px-4 py-3 font-medium">{{ __('School') }}</th><th class="px-4 py-3 font-medium">{{ __('Address') }}</th><th class="px-4 py-3 font-medium">{{ __('Plan') }}</th><th class="px-4 py-3 font-medium">{{ __('Status') }}</th></tr>
        </x-slot:head>
        @foreach ($schools as $school)
            <tr class="hover:bg-surface">
                <td class="px-4 py-3"><a href="{{ route('console.schools.show', $school) }}" class="font-medium text-ink hover:text-brand">{{ $school->name }}</a></td>
                <td class="px-4 py-3 break-all text-muted">{{ $school->canonicalHost() }}</td>
                <td class="px-4 py-3">{{ $school->plan?->name ?? __('None') }}</td>
                <td class="px-4 py-3">@include('console.schools.status', ['status' => $school->status])</td>
            </tr>
        @endforeach
    </x-admin.table>
@endif
