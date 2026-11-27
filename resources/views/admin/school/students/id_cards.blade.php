@extends('layouts.admin')

@section('title', __('Student ID Cards (Batch Print)'))
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => __('Students'), 'url' => route('admin.students.index')], ['label' => __('ID Cards')]]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 print:hidden">
        <div>
            <h1 class="text-xl font-bold text-ink">{{ __('Print Student ID Cards') }}</h1>
            <p class="text-sm text-muted">{{ __('Formatted for standard A4 sheet printing (10 cards per A4 page in 2×5 portrait or 5×2 landscape) with dashed crop lines.') }}</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="window.print()" class="btn btn-primary">
                <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                <span>{{ __('Print 10-Card Sheet') }}</span>
            </button>
            <a href="{{ route('admin.students.index') }}" class="btn btn-secondary">{{ __('Back to students') }}</a>
        </div>
    </div>

    {{-- Filter Panel (Hidden when printing) --}}
    <div class="card mb-6 p-4 print:hidden" x-data="{
        selectAll: false,
        selectedCount: 0,
        updateCount() {
            this.selectedCount = document.querySelectorAll('.student-checkbox:checked').length;
        },
        toggleAll(val) {
            document.querySelectorAll('.student-checkbox').forEach(cb => cb.checked = val);
            this.updateCount();
        }
    }">
        <form method="GET" action="{{ route('admin.students.id-cards') }}" id="filterForm" class="flex flex-wrap items-end gap-3 mb-4">
            <div class="w-auto">
                <label for="year-select" class="form-label text-xs">{{ __('Academic Year') }}</label>
                <select id="year-select" name="year" class="form-select text-xs w-auto">
                    @foreach ($years as $id => $name)
                        <option value="{{ $id }}" @selected($year?->id == $id)>{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-auto">
                <label for="class-select" class="form-label text-xs">{{ __('Class') }}</label>
                <select id="class-select" name="class" onchange="this.form.submit()" class="form-select text-xs w-auto">
                    @foreach ($classes as $c)
                        <option value="{{ $c->id }}" @selected($classId == $c->id)>{{ $c->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-auto">
                <label for="section-select" class="form-label text-xs">{{ __('Section') }}</label>
                <select id="section-select" name="section" onchange="this.form.submit()" class="form-select text-xs w-auto">
                    @if ($classes->firstWhere('id', $classId))
                        @foreach ($classes->firstWhere('id', $classId)->sections as $s)
                            <option value="{{ $s->id }}" @selected($sectionId == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    @endif
                </select>
            </div>
            <div class="w-auto">
                <label for="layout-select" class="form-label text-xs">{{ __('Orientation') }}</label>
                <select id="layout-select" name="layout" onchange="this.form.submit()" class="form-select text-xs w-auto">
                    <option value="portrait" @selected($layout === 'portrait')>{{ __('Portrait (2 × 5 Grid = 10 Cards)') }}</option>
                    <option value="landscape" @selected($layout === 'landscape')>{{ __('Landscape (5 × 2 Grid = 10 Cards)') }}</option>
                </select>
            </div>
            <div class="w-auto">
                <label for="side-select" class="form-label text-xs">{{ __('Card Side') }}</label>
                <select id="side-select" name="side" onchange="this.form.submit()" class="form-select text-xs w-auto">
                    <option value="front" @selected($side === 'front')>{{ __('Front Side (Photo & Info)') }}</option>
                    <option value="back" @selected($side === 'back')>{{ __('Back Side (Rules & Emergency)') }}</option>
                    <option value="both" @selected($side === 'both')>{{ __('Both (Front & Back)') }}</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-secondary btn-sm">{{ __('Load Section') }}</button>
            </div>
        </form>

        @if ($students->isNotEmpty())
            <div class="flex items-center justify-between border-t border-border pt-3 text-xs">
                <div class="flex items-center gap-3">
                    <label class="inline-flex items-center gap-2 cursor-pointer font-medium text-ink">
                        <input type="checkbox" x-model="selectAll" @change="toggleAll(selectAll)" class="rounded border-slate-300">
                        <span>{{ __('Select All (:count)', ['count' => $students->count()]) }}</span>
                    </label>
                    <span class="text-muted" x-show="selectedCount > 0" x-text="@js(__(':count selected for printing')).replace(':count', selectedCount)"></span>
                </div>
                <div>
                    <button type="button" @click="window.print()" class="btn btn-primary btn-sm">
                        <x-heroicon-o-printer class="size-3.5 inline mr-1" />
                        <span>{{ __('Print Sheet') }}</span>
                    </button>
                </div>
            </div>
        @endif
    </div>

    @if ($students->isEmpty())
        <x-admin.empty :title="__('No active students found')" icon="identification">
            {{ __('No active students found for the selected class and section in academic year :year.', ['year' => $year?->name]) }}
        </x-admin.empty>
    @else
        <div class="print:m-0">
            {{-- Print Styles for 10-card A4 page layout with crop marks --}}
            <style>
                @media print {
                    body {
                        background: white !important;
                        margin: 0 !important;
                        padding: 0 !important;
                    }
                    .print\\:hidden, header, aside, nav, footer {
                        display: none !important;
                    }
                    @page {
                        size: A4 {{ $layout === 'landscape' ? 'landscape' : 'portrait' }};
                        margin: 6mm;
                    }
                    .id-card-sheet {
                        display: grid !important;
                        @if ($layout === 'landscape')
                            grid-template-columns: repeat(5, 54mm) !important;
                            grid-template-rows: repeat(2, 85.6mm) !important;
                        @else
                            grid-template-columns: repeat(2, 54mm) !important;
                            grid-template-rows: repeat(5, 85.6mm) !important;
                        @endif
                        justify-content: center !important;
                        align-content: center !important;
                        gap: 2.5mm !important;
                        page-break-after: always;
                    }
                    .id-card {
                        box-shadow: none !important;
                        border: 1px dashed #94a3b8 !important;
                        page-break-inside: avoid !important;
                    }
                }
            </style>

            <div class="id-card-sheet flex flex-wrap gap-4 justify-center">
                @foreach ($students as $student)
                    @php
                        $guardian = $student->primaryGuardian();
                        // Signed verify link: scanning shows the student's photo and whether the card is valid
                        // (no personal details inside the code, and it cannot be forged).
                        $qrPayload = $student->enrollment
                            ? app(\App\Services\IdCards\StudentIdLink::class)->url($student->enrollment)
                            : $student->admission_no;
                    @endphp

                    @if ($side === 'front' || $side === 'both')
                        {{-- FRONT SIDE: Standard CR80 Vertical Card (54mm x 85.6mm) --}}
                        <div class="id-card relative w-[54mm] h-[85.6mm] bg-white border border-slate-300 rounded-[2.5mm] overflow-hidden shadow-2xs flex flex-col justify-between text-ink select-none box-border">
                            {{-- Header --}}
                            <div class="bg-primary text-white p-1 text-center">
                                <h2 class="text-[9px] font-extrabold uppercase tracking-wide leading-tight truncate">{{ current_school()->name }}</h2>
                                @if (setting('school_address'))
                                    <p class="text-[6px] opacity-80 leading-none truncate">{{ setting('school_address') }}</p>
                                @endif
                                <div class="mt-0.5 inline-block bg-amber-400 text-slate-900 text-[6px] font-extrabold px-1.5 py-0.2 rounded-sm uppercase tracking-wider">
                                    {{ __('STUDENT IDENTITY CARD') }}
                                </div>
                            </div>

                            {{-- Student Photo & QR Code --}}
                            <div class="flex items-center justify-between px-2 pt-1 gap-1.5">
                                <div class="w-13 h-15 rounded border border-slate-300 overflow-hidden bg-slate-50 flex items-center justify-center shrink-0">
                                    @if ($student->photoUrl())
                                        <img src="{{ $student->photoUrl() }}" alt="{{ $student->fullName() }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-sm font-bold text-slate-400">{{ mb_substr($student->first_name, 0, 1) }}</span>
                                    @endif
                                </div>
                                <div class="shrink-0 bg-white p-0.5 border border-slate-200 rounded">
                                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(38)->margin(0)->generate($qrPayload) !!}
                                </div>
                            </div>

                            {{-- Student Name Banner --}}
                            <div class="px-2 mt-0.5">
                                <div class="bg-slate-100 rounded px-1 py-0.5 text-center">
                                    <h3 class="text-[9px] font-extrabold text-ink leading-tight truncate">{{ $student->fullName() }}</h3>
                                    @if ($student->name_np)
                                        <p class="text-[7px] text-muted leading-none truncate" lang="ne">{{ $student->name_np }}</p>
                                    @endif
                                </div>
                            </div>

                            {{-- Details Table --}}
                            <div class="px-2 text-[6.8px] leading-tight space-y-0.5">
                                <div class="flex justify-between border-b border-slate-100 pb-0.2">
                                    <span class="text-slate-500">{{ __('Class & Sec:') }}</span>
                                    <strong class="text-ink">{{ $student->enrollment?->section?->label() ?? '—' }}</strong>
                                </div>
                                <div class="flex justify-between border-b border-slate-100 pb-0.2">
                                    <span class="text-slate-500">{{ __('Roll No:') }}</span>
                                    <strong class="text-ink">{{ $student->enrollment?->roll_no ?? '—' }}</strong>
                                </div>
                                <div class="flex justify-between border-b border-slate-100 pb-0.2">
                                    <span class="text-slate-500">{{ __('Admission No:') }}</span>
                                    <strong class="font-mono text-ink">{{ $student->admission_no }}</strong>
                                </div>
                                <div class="flex justify-between border-b border-slate-100 pb-0.2">
                                    <span class="text-slate-500">{{ __('DOB (BS):') }}</span>
                                    <strong class="text-ink">{{ $student->date_of_birth ? \App\Support\NepaliDate::bs($student->date_of_birth, 'Y-m-d') : '—' }}</strong>
                                </div>
                                @if ($student->blood_group)
                                    <div class="flex justify-between border-b border-slate-100 pb-0.2">
                                        <span class="text-slate-500">{{ __('Blood Group:') }}</span>
                                        <strong class="text-rose-600 font-extrabold">{{ $student->blood_group }}</strong>
                                    </div>
                                @endif
                                @if ($student->emis_no)
                                    <div class="flex justify-between border-b border-slate-100 pb-0.2">
                                        <span class="text-slate-500">{{ __('IEMIS Code:') }}</span>
                                        <strong class="font-mono text-ink">{{ $student->emis_no }}</strong>
                                    </div>
                                @endif
                                @if ($guardian)
                                    <div class="flex justify-between">
                                        <span class="text-slate-500 truncate max-w-22">{{ __('Guardian: :name', ['name' => $guardian->name]) }}</span>
                                        <strong class="font-mono text-[6px]">{{ $guardian->phone }}</strong>
                                    </div>
                                @endif
                            </div>

                            {{-- Footer Signature & Validity --}}
                            <div class="bg-slate-50 border-t border-slate-200 px-2 py-0.5 flex items-center justify-between text-[5.8px]">
                                <div>
                                    <span class="block text-slate-500 leading-none">{{ __('Valid Year:') }}</span>
                                    <strong class="text-primary font-bold leading-none">{{ __(':year BS', ['year' => $year?->name]) }}</strong>
                                </div>
                                <div class="text-center">
                                    <div class="h-2 border-b border-dashed border-slate-400 w-11 mb-0.5"></div>
                                    <span class="text-[5px] text-slate-500 uppercase tracking-tighter">{{ __('Principal') }}</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($side === 'back' || $side === 'both')
                        {{-- BACK SIDE: Rules, emergency contact, instructions --}}
                        <div class="id-card relative w-[54mm] h-[85.6mm] bg-white border border-slate-300 rounded-[2.5mm] overflow-hidden shadow-2xs flex flex-col justify-between text-ink select-none box-border p-2">
                            <div>
                                <div class="text-center border-b border-slate-200 pb-1 mb-1.5">
                                    <h4 class="text-[7.5px] font-extrabold uppercase text-primary">{{ __('Instructions & Rules') }}</h4>
                                    <p class="text-[5.5px] text-muted">विद्यार्थी परिचय पत्र सम्बन्धी नियमहरू</p>
                                </div>
                                <ul class="text-[5.8px] text-slate-700 space-y-1 list-disc list-inside leading-tight">
                                    <li>{{ __('This card is mandatory for school entry, exams, and library access.') }}</li>
                                    <li>{{ __('This card is non-transferable and must be carried at all times.') }}</li>
                                    <li>{{ __('Loss of card must be reported immediately to school administration.') }}</li>
                                    <li>{{ __('A replacement card will be issued upon payment of the duplicate fee.') }}</li>
                                    <li>{{ __('If found, please return to the school administration office or contact below.') }}</li>
                                </ul>
                            </div>

                            <div class="border-t border-slate-200 pt-1 text-[6px] text-center space-y-0.5">
                                <p class="font-bold text-ink">{{ current_school()->name }}</p>
                                @if (setting('school_address'))
                                    <p class="text-muted text-[5.5px]">{{ setting('school_address') }}</p>
                                @endif
                                @if (setting('school_phone'))
                                    <p class="font-mono text-primary font-semibold">{{ __('Tel: :phone', ['phone' => setting('school_phone')]) }}</p>
                                @endif
                                @if (setting('school_email'))
                                    <p class="text-[5.5px] text-muted">{{ setting('school_email') }}</p>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif
@endsection
