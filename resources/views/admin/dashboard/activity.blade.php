{{-- The last few audit-log entries (school admins only). --}}
@if ($activity->isNotEmpty())
    <section class="card h-full" aria-labelledby="dash-activity">
        <div class="card-header">
            <h2 id="dash-activity" class="card-title">{{ __('Recent activity') }}</h2>
            <a href="{{ route('admin.audit-logs.index') }}" class="card-link">{{ __('Full log') }}</a>
        </div>
        <ul class="divide-y divide-line-soft">
            @foreach ($activity as $log)
                @php($who = $log->user?->name ?? __('System'))
                <li class="flex items-center gap-3 px-5 py-3 text-sm">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600" aria-hidden="true">{{ mb_strtoupper(mb_substr($who, 0, 1)) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="font-medium text-ink">{{ $who }}</span>
                        <span class="text-muted">{{ \Illuminate\Support\Str::ucfirst(str_replace(['_', '.'], ' ', $log->action)) }}</span>
                    </span>
                    <time datetime="{{ $log->created_at->toIso8601String() }}" class="shrink-0 text-xs text-muted">{{ $log->created_at->diffForHumans() }}</time>
                </li>
            @endforeach
        </ul>
    </section>
@endif
