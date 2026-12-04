<?php

namespace Database\Seeders;

use App\Enums\ExcursionStatus;
use App\Models\Excursion;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

class PaginationDemoExcursionsSeeder extends Seeder
{
    public function run(): void
    {
        $schoolYear = SchoolYear::query()
            ->where('is_current', true)
            ->firstOrFail();
        $school = School::query()
            ->where('school_year_id', $schoolYear->id)
            ->whereHas('excursions', function (Builder $query) use ($schoolYear): void {
                $query->where('school_year_id', $schoolYear->id);
                $query->where(function (Builder $query): void {
                    $query->whereNull('ar_prot_sxoleiou')
                        ->orWhere('ar_prot_sxoleiou', 'not like', 'PAGINATION-DEMO-%');
                });
            })
            ->orderBy('id')
            ->first()
            ?? School::query()
                ->where('school_year_id', $schoolYear->id)
                ->orderBy('id')
                ->firstOrFail();

        for ($number = 1; $number <= 50; $number++) {
            $identifier = str_pad((string) $number, 3, '0', STR_PAD_LEFT);
            $departureDate = now()->addDays($number)->toDateString();

            Excursion::query()->updateOrCreate(
                [
                    'school_year_id' => $schoolYear->id,
                    'ar_prot_sxoleiou' => 'PAGINATION-DEMO-'.$identifier,
                ],
                [
                    'school_id' => $school->id,
                    'eidos_ekdromis' => 'Σχολικός Περίπατος',
                    'status' => ExcursionStatus::DRAFT,
                    'a_arithmos' => 'DEMO-'.$identifier,
                    'proorismos' => 'Δοκιμή σελιδοποίησης '.$identifier,
                    'paratiriseis' => 'Εγγραφή παραδείγματος για έλεγχο της σελιδοποίησης.',
                    'hmera_ekdromis_anaxorisis' => $departureDate,
                    'hmera_epistrofis' => $departureDate,
                    'ar_mathiton' => 20,
                ],
            );
        }
    }
}
