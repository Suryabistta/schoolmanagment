@extends('layouts.admin')

@section('title', 'Faculty & Staff ID Cards (Batch Print)')
@section('breadcrumbs')
    <x-admin.crumbs :items="[['label' => 'Staff Directory', 'url' => route('admin.staff.index')], ['label' => 'Staff ID Cards']]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 print:hidden">
        <div>
            <h1 class="text-xl font-bold text-ink">Print Faculty & Staff ID Cards</h1>
            <p class="text-sm text-muted">Formatted for standard A4 sheet printing (10 cards per A4 page in 2×5 portrait or 5×2 landscape) with dashed crop lines.</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="window.print()" class="btn btn-primary">
                <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                <span>Print 10-Card Sheet</span>
            </button>
            <a href="{{ route('admin.staff.index') }}" class="btn btn-secondary">Back to staff</a>
        </div>
    </div>

    {{-- Filter Panel (Hidden when printing) --}}
    <div class="card mb-6 p-4 print:hidden" x-data="{
        selectAll: false,
        selectedCount: 0,
        updateCount() {
            this.selectedCount = document.querySelectorAll('.staff-checkbox:checked').length;
        },
        toggleAll(val) {
            document.querySelectorAll('.staff-checkbox').forEach(cb => cb.checked = val);
            this.updateCount();
        }
    }">
        <form method="GET" action="{{ route('admin.staff.id-cards') }}" id="filterForm" class="flex flex-wrap items-end gap-3 mb-4">
            <div class="w-auto">
                <label for="dept-select" class="form-label text-xs">Department</label>
                <select id="dept-select" name="department" onchange="this.form.submit()" class="form-select text-xs w-auto">
                    <option value="">All Departments</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept }}" @selected($selectedDepartment === $dept)>{{ $dept }}</option>
                    @endforeach
                </select>
            </div>
            <div class="w-auto">
                <label for="layout-select" class="form-label text-xs">Orientation</label>
                <select id="layout-select" name="layout" onchange="this.form.submit()" class="form-select text-xs w-auto">
                    <option value="portrait" @selected($layout === 'portrait')>Portrait (2 × 5 Grid = 10 Cards)</option>
                    <option value="landscape" @selected($layout === 'landscape')>Landscape (5 × 2 Grid = 10 Cards)</option>
                </select>
            </div>
            <div class="w-auto">
                <label for="side-select" class="form-label text-xs">Card Side</label>
                <select id="side-select" name="side" onchange="this.form.submit()" class="form-select text-xs w-auto">
                    <option value="front" @selected($side === 'front')>Front Side (Photo & Info)</option>
                    <option value="back" @selected($side === 'back')>Back Side (Rules & Emergency)</option>
                    <option value="both" @selected($side === 'both')>Both (Front & Back)</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-secondary text-xs">Filter</button>
            </div>
        </form>

        @if ($staffList->isNotEmpty())
            <div class="flex items-center justify-between border-t border-border pt-3 text-xs">
                <div class="flex items-center gap-3">
                    <label class="inline-flex items-center gap-2 cursor-pointer font-medium text-ink">
                        <input type="checkbox" x-model="selectAll" @change="toggleAll(selectAll)" class="rounded border-slate-300">
                        <span>Select All ({{ $staffList->count() }})</span>
                    </label>
                    <span class="text-muted" x-show="selectedCount > 0" x-text="selectedCount + ' selected for printing'"></span>
                </div>
                <div>
                    <button type="button" @click="window.print()" class="btn btn-primary text-xs">
                        <x-heroicon-o-printer class="size-3.5 inline mr-1" />
                        <span>Print Sheet</span>
                    </button>
                </div>
            </div>
        @endif
    </div>

    @if ($staffList->isEmpty())
        <x-admin.empty title="No active staff members found" icon="briefcase">
            No active staff records found matching the filter criteria.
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
                @foreach ($staffList as $staff)
                    @php
                        $qrPayload = json_encode([
                            'type' => 'staff',
                            'id' => $staff->id,
                            'name' => $staff->name,
                            'designation' => $staff->designation ?? 'Teacher',
                            'dept' => $staff->department ?? 'Academic',
                            'phone' => $staff->phone ?? '',
                        ]);
                    @endphp

                    @if ($side === 'front' || $side === 'both')
                        {{-- FRONT SIDE: Standard CR80 Vertical Card (54mm x 85.6mm) --}}
                        <div class="id-card relative w-[54mm] h-[85.6mm] bg-white border border-slate-300 rounded-[2.5mm] overflow-hidden shadow-2xs flex flex-col justify-between text-ink select-none box-border">
                            {{-- Header --}}
                            <div class="bg-slate-900 text-white p-1 text-center">
                                <h2 class="text-[9px] font-extrabold uppercase tracking-wide leading-tight truncate">{{ current_school()->name }}</h2>
                                @if (setting('school_address'))
                                    <p class="text-[6px] opacity-80 leading-none truncate">{{ setting('school_address') }}</p>
                                @endif
                                <div class="mt-0.5 inline-block bg-primary text-white text-[6px] font-extrabold px-1.5 py-0.2 rounded-sm uppercase tracking-wider">
                                    STAFF IDENTITY CARD
                                </div>
                            </div>

                            {{-- Photo & QR Code --}}
                            <div class="flex items-center justify-between px-2 pt-1 gap-1.5">
                                <div class="w-13 h-15 rounded border border-slate-300 overflow-hidden bg-slate-50 flex items-center justify-center shrink-0">
                                    @if ($staff->teacherProfile?->photo)
                                        <img src="{{ \App\Services\MediaService::url($staff->teacherProfile->photo) }}" alt="{{ $staff->name }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-sm font-bold text-slate-400">{{ mb_substr($staff->name, 0, 1) }}</span>
                                    @endif
                                </div>
                                <div class="shrink-0 bg-white p-0.5 border border-slate-200 rounded">
                                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(38)->margin(0)->generate($qrPayload) !!}
                                </div>
                            </div>

                            {{-- Name Banner --}}
                            <div class="px-2 mt-0.5">
                                <div class="bg-slate-100 rounded px-1 py-0.5 text-center">
                                    <h3 class="text-[9px] font-extrabold text-ink leading-tight truncate">{{ $staff->name }}</h3>
                                    <p class="text-[7px] text-primary font-bold leading-none truncate">{{ $staff->designation ?? 'Faculty Member' }}</p>
                                </div>
                            </div>

                            {{-- Details Table --}}
                            <div class="px-2 text-[6.8px] leading-tight space-y-0.5">
                                <div class="flex justify-between border-b border-slate-100 pb-0.2">
                                    <span class="text-slate-500">Department:</span>
                                    <strong class="text-ink">{{ $staff->department ?? 'Academic' }}</strong>
                                </div>
                                <div class="flex justify-between border-b border-slate-100 pb-0.2">
                                    <span class="text-slate-500">Employee ID:</span>
                                    <strong class="font-mono text-ink">EMP-{{ str_pad($staff->id, 4, '0', STR_PAD_LEFT) }}</strong>
                                </div>
                                @if ($staff->phone)
                                    <div class="flex justify-between border-b border-slate-100 pb-0.2">
                                        <span class="text-slate-500">Contact Phone:</span>
                                        <strong class="font-mono text-ink">{{ $staff->phone }}</strong>
                                    </div>
                                @endif
                                @if ($staff->email)
                                    <div class="flex justify-between border-b border-slate-100 pb-0.2">
                                        <span class="text-slate-500">Email:</span>
                                        <span class="font-mono text-ink text-[6px] truncate max-w-28">{{ $staff->email }}</span>
                                    </div>
                                @endif
                                @if ($staff->joined_on)
                                    <div class="flex justify-between border-b border-slate-100 pb-0.2">
                                        <span class="text-slate-500">Joined Date:</span>
                                        <strong class="text-ink">{{ \App\Support\NepaliDate::bs($staff->joined_on, 'Y-m-d') }} BS</strong>
                                    </div>
                                @endif
                            </div>

                            {{-- Footer Signature & Validity --}}
                            <div class="bg-slate-50 border-t border-slate-200 px-2 py-0.5 flex items-center justify-between text-[5.8px]">
                                <div>
                                    <span class="block text-slate-500 leading-none">Status:</span>
                                    <strong class="text-emerald-700 font-bold leading-none">Official Faculty</strong>
                                </div>
                                <div class="text-center">
                                    <div class="h-2 border-b border-dashed border-slate-400 w-11 mb-0.5"></div>
                                    <span class="text-[5px] text-slate-500 uppercase tracking-tighter">Director / Principal</span>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($side === 'back' || $side === 'both')
                        {{-- BACK SIDE: Staff instructions & emergency rules --}}
                        <div class="id-card relative w-[54mm] h-[85.6mm] bg-white border border-slate-300 rounded-[2.5mm] overflow-hidden shadow-2xs flex flex-col justify-between text-ink select-none box-border p-2">
                            <div>
                                <div class="text-center border-b border-slate-200 pb-1 mb-1.5">
                                    <h4 class="text-[7.5px] font-extrabold uppercase text-slate-900">Faculty & Staff Card Rules</h4>
                                    <p class="text-[5.5px] text-muted">शिक्षक तथा कर्मचारी परिचय पत्र</p>
                                </div>
                                <ul class="text-[5.8px] text-slate-700 space-y-1 list-disc list-inside leading-tight">
                                    <li>This card certifies the holder as authorized staff of the institution.</li>
                                    <li>Must be displayed visibly on school premises and official functions.</li>
                                    <li>Must be surrendered upon resignation, retirement, or termination.</li>
                                    <li>If lost or found, please return to the school administration office.</li>
                                </ul>
                            </div>

                            <div class="border-t border-slate-200 pt-1 text-[6px] text-center space-y-0.5">
                                <p class="font-bold text-ink">{{ current_school()->name }}</p>
                                @if (setting('school_address'))
                                    <p class="text-muted text-[5.5px]">{{ setting('school_address') }}</p>
                                @endif
                                @if (setting('school_phone'))
                                    <p class="font-mono text-primary font-semibold">Tel: {{ setting('school_phone') }}</p>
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
