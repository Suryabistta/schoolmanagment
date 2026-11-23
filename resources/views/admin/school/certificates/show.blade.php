@extends('layouts.admin')

@section('title', $certificate->certificate_no . ' - ' . $certificate->typeLabel())
@section('breadcrumbs')
    <x-admin.crumbs :items="[
        ['label' => 'Students', 'url' => route('admin.students.index')],
        ['label' => $student->fullName(), 'url' => route('admin.students.show', $student)],
        ['label' => 'Certificates', 'url' => route('admin.students.certificates.index', $student)],
        ['label' => $certificate->certificate_no]
    ]" />
@endsection

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4 print:hidden">
        <div>
            <h1 class="text-xl font-bold text-ink">Certificate #{{ $certificate->certificate_no }}</h1>
            <p class="text-sm text-muted">{{ $certificate->typeLabel() }} · Issued on {{ $certificate->bs_date }} BS ({{ $certificate->issued_on->format('Y-m-d') }} AD)</p>
        </div>
        <div class="flex items-center gap-3">
            <button type="button" onclick="window.print()" class="btn btn-primary">
                <x-heroicon-o-printer class="size-4" aria-hidden="true" />
                <span>Print Certificate</span>
            </button>
            <a href="{{ route('admin.students.certificates.index', $student) }}" class="btn btn-secondary">Back to certificates</a>
        </div>
    </div>

    @php
        $father = $student->guardians->first(fn ($g) => $g->pivot->relation === 'father')?->name ?? '—';
        $mother = $student->guardians->first(fn ($g) => $g->pivot->relation === 'mother')?->name ?? '—';
        $dobBs = $student->date_of_birth ? (\App\Support\NepaliDate::bs($student->date_of_birth) ?? '—') : '—';
        $dobAd = $student->date_of_birth ? $student->date_of_birth->format('d M, Y') : '—';
        $pronoun = ($student->gender?->value ?? $student->gender) === 'female' ? 'She' : 'He';
        $possessive = ($student->gender?->value ?? $student->gender) === 'female' ? 'Her' : 'His';
        $title = ($student->gender?->value ?? $student->gender) === 'female' ? 'Ms.' : 'Mr.';
    @endphp

    <style>
        @media print {
            body {
                background: white !important;
            }
            .print\\:hidden, header, aside, nav, footer {
                display: none !important;
            }
            @page {
                size: A4 landscape;
                margin: 10mm;
            }
            .certificate-container {
                width: 100% !important;
                max-width: none !important;
                border: 4px double #1e3a8a !important;
                box-shadow: none !important;
                padding: 12mm 15mm !important;
            }
        }
    </style>

    {{-- Certificate Container (Ornate Border) --}}
    <div class="certificate-container mx-auto max-w-4xl bg-white p-8 sm:p-12 rounded-(--radius-card) border-4 border-double border-brand-900 shadow-lg text-ink select-none relative overflow-hidden">
        {{-- Watermark background --}}
        <div class="absolute inset-0 flex items-center justify-center opacity-[0.03] pointer-events-none" aria-hidden="true">
            <span class="text-9xl font-extrabold uppercase text-brand-900">{{ current_school()->name }}</span>
        </div>

        {{-- Top Serial & Date Row --}}
        <div class="flex justify-between items-center text-xs text-muted mb-4 border-b border-line pb-2">
            <div>
                <span>Ref / Serial No: </span>
                <strong class="font-mono text-ink text-sm">{{ $certificate->certificate_no }}</strong>
            </div>
            <div class="text-right">
                <p>Date: <strong class="text-ink">{{ $certificate->bs_date }} BS</strong> ({{ $certificate->issued_on->format('Y-m-d') }} AD)</p>
            </div>
        </div>

        {{-- School Header --}}
        <div class="text-center relative">
            @if ($student->photoUrl())
                <div class="absolute right-0 top-0 w-24 h-28 border-2 border-slate-300 rounded p-0.5 bg-white">
                    <img src="{{ $student->photoUrl() }}" alt="{{ $student->fullName() }}" class="w-full h-full object-cover">
                    <div class="absolute -bottom-2 -left-2 size-8 rounded-full border border-dashed border-slate-400 bg-white/80 flex items-center justify-center text-[7px] text-muted">SEAL</div>
                </div>
            @endif

            <p class="text-[11px] font-semibold tracking-wider text-muted uppercase">Government of Nepal · Ministry of Education, Science & Technology</p>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-brand-900 uppercase tracking-tight mt-1">{{ current_school()->name }}</h1>
            @if (setting('school_address'))
                <p class="text-sm text-muted mt-1">{{ setting('school_address') }}</p>
            @endif
            @if (setting('school_phone') || setting('school_email'))
                <p class="text-xs text-muted">
                    @if (setting('school_phone')) Tel: {{ setting('school_phone') }} @endif
                    @if (setting('school_email')) · Email: {{ setting('school_email') }} @endif
                </p>
            @endif

            {{-- Certificate Title Badge --}}
            <div class="mt-6 inline-block border-y-2 border-brand-900 py-1.5 px-8">
                <h2 class="text-xl sm:text-2xl font-black uppercase tracking-wider text-brand-900">
                    @if ($certificate->type === 'character')
                        चारित्रिक प्रमाणपत्र · CHARACTER CERTIFICATE
                    @elseif ($certificate->type === 'transfer')
                        स्थानान्तरण प्रमाणपत्र · TRANSFER CERTIFICATE
                    @else
                        अध्ययनरत सिफारिस पत्र · BONAFIDE CERTIFICATE
                    @endif
                </h2>
            </div>
        </div>

        {{-- Body Certification Text --}}
        <div class="mt-8 space-y-4 text-justify leading-relaxed text-sm sm:text-base text-ink font-serif">
            @if ($certificate->type === 'character')
                <p>
                    This is to certify that <strong>{{ $title }} {{ $student->fullName() }}</strong>
                    @if ($student->name_np) (<span lang="ne">{{ $student->name_np }}</span>) @endif,
                    Son / Daughter of <strong>Mr. {{ $father }}</strong> and <strong>Mrs. {{ $mother }}</strong>,
                    permanent resident of <strong>{{ $student->address ?: 'Nepal' }}</strong>,
                    was a bonafide student of this school.
                </p>
                <p>
                    According to the official admission register of this institution, {{ strtolower($possessive) }} date of birth is
                    <strong>{{ $dobBs }} BS</strong> (corresponding to <strong>{{ $dobAd }} AD</strong>).
                    {{ $possessive }} Admission Number is <strong class="font-mono">{{ $student->admission_no }}</strong>.
                </p>
                <p>
                    {{ $pronoun }} completed / appeared in <strong>{{ $certificate->class_name ?: 'Secondary Education' }}</strong>
                    in the academic session <strong>{{ $certificate->academicYear?->name ?? (\App\Services\Fees\BsCalendar::parts($certificate->created_at ?? today())[0] ?? '') }} BS</strong>
                    @if ($certificate->gpa)
                        securing a GPA / Grade of <strong>{{ $certificate->gpa }}</strong>
                    @endif.
                </p>
                <p>
                    To the best of our knowledge, {{ strtolower($pronoun) }} bears a <strong>{{ $certificate->conduct }}</strong> moral conduct and character during {{ strtolower($possessive) }} stay in this school. We know of nothing against {{ strtolower($possessive) }} moral standing.
                </p>
                @if ($certificate->remarks)
                    <p class="italic text-sm text-slate-700">Remarks: {{ $certificate->remarks }}</p>
                @endif
                <p>We wish {{ strtolower($possessive) }} every success in future academic pursuits and life.</p>

            @elseif ($certificate->type === 'transfer')
                <p>
                    This is to certify that <strong>{{ $title }} {{ $student->fullName() }}</strong>
                    (Admission No: <strong class="font-mono">{{ $student->admission_no }}</strong>),
                    child of <strong>Mr. {{ $father }}</strong> and <strong>Mrs. {{ $mother }}</strong>,
                    was enrolled in this institution from <strong>{{ \App\Support\NepaliDate::format($student->admitted_on) }}</strong>
                    and left the school on <strong>{{ $certificate->bs_date }} BS</strong>.
                </p>
                <p>
                    {{ $pronoun }} was studying in / passed <strong>{{ $certificate->class_name ?: 'Current Grade' }}</strong>.
                    All school fees and dues have been fully cleared up to the date of departure.
                </p>
                <p>
                    <strong>Reason for leaving:</strong> {{ $certificate->reason_for_leaving ?: 'On parent\'s request.' }}<br>
                    <strong>Conduct & Behavior:</strong> {{ $certificate->conduct }}.
                </p>
                <p>The School has no objection to {{ strtolower($possessive) }} admission to any recognized educational institution.</p>

            @else
                {{-- Bonafide / Recommendation --}}
                <p>
                    This is to certify that <strong>{{ $title }} {{ $student->fullName() }}</strong>
                    (Admission No: <strong class="font-mono">{{ $student->admission_no }}</strong>),
                    child of <strong>Mr. {{ $father }}</strong> and <strong>Mrs. {{ $mother }}</strong>,
                    resident of <strong>{{ $student->address ?: 'Nepal' }}</strong>,
                    is a bonafide student of this institution currently studying in
                    <strong>{{ $certificate->class_name ?: 'Current Grade' }}</strong>
                    during the academic year <strong>{{ $certificate->academicYear?->name ?? (\App\Services\Fees\BsCalendar::parts($certificate->created_at ?? today())[0] ?? '') }} BS</strong>.
                </p>
                <p>
                    According to school records, {{ strtolower($possessive) }} date of birth is <strong>{{ $dobBs }} BS</strong> ({{ $dobAd }} AD).
                </p>
                @if ($certificate->remarks)
                    <p>{{ $certificate->remarks }}</p>
                @else
                    <p>This certificate is issued upon the request of the guardian for official purposes.</p>
                @endif
            @endif
        </div>

        {{-- Signatures Footer --}}
        <div class="mt-16 grid grid-cols-1 gap-8 border-t border-line pt-8 text-center text-xs sm:grid-cols-3 print:grid-cols-3">
            <div>
                <div class="h-10"></div>
                <div class="border-t border-slate-400 w-32 mx-auto pt-1 font-semibold text-ink">
                    Prepared By
                </div>
            </div>
            <div>
                <div class="size-16 rounded-full border-2 border-dashed border-slate-300 mx-auto flex items-center justify-center text-[9px] text-muted uppercase tracking-wider">
                    School Seal
                </div>
                <span class="text-[10px] text-muted">Institutional Stamp</span>
            </div>
            <div>
                <div class="h-10"></div>
                <div class="border-t border-slate-400 w-32 mx-auto pt-1 font-semibold text-ink">
                    Head Teacher / Principal
                </div>
            </div>
        </div>
    </div>
@endsection
