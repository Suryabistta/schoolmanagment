{{-- Published exam results on the student profile (admins only). Expects $student with enrollments loaded. --}}
@can('manage-exams')
    @php
        $examTerms = \App\Models\ExamTerm::published()->whereIn('academic_year_id', $student->enrollments->pluck('academic_year_id'))->ordered()->get()->groupBy('academic_year_id');
    @endphp
    <section class="panel p-5 sm:p-6" aria-labelledby="h-exam-results">
        <h2 id="h-exam-results" class="mb-4 font-semibold text-ink">{{ __('Exam results') }}</h2>
        @if ($examTerms->isEmpty())
            <p class="text-sm text-muted">{{ __('No published results yet.') }}</p>
        @else
            <ul class="divide-y divide-line text-sm">
                @foreach ($student->enrollments as $enrollment)
                    @foreach ($examTerms[$enrollment->academic_year_id] ?? [] as $examTerm)
                        <li class="flex items-center justify-between py-2">
                            <span>{{ $enrollment->academicYear->name }} · {{ $examTerm->name }}</span>
                            <a href="{{ route('admin.exams.results.marksheet', [$enrollment, 'term' => $examTerm->id]) }}" target="_blank" class="text-link hover:underline">{{ __('Marksheet') }}</a>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        @endif
    </section>
@endcan
