<?php

namespace App\Services\Privacy;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Guardian;
use App\Models\HomeworkSubmission;
use App\Models\LeaveRequest;
use App\Models\SmsLog;
use App\Models\Student;
use App\Models\StudentOutpass;
use App\Services\AuditLogger;
use App\Services\Homework\HomeworkSubmissions;
use App\Services\MediaService;
use App\Services\Push\PushService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Erases a former student's personal data (Individual Privacy Act 2075 request, or students:purge-deleted
 * for students removed longer ago than the retention period) while keeping the school's records whole.
 *
 * Erased: name (becomes "Erased Student"), Nepali name, date of birth, address, blood group, IEMIS and
 * birth registration numbers, the photo file, app access (PIN, tokens) and the push topic (renamed);
 * the guardian links, and every guardian who has no other child at the school (with their app tokens
 * and the SMS log entries sent to their number); parent-teacher chats about the student (with photos),
 * leave requests, gate passes and photos of finished homework.
 * Kept, under the admission number: enrollments, attendance, marks and results, certificates, fee
 * invoices, receipts, discounts and credit, online payments, library, transport and hostel records,
 * so registers and accounts still add up.
 */
class StudentEraser
{
    public const ERASED_FIRST_NAME = 'Erased';

    public const ERASED_LAST_NAME = 'Student';

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  'request'|'retention'  $trigger
     * @return array{guardians_deleted: int, guardians_unlinked: int, conversations: int, leave_requests: int, gate_passes: int}
     */
    public function erase(Student $student, string $trigger = 'request'): array
    {
        $files = [];

        $summary = DB::transaction(function () use ($student, &$files) {
            $conversationIds = Conversation::where('student_id', $student->id)->pluck('id');
            $files = ConversationMessage::whereIn('conversation_id', $conversationIds)->whereNotNull('attachment')->pluck('attachment')->all();
            ConversationMessage::whereIn('conversation_id', $conversationIds)->delete();
            Conversation::whereKey($conversationIds)->delete();
            $leaveRequests = LeaveRequest::where('student_id', $student->id)->delete();
            $gatePasses = StudentOutpass::where('student_id', $student->id)->delete();
            $submissions = HomeworkSubmission::where('student_id', $student->id)->get();
            array_push($files, ...HomeworkSubmissions::photoPaths($submissions));
            HomeworkSubmission::whereKey($submissions->modelKeys())->delete();

            $guardianIds = $student->guardians()->pluck('guardians.id');
            $student->guardians()->detach();
            // Brothers and sisters still on the roll (or only removed, not erased) keep their guardian.
            $orphans = Guardian::whereKey($guardianIds)->whereDoesntHave('students', fn ($query) => $query->withTrashed())->get();
            if ($orphans->isNotEmpty()) {
                SmsLog::whereIn('recipient_phone', $orphans->pluck('phone')->all())
                    ->update(['recipient_phone' => 'erased', 'recipient_name' => null, 'message' => '[erased]']);
            }
            $orphans->each(function (Guardian $guardian) {
                $guardian->tokens()->delete();
                $guardian->delete();
            });

            if ($student->photo) {
                $files[] = $student->photo;
            }
            $student->tokens()->delete();
            $student->forceFill([
                'first_name' => self::ERASED_FIRST_NAME,
                'last_name' => self::ERASED_LAST_NAME,
                'name_np' => null,
                'date_of_birth' => null,
                'address' => null,
                'blood_group' => null,
                'emis_no' => null,
                'birth_registration_no' => null,
                'photo' => null,
                'app_pin' => null,
                'app_pin_set_at' => null,
                'last_app_login_at' => null,
                'erased_at' => now(),
            ])->save();
            PushService::rotateStudentTopics([$student->id]);

            return [
                'guardians_deleted' => $orphans->count(),
                'guardians_unlinked' => $guardianIds->count() - $orphans->count(),
                'conversations' => $conversationIds->count(),
                'leave_requests' => $leaveRequests,
                'gate_passes' => $gatePasses,
            ];
        });

        $disk = Storage::disk(MediaService::PRIVATE_DISK);
        foreach ($files as $file) {
            $disk->delete($file);
        }

        $this->audit->log('student.erased', $student, ['admission_no' => $student->admission_no, 'trigger' => $trigger, ...$summary]);

        return $summary;
    }
}
