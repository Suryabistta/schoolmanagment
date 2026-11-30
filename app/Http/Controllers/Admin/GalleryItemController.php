<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use App\Rules\ImagePixelLimit;
use App\Services\AuditLogger;
use App\Services\ContentService;
use App\Services\MediaService;
use App\Support\VideoEmbed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Photos and videos inside an album. Routes use scoped bindings: {item} must belong to {album}. */
class GalleryItemController extends Controller
{
    public const MAX_FILES = 30;

    public function __construct(private ContentService $content, private MediaService $media, private AuditLogger $audit) {}

    public function storePhotos(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $this->authorize('update', $album);
        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.self::MAX_FILES],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', new ImagePixelLimit],
        ], [
            'photos.max' => __('Upload up to :count photos at a time.', ['count' => self::MAX_FILES]),
            'photos.*.image' => __('Each file must be a JPG, PNG or WebP photo.'),
            'photos.*.mimes' => __('Each file must be a JPG, PNG or WebP photo.'),
            'photos.*.max' => __('Each photo must be 8 MB or smaller.'),
        ]);

        $stored = [];
        try {
            DB::transaction(function () use ($request, $album, &$stored) {
                $order = (int) $album->items()->max('sort_order') + 1;
                foreach ($request->file('photos') as $file) {
                    [$path, $thumb] = $this->media->storeImageWithThumb($file, 'gallery/'.$album->id);
                    $stored[] = $path;
                    $stored[] = $thumb;
                    $album->items()->create(['type' => 'image', 'path' => $path, 'thumb_path' => $thumb, 'sort_order' => $order++]);
                }
                $this->audit->log('gallery_album.photos_added', $album, ['count' => count($request->file('photos'))]);
            });
        } catch (\Throwable $e) {
            array_map($this->media->delete(...), $stored);

            throw $e;
        }

        $count = count($request->file('photos'));

        return back()->with('success', trans_choice(':count photo added.|:count photos added.', $count));
    }

    public function storeVideo(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $this->authorize('update', $album);
        $data = $request->validate([
            'video_url' => ['required', 'url:https', 'max:500', function ($attr, $value, $fail) {
                if (VideoEmbed::fromUrl($value) === null) {
                    $fail(__('Paste a YouTube or Vimeo video link.'));
                }
            }],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $this->content->save(new GalleryImage(['album_id' => $album->id, 'type' => 'video', 'sort_order' => (int) $album->items()->max('sort_order') + 1]), $data);

        return back()->with('success', 'Video added.');
    }

    public function update(Request $request, GalleryAlbum $album, GalleryImage $item): RedirectResponse
    {
        $this->authorize('update', $album);
        $this->content->save($item, $request->validate(['caption' => ['nullable', 'string', 'max:255']]));

        return back()->with('success', 'Caption saved.');
    }

    public function move(Request $request, GalleryAlbum $album, GalleryImage $item): RedirectResponse
    {
        $this->authorize('update', $album);
        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];
        $this->content->move($item, $direction, fn ($q) => $q->where('album_id', $album->id));

        return back();
    }

    public function cover(GalleryAlbum $album, GalleryImage $item): RedirectResponse
    {
        $this->authorize('update', $album);
        abort_if($item->isVideo(), 422, __('Choose a photo as the album cover.'));

        $this->content->save($album, ['cover_image_id' => $item->id]);

        return back()->with('success', 'Album cover updated.');
    }

    public function destroy(GalleryAlbum $album, GalleryImage $item): RedirectResponse
    {
        $this->authorize('update', $album);

        DB::transaction(function () use ($album, $item) {
            if ($album->cover_image_id === $item->id) {
                $album->forceFill(['cover_image_id' => null])->save();
            }
            $this->content->delete($item, ['path', 'thumb_path']);
        });

        return back()->with('success', $item->isVideo() ? 'Video removed.' : 'Photo deleted.');
    }
}
