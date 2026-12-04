<?php

namespace App\Services;

use App\Enums\ExcursionStatus;
use Illuminate\Database\Eloquent\Builder;

final class SchoolExcursionSearchService
{
    public const SORT_KEYS = ['index', 'type', 'number', 'date', 'notes', 'submitted', 'status'];

    public function __construct(private ExcursionService $excursionService) {}

    /**
     * @param  array{page: int, per_page: int, search: string, sort: string, direction: string}  $filters
     * @return array{data: list<array<string, mixed>>, pagination: array{current_page: int, per_page: int, total: int, last_page: int}}
     */
    public function search(array $filters, int $schoolId): array
    {
        $query = $this->excursionService->getExcursionsQuery($schoolId);
        $search = trim($filters['search']);

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('eidos_ekdromis', 'like', "%{$search}%")
                    ->orWhere('proorismos', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhere('ar_prot', 'like', "%{$search}%");
            });
        }

        $columns = [
            'index' => 'excursions.id',
            'type' => 'excursions.eidos_ekdromis',
            'number' => 'excursions.a_arithmos',
            'date' => 'excursions.hmera_ekdromis_anaxorisis',
            'notes' => 'excursions.paratiriseis',
            'submitted' => 'excursions.submit_datetime',
            'status' => 'excursions.status',
        ];

        $query->orderBy($columns[$filters['sort']], $filters['direction']);

        if ($filters['sort'] !== 'index') {
            $query->orderByDesc('excursions.id');
        }

        $paginator = $query->paginate($filters['per_page'], ['excursions.*'], 'page', $filters['page']);
        $firstItem = $paginator->firstItem() ?? 1;

        $data = $paginator->getCollection()->values()->map(function ($excursion, int $index) use ($firstItem): array {
            return [
                'index' => $firstItem + $index,
                'id' => $excursion->id,
                'eidos_ekdromis' => $excursion->eidos_ekdromis,
                'a_arithmos' => $excursion->a_arithmos,
                'hmera_ekdromis_anaxorisis' => $excursion->hmera_ekdromis_anaxorisis?->format('d/m/Y'),
                'paratiriseis' => $excursion->paratiriseis,
                'submit_datetime' => $excursion->submit_datetime?->format('d/m/Y H:i:s'),
                'status' => $excursion->status instanceof ExcursionStatus ? $excursion->status->value : (string) $excursion->status,
                'ar_prot' => $excursion->ar_prot,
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
