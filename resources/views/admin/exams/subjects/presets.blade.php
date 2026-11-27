@extends('layouts.admin')

@section('title', __('Add subjects from presets'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results'), 'url' => route('admin.exams.index')], ['label' => __('Subjects'), 'url' => route('admin.exams.subjects.index')], ['label' => __('Presets')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Add subjects from presets')" :description="__('Pick a class and a grade band, review the table, and save every subject at once.')" />
    @include('admin.exams._nav')

    <p class="mb-4 rounded-(--radius-control) bg-amber-50 px-4 py-3 text-sm text-amber-900" role="note">
        <strong>{{ __('Check against your curriculum.') }}</strong>
        {{ __('These are common CDC / NEB subjects with typical credit hours and full marks, as a starting point only. Edit anything that differs for your school before saving. Pass marks are set to :pct% of the full marks; you can change them per subject later.', ['pct' => +$passPercentage]) }}
    </p>

    <form method="GET" class="mb-4 flex flex-wrap items-end gap-2">
        <div>
            <label for="p-class" class="form-label">{{ __('Class') }}</label>
            <select id="p-class" name="class" class="form-input w-full sm:w-56" onchange="this.form.preset.value = ''; this.form.submit()">
                <option value="">{{ __('Choose…') }}</option>
                @foreach ($classes as $id => $label)<option value="{{ $id }}" @selected($class?->id === $id)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="p-preset" class="form-label">{{ __('Preset') }}</label>
            <select id="p-preset" name="preset" class="form-input w-full sm:w-64" onchange="this.form.submit()">
                <option value="">{{ __('Choose…') }}</option>
                @foreach ($presetOptions as $key => $label)<option value="{{ $key }}" @selected($presetKey === $key)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <noscript><button class="btn btn-secondary">{{ __('Show') }}</button></noscript>
    </form>

    @if (! $class)
        <p class="panel px-5 py-4 text-sm text-muted">{{ __('Pick the class to add subjects to. The matching preset is suggested from the class name.') }}</p>
    @else
        @if ($existingCount)
            <p class="mb-4 text-sm text-muted">{{ __(':class already has :count subjects. Subjects with the same name or code are skipped.', ['class' => $class->label(), 'count' => $existingCount]) }}</p>
        @endif
        @error('rows')<p class="form-error mb-4">{{ $message }}</p>@enderror

        <form method="POST" action="{{ route('admin.exams.subjects.presets.store') }}" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            <input type="hidden" name="school_class_id" value="{{ $class->id }}">
            <x-admin.table :stack="false">
                <x-slot:head>
                    <tr>
                        <th class="px-2 py-2 font-medium"><span class="sr-only">{{ __('Add') }}</span></th>
                        <th class="px-2 py-2 font-medium">{{ __('Subject') }}</th>
                        <th class="px-2 py-2 font-medium">{{ __('Name in Nepali') }}</th>
                        <th class="px-2 py-2 font-medium">{{ __('Code') }}</th>
                        <th class="px-2 py-2 font-medium">{{ __('Kind') }}</th>
                        <th class="px-2 py-2 font-medium">{{ __('Elective group / picks') }}</th>
                        <th class="px-2 py-2 font-medium">{{ __('Credit hrs') }}</th>
                        <th class="px-2 py-2 font-medium">{{ __('Theory full') }}</th>
                        <th class="px-2 py-2 font-medium">{{ __('Practical full') }}</th>
                    </tr>
                </x-slot:head>
                @foreach ($rows as $i => $row)
                    @php
                        $f = fn (string $key) => old("rows.$i.$key", $row[$key]);
                        $err = collect(['name', 'name_np', 'code', 'kind', 'elective_group', 'elective_picks', 'credit_hours', 'theory_full_marks', 'practical_full_marks'])
                            ->map(fn ($k) => $errors->first("rows.$i.$k"))->filter()->first();
                        $ticked = old('school_class_id') !== null ? (bool) old("rows.$i.include") : ! $row['exists'] && empty($row['blank']);
                    @endphp
                    <tr @class(['hover:bg-surface', 'opacity-60' => $row['exists']])>
                        <td class="px-2 py-2 align-top">
                            <input type="hidden" name="rows[{{ $i }}][sort_order]" value="{{ $row['sort_order'] }}">
                            @if ($row['exists'])
                                <span class="text-xs text-muted" title="{{ __('Already added') }}">✓</span>
                            @else
                                <input type="checkbox" name="rows[{{ $i }}][include]" value="1" @checked($ticked) aria-label="{{ __('Add this subject') }}" class="mt-2 size-4 rounded border-slate-300 text-brand focus:ring-link/30">
                            @endif
                        </td>
                        <td class="px-2 py-2 align-top">
                            <input name="rows[{{ $i }}][name]" value="{{ $f('name') }}" maxlength="100" aria-label="{{ __('Subject name') }}" class="form-input w-52" @disabled($row['exists']) @if (! empty($row['blank'])) placeholder="{{ __('Another subject…') }}" @endif>
                            @if ($row['exists'])<span class="block text-xs text-muted">{{ __('Already added') }}</span>@endif
                            @if ($err)<p class="form-error">{{ $err }}</p>@endif
                        </td>
                        <td class="px-2 py-2 align-top"><input name="rows[{{ $i }}][name_np]" value="{{ $f('name_np') }}" maxlength="100" lang="ne" aria-label="{{ __('Name in Nepali') }}" class="form-input w-44" @disabled($row['exists'])></td>
                        <td class="px-2 py-2 align-top"><input name="rows[{{ $i }}][code]" value="{{ $f('code') }}" maxlength="20" aria-label="{{ __('Code') }}" class="form-input w-20" @disabled($row['exists'])></td>
                        <td class="px-2 py-2 align-top">
                            <select name="rows[{{ $i }}][kind]" aria-label="{{ __('Kind') }}" class="form-input w-36" @disabled($row['exists'])>
                                @foreach ($kinds as $value => $label)<option value="{{ $value }}" @selected($f('kind') === $value)>{{ $label }}</option>@endforeach
                            </select>
                        </td>
                        <td class="px-2 py-2 align-top whitespace-nowrap">
                            <input name="rows[{{ $i }}][elective_group]" value="{{ $f('elective_group') }}" maxlength="50" aria-label="{{ __('Elective group') }}" class="form-input w-36" @disabled($row['exists'])>
                            <input name="rows[{{ $i }}][elective_picks]" type="number" min="1" max="10" value="{{ $f('elective_picks') }}" aria-label="{{ __('Students pick') }}" class="form-input w-16" @disabled($row['exists'])>
                        </td>
                        <td class="px-2 py-2 align-top"><input name="rows[{{ $i }}][credit_hours]" type="number" step="0.25" min="0.5" max="20" value="{{ $f('credit_hours') }}" aria-label="{{ __('Credit hours') }}" class="form-input w-20" @disabled($row['exists'])></td>
                        <td class="px-2 py-2 align-top"><input name="rows[{{ $i }}][theory_full_marks]" type="number" step="0.5" min="1" max="1000" value="{{ $f('theory_full_marks') }}" aria-label="{{ __('Theory full marks') }}" class="form-input w-20" @disabled($row['exists'])></td>
                        <td class="px-2 py-2 align-top"><input name="rows[{{ $i }}][practical_full_marks]" type="number" step="0.5" min="0" max="1000" value="{{ $f('practical_full_marks') }}" aria-label="{{ __('Practical full marks') }}" class="form-input w-20" @disabled($row['exists'])></td>
                    </tr>
                @endforeach
            </x-admin.table>
            <p class="mt-2 text-xs text-muted">{{ __('Elective subjects with the same group are a choice: each student takes "picks" of them. Practical 0 = no practical / internal assessment.') }}</p>
            <x-admin.form-actions :cancel="route('admin.exams.subjects.index', ['class' => $class->id])" :submit="__('Add ticked subjects')" />
        </form>
    @endif
@endsection
