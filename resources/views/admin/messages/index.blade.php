@extends('layouts.admin')

@section('title', __('Parent messages'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Parent messages')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Parent messages')"
        :description="auth()->user()->isSchoolAdmin() ? __('Every conversation between parents and teachers. As an admin you can read them, not reply.') : __('Your conversations with parents. Parents write from the school app.')" />

    @if ($conversations->isEmpty())
        <x-admin.empty :title="__('No messages yet')" icon="chat-bubble-left-right">{{ __('Conversations appear here when a parent writes or you start one from the app.') }}</x-admin.empty>
    @else
        <ul class="card divide-y divide-line-soft overflow-hidden">
            @foreach ($conversations as $c)
                @php($unread = $c->user_id === auth()->id() ? $c->staff_unread : 0)
                <li>
                    <a href="{{ route('admin.messages.show', $c) }}" class="flex items-start gap-3 px-4 py-3.5 transition-colors duration-150 hover:bg-surface sm:px-5">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-50 text-sm font-semibold text-brand" aria-hidden="true">{{ mb_substr($c->guardian?->name ?? '?', 0, 1) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm {{ $unread ? 'font-semibold' : 'font-medium' }} text-ink">{{ $c->guardian?->name }} <span class="font-normal text-muted">· {{ $c->student?->fullName() }}</span></span>
                            <span class="mt-0.5 block truncate text-sm text-muted">@if (auth()->user()->isSchoolAdmin())<span class="text-ink">{{ $c->teacher?->name }}:</span> @endif{{ $c->last_message_preview }}</span>
                            @if ($c->last_message_at)<span class="mt-1 block text-xs text-muted tabular-nums sm:hidden">{{ \App\Support\NepaliDate::format($c->last_message_at) }}</span>@endif
                        </span>
                        <span class="flex shrink-0 flex-col items-end gap-1.5">
                            @if ($c->last_message_at)<span class="hidden text-xs text-muted tabular-nums sm:block">{{ \App\Support\NepaliDate::format($c->last_message_at) }}</span>@endif
                            @if ($unread)<span class="rounded-full bg-brand px-2 py-0.5 text-xs font-semibold text-white tabular-nums" aria-label="{{ trans_choice(':count unread|:count unread', $unread) }}">{{ $unread }}</span>@endif
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $conversations->links() }}</div>
    @endif
@endsection
