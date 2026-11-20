@extends('layouts.admin')

@section('title', 'Assign Homework')
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Homework', 'url' => route('admin.homework.index')],
        ['label' => 'Assign Homework']
    ]" />
@endsection

@section('content')
    <x-admin.page-header title="Assign Daily Homework" description="Create homework for a section with instructions and optional attachments.">
        <a href="{{ route('admin.homework.index') }}" class="btn btn-secondary">Back to list</a>
    </x-admin.page-header>

    @if ($errors->any())
        <div class="mb-6 rounded-lg bg-rose-50 p-4 border border-rose-200">
            <h3 class="text-sm font-semibold text-rose-800 mb-2">Please correct the following:</h3>
            <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-3xl">
        <form method="POST" action="{{ route('admin.homework.store') }}" enctype="multipart/form-data" class="card p-6 space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="section_id" class="form-label required">Target Class & Section</label>
                    <select name="section_id" id="section_id" class="form-select w-full" required onchange="filterSubjects(this)">
                        <option value="">— Select Section —</option>
                        @foreach ($classes as $c)
                            <optgroup label="{{ $c->name }}">
                                @foreach ($c->sections as $sec)
                                    <option value="{{ $sec->id }}" data-class-id="{{ $c->id }}" @selected(old('section_id') == $sec->id)>
                                        {{ $c->name }} — Section {{ $sec->name }}
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="subject_id" class="form-label required">Subject</label>
                    <select name="subject_id" id="subject_id" class="form-select w-full" required>
                        <option value="">— Select Subject —</option>
                        @foreach ($classes as $c)
                            @foreach ($c->subjects as $sub)
                                <option value="{{ $sub->id }}" data-class-id="{{ $c->id }}" @selected(old('subject_id') == $sub->id)>
                                    {{ $c->name }}: {{ $sub->name }}
                                </option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="assigned_on_bs" class="form-label">Assigned Date (BS)</label>
                    <input type="text" name="assigned_on_bs" id="assigned_on_bs" value="{{ old('assigned_on_bs', $todayBs) }}" placeholder="YYYY-MM-DD" class="form-input w-full font-mono">
                    <p class="text-2xs text-muted mt-1">Today in Bikram Sambat.</p>
                </div>

                <div>
                    <label for="due_on_bs" class="form-label required">Submission Due Date (BS)</label>
                    <input type="text" name="due_on_bs" id="due_on_bs" value="{{ old('due_on_bs', $tomorrowBs) }}" placeholder="YYYY-MM-DD" class="form-input w-full font-mono" required>
                    <p class="text-2xs text-muted mt-1">Submission deadline in BS (e.g. 2083-08-15).</p>
                </div>
            </div>

            <div>
                <label for="title" class="form-label required">Homework Title</label>
                <input type="text" name="title" id="title" value="{{ old('title') }}" placeholder="e.g. Chapter 4: Force and Motion Questions 1-5" class="form-input w-full" required>
            </div>

            <div>
                <label for="description" class="form-label required">Instructions / Task Details</label>
                <textarea name="description" id="description" rows="5" class="form-input w-full" placeholder="Specify instructions, exercises, questions, and expectations for students..." required>{{ old('description') }}</textarea>
            </div>

            <div>
                <label for="attachment" class="form-label">Attachment (Optional Document or Photo)</label>
                <input type="file" name="attachment" id="attachment" class="form-input w-full file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20">
                <p class="text-2xs text-muted mt-1">PDF, image, Word doc (max 10MB). E.g. worksheet photo or questions PDF.</p>
            </div>

            <div class="pt-4 border-t border-border flex justify-end gap-3">
                <a href="{{ route('admin.homework.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <x-heroicon-o-paper-airplane class="size-4" aria-hidden="true" />
                    <span>Publish Homework</span>
                </button>
            </div>
        </form>
    </div>

    <script>
        function filterSubjects(sectionSelect) {
            const selectedOpt = sectionSelect.options[sectionSelect.selectedIndex];
            const classId = selectedOpt.getAttribute('data-class-id');
            const subjectSelect = document.getElementById('subject_id');

            for (let i = 0; i < subjectSelect.options.length; i++) {
                const opt = subjectSelect.options[i];
                if (!opt.value) continue;
                const optClassId = opt.getAttribute('data-class-id');
                opt.style.display = (!classId || optClassId === classId) ? '' : 'none';
            }
        }
    </script>
@endsection
