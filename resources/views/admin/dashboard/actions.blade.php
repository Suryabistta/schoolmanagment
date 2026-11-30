{{-- Quick actions: big tiles for the day's common jobs (RoleDashboard::quickActions, already filtered by modules and permissions).
     $columns: the grid's column classes for where it sits (default four across from 640 px). --}}
@if ($actions)
    <section class="card h-full p-5" aria-labelledby="dash-actions">
        <h2 id="dash-actions" class="card-title">{{ __('Quick actions') }}</h2>
        <ul class="mt-4 grid gap-3 {{ $columns ?? 'grid-cols-2 sm:grid-cols-4' }}">
            @foreach ($actions as $action)
                <li>
                    <a href="{{ $action['url'] }}" data-action="{{ $action['key'] }}"
                       class="group flex h-full flex-col items-start gap-3 rounded-(--radius-card) border border-line-soft bg-white p-4 text-sm font-medium text-ink transition-[border-color,box-shadow,background-color,transform] duration-200 ease-out hover:border-brand/30 hover:bg-brand-50/60 hover:shadow-(--shadow-soft) active:scale-[0.98]">
                        <span class="icon-chip transition-colors duration-200 group-hover:bg-brand group-hover:text-white"><x-dynamic-component :component="'heroicon-o-'.$action['icon']" class="size-5" aria-hidden="true" /></span>
                        <span class="leading-snug">{{ $action['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
