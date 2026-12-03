<?php

namespace App\Services;

use App\Enums\ExcursionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

final class AdminExcursionSearchService
{
    public const SORT_KEYS = ['index', 'school', 'protocol', 'type', 'status', 'notes', 'submitted'];

    public function __construct(private ExcursionService $excursionService) {}

    /**
     * @param  array{page: int, per_page: int, search: string, sort: string, direction: string}  $filters
     * @return array{data: list<array<string, mixed>>, pagination: array{current_page: int, per_page: int, total: int, last_page: int}}
     */
    public function search(array $filters, ?int $schoolId): array
    {
        $query = $this->excursionService->getExcursionsQuery($schoolId);
        $search = trim($filters['search']);

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('ar_prot_sxoleiou', 'like', "%{$search}%")
                    ->orWhere('eidos_ekdromis', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhereHas('school', function (Builder $schoolQuery) use ($search): void {
                        $schoolQuery->where('displayname', 'like', "%{$search}%");
                    });
            });
        }

        $columns = [
            'index' => 'excursions.id',
            'school' => 'schools.displayname',
            'protocol' => 'excursions.ar_prot_sxoleiou',
            'type' => 'excursions.eidos_ekdromis',
            'status' => 'excursions.status',
            'notes' => 'excursions.paratiriseis',
            'submitted' => 'excursions.submit_datetime',
        ];
        $column = $columns[$filters['sort']];

        if ($filters['sort'] === 'school') {
            $query->join('schools', 'schools.id', '=', 'excursions.school_id')
                ->select('excursions.*');
        }

        $query->orderBy($column, $filters['direction']);

        if ($filters['sort'] !== 'index') {
            $query->orderByDesc('excursions.id');
        }

        $paginator = $query->paginate($filters['per_page'], ['excursions.*'], 'page', $filters['page']);

        return $this->formatResponse($paginator);
    }

    /**
     * @return array{data: list<array<string, mixed>>, pagination: array{current_page: int, per_page: int, total: int, last_page: int}}
     */
    private function formatResponse(LengthAwarePaginator $paginator): array
    {
        $firstItem = $paginator->firstItem() ?? 1;

        $data = $paginator->getCollection()->values()->map(function ($excursion, int $index) use ($firstItem): array {
            return [
                'index' => $firstItem + $index,
                'school' => $excursion->school === null ? null : [
                    'id' => $excursion->school->id,
                    'displayname' => $excursion->school->displayname,
                ],
                'ar_prot_sxoleiou' => $excursion->ar_prot_sxoleiou ?? '-',
                'eidos_ekdromis' => $excursion->eidos_ekdromis,
                'status' => $excursion->status instanceof ExcursionStatus ? $excursion->status->value : (string) $excursion->status,
                'ar_prot' => $excursion->ar_prot,
                'notes' => $excursion->paratiriseis,
                'submit_datetime' => $excursion->submit_datetime?->format('d-m-Y H:i'),
                'id' => $excursion->id,
                'isDraft' => $excursion->isDraft(),
            ];
        })->all();

        return [
            'data' => $data,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }
}
