{{-- Photos & videos of an album (on the album edit page). --}}
<section class="mt-10" aria-labelledby="items-heading">
    <h2 id="items-heading" class="text-lg font-semibold text-ink">{{ __('Photos and videos') }} <span class="text-sm font-normal text-muted">({{ $album->items->count() }})</span></h2>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <form method="POST" action="{{ route('admin.gallery.items.photos', $album) }}" enctype="multipart/form-data" class="panel p-5"
              x-data="{ saving: false, count: 0 }" @submit="saving = true">
            @csrf
            <label for="f-photos" class="form-label">{{ __('Add photos') }}</label>
            <input id="f-photos" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" required
                   @change="count = $event.target.files.length"
                   class="block w-full text-sm file:mr-3 file:rounded file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:font-medium file:text-brand">
            <p class="form-help">{{ __('Up to :count at a time; JPG, PNG or WebP, up to 8 MB each. Photos are resized and optimised automatically.', ['count' => \App\Http\Controllers\Admin\GalleryItemController::MAX_FILES]) }}</p>
            @error('photos')<p class="form-error">{{ $message }}</p>@enderror
            @foreach ($errors->get('photos.*') as $messages)<p class="form-error">{{ $messages[0] }}</p>@break @endforeach
            <button type="submit" class="btn btn-primary mt-4" :disabled="saving || count === 0">
                <span x-text="saving ? @js(__('Uploading…')) : (count > 1 ? @js(__('Upload :count photos')).replace(':count', count) : @js(__('Upload')))">{{ __('Upload') }}</span>
            </button>
        </form>

        <form method="POST" action="{{ route('admin.gallery.items.video', $album) }}" class="panel space-y-4 p-5">
            @csrf
            <x-admin.field name="video_url" :label="__('Add a video')" type="url" placeholder="https://www.youtube.com/watch?v=…" :help="__('YouTube or Vimeo links only.')" />
            <x-admin.field name="caption" :label="__('Caption')" maxlength="255" />
            <button type="submit" class="btn btn-secondary">{{ __('Add video') }}</button>
        </form>
    </div>

    @if ($album->items->isEmpty())
        <x-admin.empty :title="__('No photos yet')" icon="photo" class="mt-4">{{ __('Upload photos above. Visitors see them in this order.') }}</x-admin.empty>
    @else
        <ul class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($album->items as $item)
                @php $isCover = $album->cover_image_id === $item->id; @endphp
                <li class="panel flex flex-col overflow-hidden">
                    <div class="relative aspect-square bg-surface">
                        @if ($item->thumbUrl())
                            <img src="{{ $item->thumbUrl() }}" alt="{{ $item->caption }}" loading="lazy" class="size-full object-cover">
                        @else
                            <span class="grid size-full place-items-center"><x-heroicon-o-film class="size-10 text-slate-300" aria-hidden="true" /></span>
                        @endif
                        @if ($item->isVideo())<span class="absolute top-2 left-2 rounded bg-brand-900/80 px-1.5 py-0.5 text-xs text-white">{{ __('Video') }}</span>@endif
                        @if ($isCover)<span class="absolute top-2 right-2 rounded bg-gold px-1.5 py-0.5 text-xs font-medium text-brand-900">{{ __('Cover') }}</span>@endif
                    </div>
                    <div class="flex flex-1 flex-col gap-2 p-3">
                        <form method="POST" action="{{ route('admin.gallery.items.update', [$album, $item]) }}" class="flex gap-1">
                            @csrf @method('PUT')
                            <label for="caption-{{ $item->id }}" class="sr-only">{{ __('Caption') }}</label>
                            <input id="caption-{{ $item->id }}" name="caption" value="{{ $item->caption }}" maxlength="255" placeholder="{{ __('Caption') }}" class="form-input px-2 py-1 text-xs">
                            <button class="btn btn-secondary btn-sm">{{ __('Save') }}</button>
                        </form>
                        <div class="mt-auto flex items-center justify-between gap-2">
                            <x-admin.move-buttons :action="route('admin.gallery.items.move', [$album, $item])" :first="$loop->first" :last="$loop->last" :label="__('item')" />
                            <span class="flex items-center gap-2">
                                @if (! $item->isVideo() && ! $isCover)
                                    <form method="POST" action="{{ route('admin.gallery.items.cover', [$album, $item]) }}">@csrf @method('PATCH')<button class="link-action text-xs">{{ __('Set cover') }}</button></form>
                                @endif
                                <x-admin.delete-button :action="route('admin.gallery.items.destroy', [$album, $item])" :what="$item->isVideo() ? __('this video') : __('this photo')" :label="__('Delete')" class="text-xs" />
                            </span>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
