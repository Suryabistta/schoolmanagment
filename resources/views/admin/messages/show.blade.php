@extends('layouts.admin')

@section('title', __('Conversation with :name', ['name' => $conversation->guardian?->name]))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Parent messages'), 'url' => route('admin.messages.index')], ['label' => $conversation->guardian?->name]]" />@endsection

@section('content')
    <x-admin.page-header :title="$conversation->guardian?->name.' · '.$conversation->student?->fullName()" :description="__('Teacher: :name', ['name' => $conversation->teacher?->name])" />

    <div class="panel flex max-h-[60vh] flex-col-reverse overflow-y-auto p-4">
        <div class="space-y-3">
            @forelse ($messages as $m)
                @php($mine = $m->sender === 'staff')
                <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                    <div class="max-w-[80%] rounded-2xl px-4 py-2 text-sm {{ $mine ? 'bg-brand text-white' : 'border border-line bg-white text-ink' }}">
                        @if ($m->attachment)
                            <a href="{{ $m->attachmentUrl() }}" target="_blank" rel="noopener"><img src="{{ $m->attachmentUrl() }}" alt="{{ __('Photo sent in the conversation') }}" class="mb-2 max-h-64 rounded-lg"></a>
                        @endif
                        @if ($m->body)<p class="whitespace-pre-line">{{ $m->body }}</p>@endif
                        <p class="mt-1 text-[11px] {{ $mine ? 'text-white/70' : 'text-muted' }}">{{ $mine ? $conversation->teacher?->name : $conversation->guardian?->name }} · {{ \App\Support\NepaliDate::format($m->created_at, null, true) }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-muted">{{ __('No messages.') }}</p>
            @endforelse
        </div>
    </div>

    @if ($canReply)
        <form method="POST" action="{{ route('admin.messages.reply', $conversation) }}" enctype="multipart/form-data" class="panel mt-4 space-y-3 p-4">
            @csrf
            <label for="reply-body" class="sr-only">{{ __('Your reply') }}</label>
            <textarea id="reply-body" name="body" rows="3" maxlength="2000" class="form-input" placeholder="{{ __('Write a reply…') }}">{{ old('body') }}</textarea>
            @error('body')<p class="form-error">{{ $message }}</p>@enderror
            <div class="flex flex-wrap items-center justify-between gap-3">
                <label class="text-sm text-muted">{{ __('Photo (optional)') }} <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="ml-2 text-sm"></label>
                <button class="btn btn-primary"><x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" /> {{ __('Send') }}</button>
            </div>
            @error('photo')<p class="form-error">{{ $message }}</p>@enderror
        </form>
    @else
        <p class="mt-4 flex items-center gap-2 text-sm text-muted"><x-heroicon-o-lock-closed class="size-4" aria-hidden="true" />
            {{ $closed ? __('This conversation is closed because the student, parent or teacher changed.') : __('You can read this conversation but not reply.') }}</p>
    @endif
@endsection
