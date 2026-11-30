<?php

namespace App\Http\Resources\V1;

use App\Models\GalleryAlbum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GalleryAlbum */
class AlbumResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->whenLoaded('category', fn () => $this->category ? ['slug' => $this->category->slug, 'name' => $this->category->name] : null),
            'cover_url' => public_url($this->coverUrl()),
            'album_date' => ApiDate::make($this->album_date),
            'items_count' => $this->whenCounted('items'),
            'web_url' => public_url(route('gallery.show', $this->resource, false)),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'type' => $item->isVideo() ? 'video' : 'image',
                'url' => $item->isVideo() ? $item->video_url : public_url($item->url()),
                'thumb_url' => public_url($item->thumbUrl()),
                'embed_url' => $item->embedUrl(),
                'caption' => $item->caption,
            ])->values()),
        ];
    }
}
