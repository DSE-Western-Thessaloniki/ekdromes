<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SchoolExcursionSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class SchoolExcursionSearchController extends Controller
{
    public function __invoke(Request $request, SchoolExcursionSearchService $searchService): JsonResponse
    {
        $school = Session::get('school');

        if (! $school) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'search' => ['sometimes', 'nullable', 'string', 'max:200'],
            'sort' => ['sometimes', 'string', Rule::in(SchoolExcursionSearchService::SORT_KEYS)],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
        ]);

        return response()->json($searchService->search([
            'page' => (int) ($validated['page'] ?? 1),
            'per_page' => (int) ($validated['per_page'] ?? 10),
            'search' => trim((string) ($validated['search'] ?? '')),
            'sort' => $validated['sort'] ?? 'index',
            'direction' => $validated['direction'] ?? 'desc',
        ], (int) $school->id));
    }
}
