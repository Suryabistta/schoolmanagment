@extends('layouts.admin')

@section('title', __('Parent messages'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Parent messages')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Parent messages')"
        :description="auth()->user()->isSchoolAdmin() ? __('Every conversation between parents and teachers. As an admin you can read them, not reply.') : __('Your conversations with parents. Parents write from the school app.')" />

    @if ($conversations->isEmpty())
        <x-admin.empty :title="__('No messages yet')" icon="chat-bubble-left-right">{{ __('Conversations appear here when a parent writes or you start one from the app.') }}</x-admin.empty>
    @else
        <div class="panel divide-y divide-line">
            @foreach ($conversations as $c)
                @php($unread = $c->user_id === auth()->id() ? $c->staff_unread : 0)
                <a href="{{ route('admin.messages.show', $c) }}" class="flex items-start gap-3 p-4 hover:bg-surface">
                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 font-semibold text-brand">{{ mb_substr($c->guardian?->name ?? '?', 0, 1) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-baseline justify-between gap-2">
                            <span class="truncate {{ $unread ? 'font-semibold' : 'font-medium' }} text-ink">{{ $c->guardian?->name }} <span class="font-normal text-muted">· {{ $c->student?->fullName() }}</span></span>
                            <span class="shrink-0 text-xs text-muted">{{ $c->last_message_at ? \App\Support\NepaliDate::format($c->last_message_at) : '' }}</span>
                        </span>
                        <span class="mt-0.5 block truncate text-sm text-muted">@if (auth()->user()->isSchoolAdmin())<span class="text-ink">{{ $c->teacher?->name }}:</span> @endif{{ $c->last_message_preview }}</span>
                    </span>
                    @if ($unread)<span class="shrink-0 rounded-full bg-brand px-2 py-0.5 text-xs font-semibold text-white">{{ $unread }}</span>@endif
                </a>
            @endforeach
        </div>
        <div class="mt-6">{{ $conversations->links() }}</div>
    @endif
@endsection
