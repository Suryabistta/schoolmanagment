{{-- Attendance summary on the student profile. Expects $student. --}}
@php $attendanceSummary = app(\App\Services\Attendance\AttendanceService::class)->studentSummary($student); @endphp
<section class="panel p-5 sm:p-6" aria-labelledby="h-attendance">
    <h2 id="h-attendance" class="mb-4 font-semibold text-ink">{{ __('Attendance') }}</h2>
    @if (! $attendanceSummary)
        <p class="text-sm text-muted">{{ __('No attendance recorded yet.') }}</p>
    @else
        <div class="overflow-x-auto table-stack relative">
        <table class="w-full text-left text-sm">
            <thead class="text-xs text-muted"><tr>@foreach ([__('Year'), __('Class'), __('Present'), __('Late'), __('Absent'), __('Leave'), __('Attendance')] as $h)<th class="py-2 font-medium">{{ $h }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-line">
                @foreach ($attendanceSummary as $row)
                    <tr>
                        <td class="py-2">{{ $row['year'] }}</td>
                        <td class="py-2">{{ $row['section'] }}</td>
                        <td class="py-2">{{ $row['totals']['present'] }}</td>
                        <td class="py-2">{{ $row['totals']['late'] }}</td>
                        <td class="py-2">{{ $row['totals']['absent'] }}</td>
                        <td class="py-2">{{ $row['totals']['leave'] }}</td>
                        <td class="py-2 font-medium">{{ $row['percent'] !== null ? $row['percent'].'%' : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    @endif
</section>
