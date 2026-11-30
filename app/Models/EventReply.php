<?php

namespace App\Models;

use App\Enums\RsvpResponse;
use App\Tenancy\BelongsToSchool;
use Database\Factories\EventReplyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A parent's Going / Maybe / Not going to a published event, with how many people come (one per parent account). */
class EventReply extends Model
{
    /** @use HasFactory<EventReplyFactory> */
    use BelongsToSchool, HasFactory;

    /** Most people one family may bring. */
    public const MAX_ATTENDING = 10;

    protected $fillable = ['event_id', 'guardian_id', 'response', 'attending'];

    protected function casts(): array
    {
        return ['response' => RsvpResponse::class, 'attending' => 'integer'];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    /**
     * Replies per event: how many families said each answer, and how many people are coming
     * (the head counts of "Going" replies). Events without replies get zeros.
     *
     * @param  iterable<int>  $eventIds
     * @return array<int, array{going: int, maybe: int, not_going: int, attending: int, replies: int}>
     */
    public static function countsFor(iterable $eventIds): array
    {
        $ids = collect($eventIds)->values();
        $counts = $ids->mapWithKeys(fn (int $id) => [$id => ['going' => 0, 'maybe' => 0, 'not_going' => 0, 'attending' => 0, 'replies' => 0]])->all();
        if ($ids->isEmpty()) {
            return $counts;
        }

        $rows = self::query()->toBase()
            ->whereIn('event_id', $ids)
            ->selectRaw('event_id, response, COUNT(*) as families, COALESCE(SUM(attending), 0) as people')
            ->groupBy('event_id', 'response')
            ->get();
        foreach ($rows as $row) {
            $id = (int) $row->event_id;
            $counts[$id][$row->response] = (int) $row->families;
            $counts[$id]['replies'] += (int) $row->families;
            if ($row->response === RsvpResponse::Going->value) {
                $counts[$id]['attending'] = (int) $row->people;
            }
        }

        return $counts;
    }
}
