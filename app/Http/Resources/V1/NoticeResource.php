<?php

namespace App\Http\Resources\V1;

use App\Models\Notice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Notice */
class NoticeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'category' => $this->whenLoaded('category', fn () => $this->category ? ['slug' => $this->category->slug, 'name' => $this->category->name] : null),
            'is_pinned' => (bool) $this->is_pinned,
            'is_expired' => $this->isExpired(),
            'published_at' => ApiDate::make($this->published_at),
            'expires_at' => ApiDate::make($this->expires_at),
            'attachment_url' => public_url($this->attachmentUrl()),
            'web_url' => public_url(route('notices.show', $this->resource, false)),
            'content_html' => $this->when($request->route('slug') !== null, fn () => (string) $this->description),
        ];
    }
}
