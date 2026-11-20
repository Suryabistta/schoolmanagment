@extends('layouts.admin')

@section('title', 'App notifications')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'App notifications']]" />@endsection

@php
    $autoLabels = [
        'push_auto_notices' => ['When a notice is published', 'Exam routines, holidays, fee reminders.'],
        'push_auto_news' => ['When a news article is published', 'Off by default: news is less urgent.'],
        'push_auto_events' => ['When an event is published', 'Sports week, parents\' meetings.'],
    ];
    $statusClasses = [
        'sent' => 'bg-emerald-50 text-emerald-800',
        'failed' => 'bg-red-50 text-red-800',
        'skipped' => 'bg-amber-50 text-amber-800',
        'pending' => 'bg-slate-100 text-slate-700',
    ];
    $statusLabels = ['sent' => 'Sent', 'failed' => 'Failed', 'skipped' => 'Not sent', 'pending' => 'Sending'];
@endphp

@section('content')
    <x-admin.page-header title="App notifications" description="Alerts that appear on parents' and students' phones through the school app." />

    @unless ($configured)
        <p class="mb-6 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Push notifications are not set up on the server yet. Messages are saved here but not delivered. Ask the platform team to add the Firebase key.
        </p>
    @endunless

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="space-y-6">
            <form method="POST" action="{{ route('admin.push.store') }}" class="panel space-y-5 p-5 sm:p-6" x-data="{ title: @js(old('title', '')), body: @js(old('body', '')), sending: false }" @submit="sending = true">
                @csrf
                <div>
                    <h2 class="font-semibold text-ink">Send an announcement</h2>
                    <p class="mt-1 text-sm text-muted">For urgent news that can't wait, such as a closure for heavy rain or a bandh. Everyone with the app receives it. You can send {{ $remaining }} more today.</p>
                </div>
                <div>
                    <x-admin.field name="title" label="Title" x-model="title" maxlength="65" required placeholder="School closed tomorrow" />
                    <p class="form-help text-right tabular-nums" x-text="title.length + ' / 65'"></p>
                </div>
                <div>
                    <x-admin.textarea name="body" label="Message" x-model="body" rows="3" maxlength="240" required placeholder="Due to heavy rainfall, the school will remain closed on Monday. Classes resume on Tuesday." />
                    <p class="form-help text-right tabular-nums" x-text="body.length + ' / 240'"></p>
                </div>

                <div class="rounded-(--radius-card) bg-slate-100 p-4" aria-hidden="true">
                    <p class="mb-2 text-xs text-muted">Preview</p>
                    <div class="rounded-xl bg-white p-3 shadow-sm">
                        <p class="truncate text-sm font-semibold text-ink" x-text="title || 'Title'"></p>
                        <p class="line-clamp-3 text-sm text-muted" x-text="body || 'Your message'"></p>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="btn btn-primary" :disabled="sending || {{ $remaining ? 'false' : 'true' }}"
                            onclick="return confirm('Send this to everyone with the school app? This cannot be undone.')">
                        <x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" /> Send to app
                    </button>
                </div>
            </form>

            <section>
                <h2 class="mb-3 font-semibold text-ink">History</h2>
                @if ($messages->isEmpty())
                    <x-admin.empty title="No notifications yet" icon="bell">Notifications appear here as they are sent.</x-admin.empty>
                @else
                    <x-admin.table>
                        <x-slot:head>
                            <tr>
                                <th class="px-4 py-3 font-medium">Message</th>
                                <th class="px-4 py-3 font-medium">Type</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 font-medium">When</th>
                            </tr>
                        </x-slot:head>
                        @foreach ($messages as $message)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="block font-medium text-ink">{{ $message->title }}</span>
                                    <span class="block max-w-md truncate text-xs text-muted">{{ $message->body }}</span>
                                    @if ($message->error && $message->status !== 'sent')<span class="mt-1 block text-xs text-red-700">{{ $message->error }}</span>@endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted">
                                    {{ \App\Models\PushMessage::CHANNELS[$message->channel] ?? $message->channel }}
                                    <span class="block text-xs">{{ $message->sender ? 'by '.$message->sender->name : 'Automatic' }}</span>
                                </td>
                                <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $statusClasses[$message->status] ?? '' }}">{{ $statusLabels[$message->status] ?? $message->status }}</span></td>
                                <td class="px-4 py-3 whitespace-nowrap text-muted" title="{{ \App\Support\NepaliDate::format($message->created_at, 'both', true) }}">{{ $message->created_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </x-admin.table>
                    <div class="mt-6">{{ $messages->links() }}</div>
                @endif
            </section>
        </div>

        <form method="POST" action="{{ route('admin.push.settings') }}" class="panel space-y-5 self-start p-5">
            @csrf
            @method('PUT')
            <div>
                <h2 class="font-semibold text-ink">Send automatically</h2>
                <p class="mt-1 text-sm text-muted">Each item is announced once, when it goes live, including items scheduled for later.</p>
            </div>
            @forelse ($auto as $key => $on)
                <x-admin.checkbox :name="$key" :label="$autoLabels[$key][0]" :checked="$on" :help="$autoLabels[$key][1]" />
            @empty
                <p class="text-sm text-muted">Notices, news and events are switched off for this school.</p>
            @endforelse
            @if ($auto->isNotEmpty())
                <button type="submit" class="btn btn-secondary w-full justify-center">Save</button>
            @endif
        </form>
    </div>
@endsection
