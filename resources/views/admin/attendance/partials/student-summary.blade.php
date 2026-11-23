{{-- Attendance summary on the student profile. Expects $student. --}}
@php $attendanceSummary = app(\App\Services\Attendance\AttendanceService::class)->studentSummary($student); @endphp
<section class="panel p-5 sm:p-6" aria-labelledby="h-attendance">
    <h2 id="h-attendance" class="mb-4 font-semibold text-ink">Attendance</h2>
    @if (! $attendanceSummary)
        <p class="text-sm text-muted">No attendance recorded yet.</p>
    @else
        <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="text-xs text-muted"><tr><th class="py-2 font-medium">Year</th><th class="py-2 font-medium">Class</th><th class="py-2 font-medium">Present</th><th class="py-2 font-medium">Late</th><th class="py-2 font-medium">Absent</th><th class="py-2 font-medium">Leave</th><th class="py-2 font-medium">Attendance</th></tr></thead>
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
