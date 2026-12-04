<?php

namespace Tests\Feature;

use App\Enums\ExcursionStatus;
use App\Models\Excursion;
use App\Models\School;
use App\Models\SchoolYear;
use Database\Seeders\PaginationDemoExcursionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaginationDemoExcursionsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_repeatable_pagination_demo_drafts(): void
    {
        $schoolYear = SchoolYear::create([
            'sxoliko_etos' => '2026_2027',
            'is_current' => true,
        ]);
        $unrelatedSchool = School::create([
            'school_year_id' => $schoolYear->id,
            'kodikos_sxoleiou' => '1901000',
            'typos_sxoleiou' => 'ΓΥΜΝΑΣΙΟ',
            'displayname' => 'Unrelated Demo School',
            'email' => 'unrelated@example.test',
            'phonenumbers' => '2310000000',
        ]);
        Excursion::create([
            'school_year_id' => $schoolYear->id,
            'school_id' => $unrelatedSchool->id,
            'ar_prot_sxoleiou' => 'PAGINATION-DEMO-001',
            'eidos_ekdromis' => 'Σχολικός Περίπατος',
            'status' => ExcursionStatus::DRAFT,
        ]);
        $school = School::create([
            'school_year_id' => $schoolYear->id,
            'kodikos_sxoleiou' => '1901001',
            'typos_sxoleiou' => 'ΓΥΜΝΑΣΙΟ',
            'displayname' => 'Pagination Demo School',
            'email' => 'pagination@example.test',
            'phonenumbers' => '2310000001',
        ]);
        Excursion::create([
            'school_year_id' => $schoolYear->id,
            'school_id' => $school->id,
            'eidos_ekdromis' => 'Σχολικός Περίπατος',
            'status' => ExcursionStatus::DRAFT,
        ]);

        $this->seed(PaginationDemoExcursionsSeeder::class);
        $this->seed(PaginationDemoExcursionsSeeder::class);

        $this->assertDatabaseCount('excursions', 51);
        $this->assertDatabaseHas('excursions', [
            'school_year_id' => $schoolYear->id,
            'school_id' => $school->id,
            'ar_prot_sxoleiou' => 'PAGINATION-DEMO-001',
            'status' => ExcursionStatus::DRAFT->value,
        ]);
    }
}
