@extends('layouts.admin')

@section('title', __('Copy subjects'))
@section('breadcrumbs')<x-admin.crumbs :items="[['label' => __('Exams & results'), 'url' => route('admin.exams.index')], ['label' => __('Subjects'), 'url' => route('admin.exams.subjects.index')], ['label' => __('Copy')]]" />@endsection

@section('content')
    <x-admin.page-header :title="__('Copy subjects to other classes')" :description="__('Copies every subject of one class, with credit hours, full and pass marks and elective groups. Subjects a class already has (same name or code) are left as they are.')" />
    @include('admin.exams._nav')

    @if ($classes->count() < 2)
        <x-admin.empty :title="__('Add at least two classes first')" icon="rectangle-stack" />
    @else
        <form method="POST" action="{{ route('admin.exams.subjects.copy.store') }}" class="panel max-w-3xl space-y-5 p-5 sm:p-6" x-data="{ saving: false }" @submit="saving = true">
            @csrf
            <x-admin.select name="from_class_id" :label="__('Copy from')" :options="$classes->mapWithKeys(fn ($c) => [$c->id => $c->label().' ('.trans_choice(':count subject|:count subjects', $c->subjects_count, ['count' => $c->subjects_count]).')'])->all()" :value="$fromId" :placeholder="__('Choose a class')" required />
            <fieldset>
                <legend class="form-label">{{ __('Copy to') }} <span class="text-red-600" aria-hidden="true">*</span></legend>
                <div class="mt-1 grid grid-cols-1 gap-2 sm:grid-cols-3">
                    @foreach ($classes as $c)
                        <label class="flex items-center gap-2 text-sm text-ink">
                            <input type="checkbox" name="to_class_ids[]" value="{{ $c->id }}" @checked(in_array((string) $c->id, (array) old('to_class_ids', []), true)) class="size-4 rounded border-slate-300 text-brand focus:ring-link/30">
                            {{ $c->label() }} <span class="text-xs text-muted">({{ $c->subjects_count }})</span>
                        </label>
                    @endforeach
                </div>
                @error('to_class_ids')<p class="form-error">{{ $message }}</p>@enderror
                @error('to_class_ids.*')<p class="form-error">{{ $message }}</p>@enderror
            </fieldset>
            <x-admin.form-actions :cancel="route('admin.exams.subjects.index')" :submit="__('Copy subjects')" />
        </form>
    @endif
@endsection
