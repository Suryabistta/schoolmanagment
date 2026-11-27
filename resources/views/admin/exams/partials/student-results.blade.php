{{-- Published exam results on the student profile (admins only). Expects $student with enrollments loaded. --}}
@can('manage-exams')
    @php
        $examTerms = \App\Models\ExamTerm::published()->whereIn('academic_year_id', $student->enrollments->pluck('academic_year_id'))->ordered()->get()->groupBy('academic_year_id');
    @endphp
    <section class="card p-5" aria-labelledby="h-exam-results">
        <h2 id="h-exam-results" class="card-title mb-1">{{ __('Exam results') }}</h2>
        @if ($examTerms->isEmpty())
            <p class="mt-3 text-sm text-muted">{{ __('No published results yet.') }}</p>
        @else
            <ul class="divide-y divide-line-soft text-sm">
                @foreach ($student->enrollments as $enrollment)
                    @foreach ($examTerms[$enrollment->academic_year_id] ?? [] as $examTerm)
                        <li class="flex items-center justify-between gap-4 py-3 last:pb-0">
                            <span class="text-ink">{{ $enrollment->academicYear->name }} · {{ $examTerm->name }}</span>
                            <a href="{{ route('admin.exams.results.marksheet', [$enrollment, 'term' => $examTerm->id]) }}" target="_blank" class="link-action">{{ __('Marksheet') }}</a>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        @endif
    </section>
@endcan
