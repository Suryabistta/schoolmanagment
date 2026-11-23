<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Guardian;
use App\Models\PushMessage;
use App\Models\Section;
use App\Services\Mobile\PortalAccess;
use App\Support\NepaliDate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The app's notification inbox: messages that were sent, newest first, so a parent can read
 * (and open the link of) a notification after dismissing it from the phone's tray.
 * - GET notifications: everyone's messages (no sign-in).
 * - GET portal/notifications: also the messages sent to the signed-in parent's child's class.
 */
class NotificationController extends ApiController
{
    public function index(): JsonResponse
    {
        return $this->list(PushMessage::query()->whereNull('school_class_id')->whereNull('section_id'));
    }

    public function forMe(Request $request, PortalAccess $access): JsonResponse
    {
        $role = $access->role($request);
        $query = PushMessage::query();
        if (PortalAccess::isFamily($role)) {
            $query->visibleToEnrollment($access->child($request)?->currentEnrollment);
        } elseif ($request->user() instanceof Guardian === false && $access->sectionIds($request) !== null) {
            // Teachers: everyone's, plus their own sections' class messages.
            $sections = $access->sectionIds($request);
            $query->where(fn (Builder $q) => $q->whereNull('school_class_id')->orWhereIn('section_id', $sections)
                ->orWhere(fn ($q) => $q->whereNull('section_id')->whereIn('school_class_id', Section::whereIn('id', $sections)->select('school_class_id'))));
        }

        return $this->list($query);
    }

    private function list(Builder $query): JsonResponse
    {
        $messages = $query->with(['pushable', 'schoolClass', 'section.schoolClass'])
            ->where('status', 'sent')
            ->latest('sent_at')->latest('id')
            ->limit(30)
            ->get();

        return response()->json(['data' => $messages->map(fn (PushMessage $m) => [
            'id' => $m->id,
            'channel' => $m->channel,
            'title' => $m->title,
            'body' => $m->body,
            'link_url' => $m->link_url,
            'image_url' => $m->imageUrl(),
            'audience' => $m->isForEveryone() ? null : $m->audienceLabel(),
            // Notices, news and events open in the app by slug.
            'type' => $m->pushable_type ? $m->channel : 'announcement',
            'slug' => $m->pushable?->slug,
            'sent_at' => $m->sent_at?->toIso8601String(),
            'sent_bs' => $m->sent_at ? NepaliDate::bs($m->sent_at, 'Y-m-d') : null,
        ])->values()]);
    }
}
