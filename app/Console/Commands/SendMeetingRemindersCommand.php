<?php

namespace App\Console\Commands;

use App\Models\ParentMeetingBooking;
use App\Models\School;
use App\Services\ModuleManager;
use App\Services\Push\FcmClient;
use App\Services\Push\PushService;
use App\Tenancy\CurrentSchool;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The evening before a parent–teacher meeting, reminds each booked family (push to the child's private
 * topic) of their time. Every school that uses parent–teacher meetings (the meetings module, which needs the
 * app) and push; each booking is reminded once, even if the job runs twice.
 */
class SendMeetingRemindersCommand extends Command
{
    protected $signature = 'meetings:send-reminders';

    protected $description = 'Remind parents of tomorrow\'s parent–teacher meeting bookings (push)';

    public function handle(ModuleManager $modules, CurrentSchool $current, FcmClient $fcm): int
    {
        if (! $fcm->isConfigured()) {
            $this->info('Push is not set up; no reminders sent.');

            return self::SUCCESS;
        }

        $total = 0;
        School::all()->filter->isAccessible()->each(function (School $school) use ($modules, $current, $fcm, &$total) {
            if (! $modules->enabled('meetings', $school) || ! $modules->enabled('push', $school)) {
                return;
            }
            $current->run($school, function () use ($fcm, &$total) {
                $bookings = ParentMeetingBooking::with(['student', 'meeting.teacher'])
                    ->whereBetween('slot_at', [today()->addDay()->startOfDay(), today()->addDay()->endOfDay()])
                    ->get();
                foreach ($bookings as $booking) {
                    if (! $booking->student || ! $booking->meeting || ! Cache::add("meeting-reminder:{$booking->id}:{$booking->slot_at->toDateTimeString()}", true, now()->addDays(2))) {
                        continue;
                    }
                    $this->remind($booking, $fcm);
                    $total++;
                }
            });
        });

        $this->info("Meeting reminders sent: {$total}.");

        return self::SUCCESS;
    }

    private function remind(ParentMeetingBooking $booking, FcmClient $fcm): void
    {
        $meeting = $booking->meeting;
        $place = $meeting->location ? " ({$meeting->location})" : '';
        try {
            $fcm->sendToTopic(
                PushService::studentTopic($booking->student),
                "Meeting tomorrow about {$booking->student->first_name}",
                "{$booking->slot_at->format('H:i')} with {$meeting->teacher?->name}{$place}.",
                ['type' => 'meeting', 'id' => (string) $meeting->id, 'student' => (string) $booking->student_id],
            );
        } catch (Throwable $e) {
            Log::warning('Meeting reminder failed', ['booking' => $booking->id, 'error' => $e->getMessage()]);
        }
    }
}
