<?php

namespace App\Models;

use App\Services\MediaService;
use App\Support\VideoEmbed;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryImage extends Model
{
    use BelongsToSchool;

    protected $fillable = ['album_id', 'type', 'path', 'thumb_path', 'video_url', 'caption', 'sort_order'];

    public function album(): BelongsTo
    {
        return $this->belongsTo(GalleryAlbum::class, 'album_id');
    }

    public function isVideo(): bool
    {
        return $this->type === 'video';
    }

    public function url(): ?string
    {
        return MediaService::url($this->path);
    }

    public function thumbUrl(): ?string
    {
        return $this->isVideo()
            ? VideoEmbed::youtubeThumbnail($this->embedUrl())
            : MediaService::url($this->thumb_path ?? $this->path);
    }

    public function embedUrl(): ?string
    {
        return $this->isVideo() ? VideoEmbed::fromUrl($this->video_url) : null;
    }
}
