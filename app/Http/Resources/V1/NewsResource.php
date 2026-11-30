<?php

namespace App\Http\Resources\V1;

use App\Models\NewsArticle;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin NewsArticle */
class NewsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'category' => $this->whenLoaded('category', fn () => $this->category ? ['slug' => $this->category->slug, 'name' => $this->category->name] : null),
            'is_featured' => (bool) $this->is_featured,
            'image_url' => public_url($this->imageUrl()),
            'published_at' => ApiDate::make($this->published_at),
            'web_url' => public_url(route('news.show', $this->resource, false)),
            // Purified on save, safe to render in a WebView or HTML widget.
            'content_html' => $this->when($request->route('slug') !== null, fn () => (string) $this->content),
        ];
    }
}
