<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Rules\ImagePixelLimit;
use App\Services\MediaService;
use App\Services\Messaging\ConversationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Parent ↔ teacher messages in the browser (teachers write; admins read all, read-only). */
class MessageController extends Controller
{
    public function __construct(private ConversationService $messages) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('admin.messages.index', [
            'conversations' => Conversation::with(['student', 'guardian', 'teacher'])
                ->when(! $user->isSchoolAdmin(), fn ($q) => $q->where('user_id', $user->id))
                ->orderByDesc('last_message_at')->paginate(30),
        ]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $user = $request->user();
        abort_unless($this->messages->canRead($user, $conversation), 403, __('You can only read your own conversations.'));
        if ($side = $this->messages->sideOf($user, $conversation)) {
            $this->messages->markRead($conversation, $side);
        }
        $conversation->load(['student', 'guardian', 'teacher']);

        return view('admin.messages.show', [
            'conversation' => $conversation,
            'messages' => $conversation->messages()->latest('id')->limit(200)->get()->reverse(),
            'canReply' => $side === 'staff' && $this->messages->isOpen($conversation),
            'closed' => ! $this->messages->isOpen($conversation),
        ]);
    }

    public function reply(Request $request, Conversation $conversation, MediaService $media): RedirectResponse
    {
        abort_unless($this->messages->sideOf($request->user(), $conversation) === 'staff', 403, __('Only the teacher in this conversation can reply.'));
        abort_unless($this->messages->isOpen($conversation), 422, __('This conversation is closed because the student, parent or teacher has changed.'));
        $data = $request->validate([
            'body' => ['required_without:photo', 'nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', new ImagePixelLimit],
        ]);
        $photo = $request->hasFile('photo') ? $media->storeImage($request->file('photo'), 'messages', 1600, 80, MediaService::PRIVATE_DISK) : null;
        $this->messages->send($conversation, 'staff', $data['body'] ?? null, $photo);

        return redirect()->route('admin.messages.show', $conversation)->with('success', 'Message sent.');
    }
}
