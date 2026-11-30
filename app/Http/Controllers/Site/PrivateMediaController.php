<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\ConversationMessage;
use App\Models\Homework;
use App\Models\HomeworkSubmission;
use App\Models\Student;
use App\Services\MediaService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Private files behind short-lived signed links (MediaService::signedRoute), made by the portal API
 * for a signed-in parent, student or teacher, or by the ID-card check page, so the phone can load
 * them without the app's token. The signature is accepted on any of the school's own hosts
 * (ValidateSchoolSignature), and route binding keeps the record within the school.
 */
class PrivateMediaController extends Controller
{
    public function studentPhoto(Student $student): StreamedResponse
    {
        return MediaService::privateResponse($student->photo);
    }

    public function messagePhoto(ConversationMessage $message): StreamedResponse
    {
        return MediaService::privateResponse($message->attachment);
    }

    public function homeworkAttachment(Homework $homework): StreamedResponse
    {
        return MediaService::privateResponse($homework->attachment);
    }

    /** One photo (0, 1 or 2) of a student's finished homework. */
    public function homeworkSubmissionPhoto(HomeworkSubmission $submission, int $photo): StreamedResponse
    {
        return MediaService::privateResponse(array_values($submission->photos ?? [])[$photo] ?? null);
    }
}
