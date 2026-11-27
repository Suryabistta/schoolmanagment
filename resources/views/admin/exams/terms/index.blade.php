@extends('layouts.admin')

@section('title', 'Exam terms')
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => 'Exams & results', 'url' => route('admin.exams.index')], ['label' => 'Exam terms']]" />@endsection

@section('content')
    <x-admin.page-header title="Exam terms" description="First terminal to final exam. Weightage sets each exam's share of the annual result.">
        @if ($year)<a href="{{ route('admin.exams.terms.create', ['year' => $year->id]) }}" class="btn btn-primary"><x-heroicon-o-plus class="size-4" aria-hidden="true" /> Add an exam</a>@endif
    </x-admin.page-header>
    @include('admin.exams._nav')

    @if ($years)
        <form method="GET" class="mb-4">
            <label for="f-year" class="sr-only">Academic year</label>
            <select id="f-year" name="year" class="form-input w-full sm:w-40" onchange="this.form.submit()">
                @foreach ($years as $id => $name)<option value="{{ $id }}" @selected($year?->id === $id)>{{ $name }}</option>@endforeach
            </select>
        </form>
    @endif

    @if (! $year)
        <x-admin.empty title="No academic years yet" icon="calendar">Add an academic year first.</x-admin.empty>
    @elseif ($terms->isEmpty())
        <x-admin.empty title="No exams in {{ $year->name }}" :action="route('admin.exams.terms.create', ['year' => $year->id])" action-label="Add the first terminal exam" icon="clipboard-document-check" />
    @else
        @if ($totalWeight !== 100)
            <p class="mb-4 rounded-(--radius-control) bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">Weightage adds up to {{ $totalWeight }}%. The annual result divides by the total, but most schools make it 100%.</p>
        @endif
        <x-admin.table>
            <x-slot:head>
                <tr>
                    <th class="px-4 py-3 font-medium">Exam</th>
                    <th class="px-4 py-3 font-medium">Weightage</th>
                    <th class="px-4 py-3 font-medium">Result date</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium"><span class="sr-only">Actions</span></th>
                </tr>
            </x-slot:head>
            @foreach ($terms as $term)
                <tr class="hover:bg-surface">
                    <td class="px-4 py-3"><a href="{{ route('admin.exams.terms.edit', $term) }}" class="font-medium text-ink hover:text-brand">{{ $term->name }}</a>
                        @if ($term->name_np)<span class="block text-xs text-muted" lang="ne">{{ $term->name_np }}</span>@endif</td>
                    <td class="px-4 py-3 tabular-nums">{{ $term->weightage }}%</td>
                    <td class="px-4 py-3 text-muted">{{ $term->result_on ? \App\Support\NepaliDate::format($term->result_on) : '—' }}</td>
                    <td class="px-4 py-3">
                        @if ($term->isPublished())
                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-800">Published</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">Draft</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        @if ($term->isPublished())
                            <form method="POST" action="{{ route('admin.exams.terms.unpublish', $term) }}" class="inline"
                                  onsubmit="return confirm(@js('Unpublish '.$term->name.'? Parents and students will no longer see these results, and teachers can change marks again.'))">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-sm font-medium text-link hover:underline">Unpublish</button>
                            </form>
                        @else
                            {{-- Publishing starts with a check for missing marks. --}}
                            <a href="{{ route('admin.exams.terms.review', $term) }}" class="text-sm font-medium text-link hover:underline">Publish</a>
                        @endif
                        <span class="mx-1.5 text-slate-300">|</span>
                        <a href="{{ route('admin.exams.results.index', ['term' => $term->id]) }}" class="text-sm font-medium text-link hover:underline">Results</a>
                        <span class="mx-1.5 text-slate-300">|</span>
                        <a href="{{ route('admin.exams.terms.edit', $term) }}" class="text-sm font-medium text-link hover:underline">Edit</a>
                        @if ($term->marks_count === 0)
                            <span class="mx-1.5 text-slate-300">|</span>
                            <x-admin.delete-button :action="route('admin.exams.terms.destroy', $term)" what="{{ $term->name }}" />
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-admin.table>
    @endif
@endsection
