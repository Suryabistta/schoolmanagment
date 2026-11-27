<?php

namespace App\Http\Resources\V1;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Event */
class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'location' => $this->location,
            'image_url' => public_url($this->imageUrl()),
            'starts_at' => ApiDate::make($this->starts_at, true),
            'ends_at' => ApiDate::make($this->ends_at, true),
            'is_cancelled' => (bool) $this->is_cancelled,
            'web_url' => public_url(route('events.show', $this->resource, false)),
            'content_html' => $this->when($request->route('slug') !== null, fn () => (string) $this->description),
            'albums' => AlbumResource::collection($this->whenLoaded('albums')),
        ];
    }
}
