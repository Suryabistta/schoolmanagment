{{-- Attendance summary on the student profile. Expects $student. --}}
@php $attendanceSummary = app(\App\Services\Attendance\AttendanceService::class)->studentSummary($student); @endphp
<section class="card p-5" aria-labelledby="h-attendance">
    <h2 id="h-attendance" class="card-title mb-1">{{ __('Attendance') }}</h2>
    @if (! $attendanceSummary)
        <p class="mt-3 text-sm text-muted">{{ __('No attendance recorded yet.') }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full min-w-[30rem] text-left text-sm">
                <thead class="border-b border-line-soft text-xs text-muted"><tr>@foreach ([__('Year'), __('Class'), __('Present'), __('Late'), __('Absent'), __('Leave'), __('Attendance')] as $h)<th class="py-3 font-medium {{ $loop->index > 1 ? 'pl-3 text-right' : 'pr-3' }}">{{ $h }}</th>@endforeach</tr></thead>
                <tbody class="divide-y divide-line-soft">
                    @foreach ($attendanceSummary as $row)
                        <tr>
                            <td class="py-3 pr-3">{{ $row['year'] }}</td>
                            <td class="py-3 pr-3">{{ $row['section'] }}</td>
                            <td class="py-3 pl-3 text-right tabular-nums">{{ $row['totals']['present'] }}</td>
                            <td class="py-3 pl-3 text-right tabular-nums">{{ $row['totals']['late'] }}</td>
                            <td class="py-3 pl-3 text-right tabular-nums">{{ $row['totals']['absent'] }}</td>
                            <td class="py-3 pl-3 text-right tabular-nums">{{ $row['totals']['leave'] }}</td>
                            <td class="py-3 pl-3 text-right font-medium tabular-nums text-ink">{{ $row['percent'] !== null ? $row['percent'].'%' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
