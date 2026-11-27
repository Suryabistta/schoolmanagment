@extends('layouts.admin')

@section('title', __('Publish :term', ['term' => $term->name]))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results'), 'url' => route('admin.exams.index')], ['label' => __('Exam terms'), 'url' => route('admin.exams.terms.index', ['year' => $term->academic_year_id])], ['label' => __('Publish :term', ['term' => $term->name])]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Publish :term results', ['term' => $term->name])" :description="__('Parents and students will see these results in the app, and marks will be locked until an admin unpublishes them.')" />

    @if ($term->isPublished())
        <p class="card px-5 py-4 text-sm text-muted">{{ __(':term is already published.', ['term' => $term->name]) }}</p>
    @else
        @if ($missing['total'] === 0)
            <p class="mb-6 rounded-(--radius-control) border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ __('All marks are in, and every student has their elective choices. Ready to publish.') }}</p>
        @else
            <div class="mb-6 rounded-(--radius-control) border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="alert">
                <p class="font-medium">{{ __(':count marks or elective choices are still missing.', ['count' => $missing['total']]) }}</p>
                <p class="mt-1">{{ __('A missing mark counts as 0, so the student gets NG in that subject. Students marked absent are not counted as missing. A student without an elective choice gets no GPA (result withheld).') }}</p>
            </div>

            @if ($missing['marks'])
                <h2 class="card-title mb-3">{{ __('Missing marks') }}</h2>
                <x-admin.table class="mb-6">
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3 font-medium">{{ __('Section') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Subject') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Missing') }}</th>
                            <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                        </tr>
                    </x-slot:head>
                    @foreach ($missing['marks'] as $row)
                        <tr>
                            <td class="px-4 py-3 text-ink">{{ $row['section']->label() }}</td>
                            <td class="px-4 py-3">{{ $row['subject']->name }}@if ($row['subject']->isElective()) <span class="text-xs text-muted">({{ __('elective') }})</span>@endif</td>
                            <td class="px-4 py-3 tabular-nums">{{ __(':missing of :students students', ['missing' => $row['missing'], 'students' => $row['students']]) }}</td>
                            <td class="px-4 py-3"><div class="flex justify-end"><a href="{{ route('admin.exams.marks.edit', ['term' => $term->id, 'section' => $row['section']->id, 'subject' => $row['subject']->id]) }}" class="link-action">{{ __('Enter marks') }}</a></div></td>
                        </tr>
                    @endforeach
                </x-admin.table>
            @endif

            @if ($missing['electives'])
                <h2 class="card-title mb-3">{{ __('Missing elective choices') }}</h2>
                <x-admin.table class="mb-6">
                    <x-slot:head>
                        <tr>
                            <th class="px-4 py-3 font-medium">{{ __('Section') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Elective group') }}</th>
                            <th class="px-4 py-3 font-medium">{{ __('Students without a choice') }}</th>
                            <th class="px-4 py-3 font-medium"><span class="sr-only">{{ __('Actions') }}</span></th>
                        </tr>
                    </x-slot:head>
                    @foreach ($missing['electives'] as $row)
                        <tr>
                            <td class="px-4 py-3 text-ink">{{ $row['section']->label() }}</td>
                            <td class="px-4 py-3">{{ $row['group'] }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $row['students'] }}</td>
                            <td class="px-4 py-3"><div class="flex justify-end"><a href="{{ route('admin.exams.electives.edit', ['section' => $row['section']->id]) }}" class="link-action">{{ __('Choose electives') }}</a></div></td>
                        </tr>
                    @endforeach
                </x-admin.table>
            @endif
        @endif

        <form method="POST" action="{{ route('admin.exams.terms.publish', $term) }}" class="max-w-3xl" x-data="{ saving: false, anyway: false }" @submit="saving = true">
            @csrf
            @if ($missing['total'] > 0)
                <label class="card flex items-start gap-3 p-5">
                    <input type="checkbox" name="publish_anyway" value="1" x-model="anyway" class="mt-0.5 size-4 shrink-0 rounded border-slate-300 text-brand focus:ring-link/30">
                    <span class="text-sm text-ink">{{ __('Publish anyway. I understand that :count missing marks or choices will show as NG or withheld, and this is recorded in the audit log.', ['count' => $missing['total']]) }}</span>
                </label>
            @endif
            {{-- The shared save bar, with its own button: publishing waits for the "anyway" tick when something is missing. --}}
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" :disabled="saving{{ $missing['total'] > 0 ? ' || ! anyway' : '' }}">
                    {{ $missing['total'] > 0 ? __('Publish anyway') : __('Publish results') }}
                </button>
                <a href="{{ route('admin.exams.terms.index', ['year' => $term->academic_year_id]) }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
            </div>
        </form>
    @endif
@endsection
