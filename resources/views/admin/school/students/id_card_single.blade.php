@extends('layouts.admin')

@section('title', __('ID Card: :name', ['name' => $student->fullName()]))
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => __('Students'), 'url' => route('admin.students.index')],
        ['label' => $student->fullName(), 'url' => route('admin.students.show', $student)],
        ['label' => __('ID Card')]
    ]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 print:hidden">
        <div>
            <h1 class="text-xl font-bold text-ink">{{ __('Student ID Card: :name', ['name' => $student->fullName()]) }}</h1>
            <p class="text-sm text-muted">{{ __('Front and Back cards ready for PVC lanyard printing.') }}</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="window.print()" class="btn btn-primary">
                <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                <span>{{ __('Print ID Card') }}</span>
            </button>
            <a href="{{ route('admin.students.show', $student) }}" class="btn btn-secondary">{{ __('Back to student') }}</a>
        </div>
    </div>

    @php
        $guardian = $student->primaryGuardian();
    @endphp

    <div class="flex flex-wrap gap-8 justify-center p-6 bg-slate-100 rounded-(--radius-card) print:bg-white print:p-0">
        {{-- FRONT SIDE (Portrait CR80) --}}
        <div>
            <span class="block text-xs font-semibold text-muted text-center mb-2 uppercase tracking-wider print:hidden">{{ __('Front Side') }}</span>
            <div class="id-card relative w-[54mm] h-[85.6mm] bg-white border border-slate-300 rounded-[3mm] overflow-hidden shadow-md flex flex-col justify-between text-ink select-none box-border print:shadow-none print:border-slate-400">
                {{-- Header --}}
                <div class="bg-brand text-white p-2 text-center">
                    <h2 class="text-[9.5px] font-extrabold uppercase tracking-wide leading-tight truncate">{{ current_school()->name }}</h2>
                    @if (setting('school_address'))
                        <p class="text-[7px] opacity-80 leading-none truncate mt-0.5">{{ setting('school_address') }}</p>
                    @endif
                    <div class="mt-1 inline-block bg-gold text-brand-900 text-[7px] font-bold px-2 py-0.5 rounded-sm uppercase tracking-wider">
                        {{ __('STUDENT IDENTITY CARD') }}
                    </div>
                </div>

                {{-- Photo --}}
                <div class="flex flex-col items-center mt-1 px-2">
                    <div class="w-16 h-20 rounded border border-slate-300 overflow-hidden bg-slate-100 flex items-center justify-center">
                        @if ($student->photoUrl())
                            <img src="{{ $student->photoUrl() }}" alt="{{ $student->fullName() }}" class="w-full h-full object-cover">
                        @else
                            <span class="text-xl font-bold text-slate-400">{{ mb_substr($student->first_name, 0, 1) }}</span>
                        @endif
                    </div>
                    <h3 class="text-[10px] font-bold text-ink mt-1.5 text-center leading-tight truncate w-full">{{ $student->fullName() }}</h3>
                    @if ($student->name_np)
                        <p class="text-[8px] text-muted text-center leading-none truncate w-full" lang="ne">{{ $student->name_np }}</p>
                    @endif
                </div>

                {{-- Details --}}
                <div class="px-3 text-[7.5px] leading-tight space-y-0.5">
                    <div class="flex justify-between border-b border-slate-100 pb-0.5">
                        <span class="text-slate-500">{{ __('Class & Sec:') }}</span>
                        <strong class="text-ink">{{ $enrollment?->section?->label() ?? '—' }}</strong>
                    </div>
                    <div class="flex justify-between border-b border-slate-100 pb-0.5">
                        <span class="text-slate-500">{{ __('Roll No:') }}</span>
                        <strong class="text-ink">{{ $enrollment?->roll_no ?? '—' }}</strong>
                    </div>
                    <div class="flex justify-between border-b border-slate-100 pb-0.5">
                        <span class="text-slate-500">{{ __('Adm. No:') }}</span>
                        <strong class="font-mono text-ink">{{ $student->admission_no }}</strong>
                    </div>
                    <div class="flex justify-between border-b border-slate-100 pb-0.5">
                        <span class="text-slate-500">{{ __('DOB (BS):') }}</span>
                        <strong class="text-ink">{{ $student->date_of_birth ? \App\Support\NepaliDate::bs($student->date_of_birth, 'Y-m-d') : '—' }}</strong>
                    </div>
                    @if ($student->blood_group)
                        <div class="flex justify-between border-b border-slate-100 pb-0.5">
                            <span class="text-slate-500">{{ __('Blood Group:') }}</span>
                            <strong class="text-rose-600 font-extrabold">{{ $student->blood_group }}</strong>
                        </div>
                    @endif
                    @if ($guardian)
                        <div class="flex justify-between">
                            <span class="text-slate-500 truncate max-w-24">{{ __('Parent: :name', ['name' => $guardian->name]) }}</span>
                            <strong class="font-mono text-[7px]">{{ $guardian->phone }}</strong>
                        </div>
                    @endif
                </div>

                {{-- Footer --}}
                <div class="bg-slate-50 border-t border-slate-200 px-2.5 py-1 flex items-center justify-between text-[6.5px]">
                    <div>
                        <span class="block text-slate-500">{{ __('Valid:') }}</span>
                        <strong class="text-brand font-bold">{{ __(':year BS', ['year' => $year?->name]) }}</strong>
                    </div>
                    @if ($enrollment)
                        <div class="h-[11mm] w-[11mm]" title="{{ __('Scan to verify') }}">
                            {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(42)->margin(0)->generate(app(\App\Services\IdCards\StudentIdLink::class)->url($enrollment)) !!}
                        </div>
                    @endif
                    <div class="text-center">
                        <div class="h-3 border-b border-dashed border-slate-400 w-12 mb-0.5"></div>
                        <span class="text-[6px] text-slate-500 uppercase">{{ __('Principal') }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- BACK SIDE (Portrait CR80) --}}
        <div>
            <span class="block text-xs font-semibold text-muted text-center mb-2 uppercase tracking-wider print:hidden">{{ __('Back Side') }}</span>
            <div class="id-card relative w-[54mm] h-[85.6mm] bg-white border border-slate-300 rounded-[3mm] overflow-hidden shadow-md flex flex-col justify-between text-ink select-none box-border p-3 print:shadow-none print:border-slate-400">
                <div>
                    <div class="text-center border-b border-slate-200 pb-2">
                        <h4 class="text-[8px] font-bold uppercase text-slate-700">{{ __('Terms & Instructions') }}</h4>
                    </div>
                    <ul class="mt-2 text-[6.5px] text-slate-600 space-y-1 list-disc list-inside">
                        <li>{{ __('This card is strictly non-transferable and must be worn within school premises.') }}</li>
                        <li>{{ __('Loss of this card must be reported to the school administration immediately.') }}</li>
                        <li>{{ __('In emergency or accident, please contact the guardian or the school office.') }}</li>
                    </ul>
                </div>

                <div class="space-y-1.5 text-[7px] border-t border-slate-200 pt-2">
                    @if ($student->address)
                        <div>
                            <span class="text-slate-500 block text-[6px]">{{ __('Permanent Address:') }}</span>
                            <strong class="text-ink">{{ $student->address }}</strong>
                        </div>
                    @endif
                    <div>
                        <span class="text-slate-500 block text-[6px]">{{ __('School Contact Phone:') }}</span>
                        <strong class="text-ink font-mono">{{ setting('school_phone') ?: '—' }}</strong>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-[6px]">{{ __('Emergency Mobile:') }}</span>
                        <strong class="text-ink font-mono">{{ $guardian?->phone ?: setting('school_phone') }}</strong>
                    </div>
                </div>

                <div class="text-center bg-slate-50 p-1.5 rounded text-[6px] text-slate-500">
                    {{ __('If found, please return to:') }}<br>
                    <strong class="text-ink">{{ current_school()->name }}</strong>
                </div>
            </div>
        </div>
    </div>
@endsection
