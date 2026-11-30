<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Homework;
use App\Models\Student;
use App\Services\MediaService;
use App\Services\Messaging\ConversationService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Private files in the admin panel: children's photos, chat photos and homework files.
 * Signed-in staff only (each route also carries its area's module and gate middleware);
 * route binding limits records to the current school, and each action re-checks who may see it.
 */
class PrivateMediaController extends Controller
{
    public function studentPhoto(Student $student): StreamedResponse
    {
        $this->authorize('view', $student);

        return MediaService::privateResponse($student->photo);
    }

    public function messagePhoto(Request $request, Conversation $conversation, ConversationMessage $message, ConversationService $messages): StreamedResponse
    {
        abort_unless($messages->canRead($request->user(), $conversation), 403, __('You can only read your own conversations.'));

        return MediaService::privateResponse($message->attachment);
    }

    public function homeworkAttachment(Homework $homework): StreamedResponse
    {
        return MediaService::privateResponse($homework->attachment);
    }
}
