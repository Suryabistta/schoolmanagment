@extends('layouts.admin')

@section('title', 'Users')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Users']]" />@endsection

@section('content')
    <x-admin.page-header title="Users" description="Staff who can sign in to this admin panel. School admins can also manage users and settings; content editors manage website content only.">
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add a user</a>
    </x-admin.page-header>

    <x-admin.table>
        <x-slot:head>
            <tr><th class="px-4 py-3 font-medium">Name</th><th class="px-4 py-3 font-medium">Role</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 font-medium">Last sign-in</th><th class="px-4 py-3"><span class="sr-only">Actions</span></th></tr>
        </x-slot:head>
        @foreach ($users as $user)
            <tr class="hover:bg-surface">
                <td class="px-4 py-3">
                    <span class="block font-medium text-ink">{{ $user->name }} @if ($user->is(auth()->user()))<span class="text-xs font-normal text-muted">(you)</span>@endif</span>
                    <span class="block text-xs text-muted">{{ $user->email }}</span>
                </td>
                <td class="px-4 py-3">{{ $user->role->label() }}</td>
                <td class="px-4 py-3">
                    <span @class(['inline-flex rounded-full px-2 py-0.5 text-xs font-medium', 'bg-emerald-50 text-emerald-800' => $user->is_active, 'bg-slate-100 text-slate-600' => ! $user->is_active])>{{ $user->is_active ? 'Active' : 'Deactivated' }}</span>
                </td>
                <td class="px-4 py-3 text-muted">{{ $user->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                <td class="px-4 py-3 text-right"><a href="{{ route('admin.users.edit', $user) }}" class="text-sm font-medium text-link hover:underline">Edit</a></td>
            </tr>
        @endforeach
    </x-admin.table>
@endsection
