{{-- Tabs shared by the exams pages. --}}
@php
    $tabs = [[__('Overview'), 'admin.exams.index', 'enter-marks'], [__('Marks entry'), 'admin.exams.marks.edit', 'enter-marks'], [__('Results'), 'admin.exams.results.index', 'manage-exams'],
        [__('Exam terms'), 'admin.exams.terms.index', 'manage-exams'], [__('Exam routine'), 'admin.exams.routine.edit', 'manage-exams'], [__('Subjects'), 'admin.exams.subjects.index', 'manage-exams'], [__('Electives'), 'admin.exams.electives.edit', 'manage-exams'], [__('Subject teachers'), 'admin.exams.assignments.edit', 'manage-exams']];
@endphp
<nav class="mb-6 flex flex-wrap gap-1 border-b border-line" aria-label="{{ __('Exams') }}">
    @foreach ($tabs as [$label, $route, $ability])
        @can($ability)
            @php $active = request()->routeIs($route) || request()->routeIs(str_replace(['.index', '.edit'], '.*', $route)) && $route !== 'admin.exams.index'; @endphp
            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
               @class(['-mb-px border-b-2 px-3 py-2 text-sm font-medium', 'border-brand text-ink' => $active, 'border-transparent text-muted hover:text-ink' => ! $active])>{{ $label }}</a>
        @endcan
    @endforeach
</nav>
