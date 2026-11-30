<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Services\ModuleManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * School picker for the shared mobile app (console host). Lists only schools that have the
 * "api" module on. The app then talks to the returned api_url for everything else.
 */
class DirectoryController extends ApiController
{
    public function __invoke(Request $request, ModuleManager $modules): JsonResponse
    {
        $term = trim(mb_substr((string) $request->query('q'), 0, 100));

        $schools = School::query()
            ->with(['primaryDomain', 'plan', 'moduleOverrides'])
            ->whereNotIn('status', [SchoolStatus::Suspended, SchoolStatus::Closed])
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', '%'.$term.'%')
                ->orWhere('subdomain', $term)))
            ->orderBy('name')
            ->limit(200)
            ->get()
            ->filter(fn (School $school) => $modules->enabled('api', $school))
            ->take(50)
            ->map(fn (School $school) => [
                'code' => $school->subdomain,
                'name' => $school->name,
                'website_url' => $school->url('/'),
                'api_url' => $school->url('api/v1'),
            ])
            ->values();

        return response()->json(['data' => $schools]);
    }
}
