<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AdminExcursionSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class ExcursionSearchController extends Controller
{
    public function __invoke(Request $request, AdminExcursionSearchService $searchService): JsonResponse
    {
        if (Session::get('cas_model_category') !== 'user') {
            abort(403, 'Δεν έχετε δικαίωμα πρόσβασης');
        }

        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'search' => ['sometimes', 'nullable', 'string', 'max:200'],
            'sort' => ['sometimes', 'string', Rule::in(AdminExcursionSearchService::SORT_KEYS)],
            'direction' => ['sometimes', Rule::in(['asc', 'desc'])],
        ]);

        $selectedSchoolId = Session::get('admin_selected_school');

        return response()->json($searchService->search([
            'page' => (int) ($validated['page'] ?? 1),
            'per_page' => (int) ($validated['per_page'] ?? 10),
            'search' => trim((string) ($validated['search'] ?? '')),
            'sort' => $validated['sort'] ?? 'index',
            'direction' => $validated['direction'] ?? 'desc',
        ], $selectedSchoolId === null ? null : (int) $selectedSchoolId));
    }
}
