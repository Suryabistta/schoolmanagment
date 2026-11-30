@extends('layouts.admin')

@section('title', __('Conversation with :name', ['name' => $conversation->guardian?->name]))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Parent messages'), 'url' => route('admin.messages.index')], ['label' => $conversation->guardian?->name]]" />@endsection

@section('content')
    <x-admin.page-header :title="$conversation->guardian?->name.' · '.$conversation->student?->fullName()" :description="__('Teacher: :name', ['name' => $conversation->teacher?->name])" />

    <section class="card flex max-w-4xl flex-col overflow-hidden" aria-label="{{ __('Conversation with :name', ['name' => $conversation->guardian?->name]) }}">
        {{-- Newest at the bottom; column-reverse keeps the scroll at the latest message. --}}
        <div class="flex max-h-[60vh] flex-col-reverse overflow-y-auto bg-surface/60 px-3 py-4 sm:px-5 sm:py-5">
            <ol class="space-y-3">
                @forelse ($messages as $m)
                    @php($mine = $m->sender === 'staff')
                    <li class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                        <div @class([
                            'max-w-[85%] rounded-2xl px-4 py-2.5 text-sm sm:max-w-[70%]',
                            'rounded-br-md bg-brand text-white' => $mine,
                            'rounded-bl-md border border-line-soft bg-white text-ink shadow-(--shadow-soft)' => ! $mine,
                        ])>
                            @if ($m->attachment)
                                <a href="{{ $m->attachmentUrl() }}" target="_blank" rel="noopener" class="mb-2 block"><img src="{{ $m->attachmentUrl() }}" alt="{{ __('Photo sent in the conversation') }}" class="max-h-64 rounded-lg"></a>
                            @endif
                            @if ($m->body)<p class="break-words whitespace-pre-line">{{ $m->body }}</p>@endif
                            <p class="mt-1 text-xs {{ $mine ? 'text-white/70' : 'text-muted' }}">{{ $mine ? $conversation->teacher?->name : $conversation->guardian?->name }} · {{ \App\Support\NepaliDate::format($m->created_at, null, true) }}</p>
                        </div>
                    </li>
                @empty
                    <li class="py-8 text-center text-sm text-muted">{{ __('No messages.') }}</li>
                @endforelse
            </ol>
        </div>

        @if ($canReply)
            <form method="POST" action="{{ route('admin.messages.reply', $conversation) }}" enctype="multipart/form-data" class="space-y-3 border-t border-line-soft p-4 sm:p-5">
                @csrf
                <label for="reply-body" class="sr-only">{{ __('Your reply') }}</label>
                <textarea id="reply-body" name="body" rows="3" maxlength="2000" class="form-textarea" placeholder="{{ __('Write a reply…') }}" @error('body') aria-invalid="true" @enderror>{{ old('body') }}</textarea>
                @error('body')<p class="form-error">{{ $message }}</p>@enderror
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <label for="reply-photo" class="mb-1 block text-xs text-muted">{{ __('Photo (optional)') }}</label>
                        <input id="reply-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                               class="block w-full max-w-xs text-sm text-muted file:mr-3 file:rounded-(--radius-control) file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-brand hover:file:bg-brand-50/70">
                        @error('photo')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary"><x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" /> {{ __('Send') }}</button>
                </div>
            </form>
        @else
            <p class="flex items-start gap-2 border-t border-line-soft px-4 py-4 text-sm text-muted sm:px-5">
                <x-heroicon-o-lock-closed class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                {{ $closed ? __('This conversation is closed because the student, parent or teacher changed.') : __('You can read this conversation but not reply.') }}
            </p>
        @endif
    </section>
@endsection
