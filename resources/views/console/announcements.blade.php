@extends('layouts.console')

@section('title', 'Announcements')

@section('content')
    <h1 class="text-2xl font-semibold tracking-tight text-ink">Announcements</h1>
    <p class="mt-1 text-sm text-muted">Shown at the top of every school's admin panel until they end.</p>

    <form method="POST" action="{{ route('console.announcements.store') }}" class="panel mt-6 grid gap-4 p-5 sm:grid-cols-2">
        @csrf
        <div class="sm:col-span-2"><label for="a-title" class="form-label">Title</label><input id="a-title" name="title" maxlength="150" required class="form-input" value="{{ old('title') }}" placeholder="Scheduled maintenance on Saturday 6–8 AM"></div>
        <div class="sm:col-span-2"><label for="a-body" class="form-label">Message</label><textarea id="a-body" name="body" rows="3" maxlength="1000" required class="form-input">{{ old('body') }}</textarea></div>
        <div><label for="a-level" class="form-label">Type</label><select id="a-level" name="level" class="form-input"><option value="info">Information</option><option value="warning">Warning</option></select></div>
        <div><label for="a-ends" class="form-label">Show until (optional)</label><input id="a-ends" type="datetime-local" name="ends_at" class="form-input" value="{{ old('ends_at') }}"></div>
        <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="email" value="1" class="rounded border-line"> Also email every school admin</label>
        @if ($errors->any())<p class="form-error sm:col-span-2">{{ $errors->first() }}</p>@endif
        <div class="sm:col-span-2"><button class="btn btn-primary">Publish</button></div>
    </form>

    <div class="mt-6 space-y-3">
        @forelse ($announcements as $a)
            <div class="panel flex flex-wrap items-start justify-between gap-3 p-4">
                <div class="min-w-0">
                    <p class="font-semibold text-ink">{{ $a->title }} <span class="ml-1 text-xs font-normal {{ $a->level === 'warning' ? 'text-amber-700' : 'text-muted' }}">{{ ucfirst($a->level) }}</span></p>
                    <p class="mt-1 text-sm text-muted">{{ $a->body }}</p>
                    <p class="mt-1 text-xs text-muted">{{ $a->created_at->format('d M Y H:i') }} · {{ $a->ends_at ? ($a->ends_at->isPast() ? 'Ended' : 'Until '.$a->ends_at->format('d M Y H:i')) : 'No end date' }}</p>
                </div>
                <form method="POST" action="{{ route('console.announcements.destroy', $a) }}" onsubmit="return confirm('Remove this announcement?')">@csrf @method('DELETE')<button class="text-sm text-red-700 hover:underline">Remove</button></form>
            </div>
        @empty
            <p class="text-sm text-muted">No announcements yet.</p>
        @endforelse
        {{ $announcements->links() }}
    </div>
@endsection
