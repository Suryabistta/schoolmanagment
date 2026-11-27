@extends('layouts.admin')

@section('title', __('Users'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Users')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Users')" :description="__('Staff who can sign in to this admin panel.')">
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> {{ __('Add a user') }}</a>
    </x-admin.page-header>

    <x-admin.filters :search="$search" :placeholder="__('Search name, email or mobile')">
        <label for="filter-role" class="sr-only">{{ __('Role') }}</label>
        <select id="filter-role" name="role" class="form-select">
            <option value="">{{ __('Any role') }}</option>
            @foreach ($roles as $value => $label)
                <option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <label for="filter-status" class="sr-only">{{ __('Status') }}</label>
        <select id="filter-status" name="status" class="form-select">
            <option value="">{{ __('Any status') }}</option>
            <option value="active" @selected(request('status') === 'active')>{{ __('Active') }}</option>
            <option value="invited" @selected(request('status') === 'invited')>{{ __('Never signed in') }}</option>
            <option value="deactivated" @selected(request('status') === 'deactivated')>{{ __('Deactivated') }}</option>
        </select>
    </x-admin.filters>

    @if ($users->isEmpty())
        <x-admin.empty :title="__('No users match these filters')" icon="users" />
    @else
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">{{ __('Name') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Role') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Status') }}</th>
                    <th class="px-4 py-3 font-medium">{{ __('Last sign-in') }}</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                </tr>
            </x-slot:head>
            @foreach ($users as $user)
                <tr>
                    <td class="px-4 py-3">
                        <a href="{{ route('admin.users.edit', $user) }}" class="block font-medium text-ink hover:text-brand">{{ $user->name }} @if ($user->is(auth()->user()))<span class="text-xs font-normal text-muted">({{ __('you') }})</span>@endif</a>
                        <span class="block text-xs text-muted">{{ collect([$user->email, $user->phone])->filter()->join(' · ') }}</span>
                    </td>
                    <td class="px-4 py-3">{{ $user->role->label() }}</td>
                    <td class="px-4 py-3">
                        <span @class(['badge', 'badge-success' => $user->is_active, 'badge-neutral' => ! $user->is_active])>{{ $user->is_active ? __('Active') : __('Deactivated') }}</span>
                        @if ($user->is_active && ! $user->last_login_at && $user->invited_at)
                            <span class="mt-1 block text-xs text-muted">{{ __('Link sent :when', ['when' => $user->invited_at->diffForHumans()]) }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-muted">{{ $user->last_login_at?->diffForHumans() ?? __('Never') }}</td>
                    <td class="px-4 py-3"><div class="flex justify-end gap-3"><a href="{{ route('admin.users.edit', $user) }}" class="link-action">{{ __('Edit') }}</a></div></td>
                </tr>
            @endforeach
        </x-admin.table>
        <div class="mt-6">{{ $users->links() }}</div>
    @endif
@endsection
