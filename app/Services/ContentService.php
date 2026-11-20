<?php

namespace App\Services;

use App\Enums\PublishStatus;
use App\Events\ContentPublished;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The single write path for CMS content, used by admin controllers now and by the
 * API/integrations later. Handles file fields, transactions, audit logging and
 * the ContentPublished event, so every caller behaves the same way.
 */
class ContentService
{
    public function __construct(private MediaService $media, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data  validated attributes; may include UploadedFile values for $files fields
     * @param  array<string, array{folder: string, type?: 'image'|'file', width?: int}>  $files  file fields on the model
     * @param  list<string>  $remove  file fields to clear (from "remove_{field}" checkboxes)
     */
    public function save(Model $model, array $data, array $files = [], array $remove = []): Model
    {
        $wasPublished = $this->isLive($model) && $model->exists;
        $stored = [];
        $replaced = [];

        try {
            foreach ($files as $field => $options) {
                $upload = $data[$field] ?? null;
                unset($data[$field]);

                if ($upload instanceof UploadedFile) {
                    $stored[] = $data[$field] = ($options['type'] ?? 'image') === 'file'
                        ? $this->media->storeFile($upload, $options['folder'])
                        : $this->media->storeImage($upload, $options['folder'], $options['width'] ?? 1920);
                    $replaced[] = $model->getOriginal($field);
                } elseif (in_array($field, $remove, true)) {
                    $data[$field] = null;
                    $replaced[] = $model->getOriginal($field);
                }
            }

            $action = $model->exists ? 'updated' : 'created';

            DB::transaction(function () use ($model, $data, $action) {
                $model->fill($data)->save();
                $this->audit->log($this->auditName($model).'.'.$action, $model, $action === 'updated' ? array_keys($model->getChanges()) : []);
            });
        } catch (\Throwable $e) {
            array_map($this->media->delete(...), $stored); // don't leave orphan files behind

            throw $e;
        }

        array_map($this->media->delete(...), array_filter($replaced));
        SitemapBuilder::forget();

        if (! $wasPublished && $this->isLive($model)) {
            ContentPublished::dispatch($model);
        }

        return $model;
    }

    public function setStatus(Model $model, PublishStatus $status): Model
    {
        $data = ['status' => $status];
        // Publishing something that was never dated publishes it now.
        if ($status === PublishStatus::Published && $model->isFillable('published_at') && ! $model->published_at) {
            $data['published_at'] = now();
        }

        return $this->save($model, $data);
    }

    /** Soft-deletes where supported (files kept for restore); hard delete removes files. */
    public function delete(Model $model, array $fileFields = []): void
    {
        $soft = method_exists($model, 'trashed');

        DB::transaction(function () use ($model) {
            $model->delete();
            $this->audit->log($this->auditName($model).'.deleted', $model);
        });
        SitemapBuilder::forget();

        if (! $soft) {
            foreach ($fileFields as $field) {
                $this->media->delete($model->getOriginal($field));
            }
        }
    }

    /**
     * Sets sort_order from an ordered list of ids (only ids that belong to $query, i.e. this school).
     *
     * @param  class-string<Model>  $modelClass
     * @param  list<int>  $ids
     */
    public function reorder(string $modelClass, array $ids, ?callable $scope = null): void
    {
        DB::transaction(function () use ($modelClass, $ids, $scope) {
            $query = $modelClass::query()->whereKey($ids);
            if ($scope) {
                $scope($query);
            }
            $valid = $query->pluck('id')->all();

            foreach (array_values(array_intersect($ids, $valid)) as $position => $id) {
                $modelClass::query()->whereKey($id)->update(['sort_order' => $position]);
            }
        });
    }

    /**
     * Swaps a row with its neighbour in sort_order. $scope narrows the list it moves within
     * (e.g. images of one album). Normalises sort_order to 0..n first so gaps/duplicates don't matter.
     */
    public function move(Model $model, string $direction, ?callable $scope = null): void
    {
        DB::transaction(function () use ($model, $direction, $scope) {
            $query = $model->newQuery()->orderBy('sort_order')->orderBy('id');
            if ($scope) {
                $scope($query);
            }
            $ids = $query->pluck('id')->all();
            $index = array_search($model->getKey(), $ids, true);
            $target = $direction === 'up' ? $index - 1 : $index + 1;

            if ($index === false || ! isset($ids[$target])) {
                return;
            }

            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];
            foreach ($ids as $position => $id) {
                $model->newQuery()->whereKey($id)->update(['sort_order' => $position]);
            }
        });
    }

    private function isLive(Model $model): bool
    {
        return method_exists($model, 'isPublished') ? $model->isPublished() : false;
    }

    private function auditName(Model $model): string
    {
        return Str::snake(class_basename($model));
    }
}
