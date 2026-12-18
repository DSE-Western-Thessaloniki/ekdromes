<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureCasAccountHasAccess;
use App\Models\Excursion;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Subfission\Cas\Middleware\CASAuth;
use Tests\TestCase;

class AdminSchoolContextTest extends TestCase
{
    use RefreshDatabase;

    protected SchoolYear $year;

    protected School $school1;

    protected School $school2;

    protected Excursion $excursion1;

    protected Excursion $excursion2;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test data
        $this->year = SchoolYear::create([
            'sxoliko_etos' => '2026_2027',
            'is_current' => true,
        ]);

        $this->school1 = School::create([
            'school_year_id' => $this->year->id,
            'kodikos_sxoleiou' => '1901000',
            'typos_sxoleiou' => 'ΓΥΜΝΑΣΙΟ',
            'displayname' => 'Γυμνάσιο Θεσσαλονίκης 1',
            'email' => 'school1@example.com',
            'phonenumbers' => '2310000001',
        ]);

        $this->school2 = School::create([
            'school_year_id' => $this->year->id,
            'kodikos_sxoleiou' => '1901001',
            'typos_sxoleiou' => 'ΛΥΚΕΙΟ',
            'displayname' => 'Λύκειο Θεσσαλονίκης 1',
            'email' => 'school2@example.com',
            'phonenumbers' => '2310000002',
        ]);

        $this->excursion1 = Excursion::create([
            'school_year_id' => $this->year->id,
            'school_id' => $this->school1->id,
            'kodikos_sxoleiou' => $this->school1->kodikos_sxoleiou,
            'eidos_ekdromis' => 'Σχολικός Περίπατος',
            'proorismos' => 'Θεσσαλονίκη',
            'hmera_ekdromis_anaxorisis' => '2026-11-05',
            'hmera_epistrofis' => '2026-11-05',
            'ora_anaxorisis' => '08:00:00',
            'ora_epistrofis' => '14:00:00',
            'ar_mathiton' => 20,
            'onoma_arxigos' => 'Γιάννης Παπαδόπουλος',
            'status' => 'ΠΡΟΣΩΡΙΝΑ ΑΠΟΘΗΚΕΥΜΕΝΗ',
        ]);

        $this->excursion2 = Excursion::create([
            'school_year_id' => $this->year->id,
            'school_id' => $this->school2->id,
            'kodikos_sxoleiou' => $this->school2->kodikos_sxoleiou,
            'eidos_ekdromis' => 'Ημερήσια εκδρομή',
            'proorismos' => 'Αθήνα',
            'hmera_ekdromis_anaxorisis' => '2026-12-01',
            'hmera_epistrofis' => '2026-12-01',
            'ora_anaxorisis' => '07:00:00',
            'ora_epistrofis' => '19:00:00',
            'ar_mathiton' => 30,
            'onoma_arxigos' => 'Μαρία Νικολάου',
            'status' => 'ΠΡΟΣΩΡΙΝΑ ΑΠΟΘΗΚΕΥΜΕΝΗ',
        ]);
    }

    public function test_admin_can_access_dashboard(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->session(['cas_is_admin' => true, 'cas_model_category' => 'user'])
            ->get(route('admin.index'));

        $response->assertOk();
        $response->assertViewIs('admin.index');
        $response->assertViewHas('apiUrl');
        $response->assertViewHas('currentYear');
        $response->assertSee('data-excursion-list', false);
    }

    public function test_non_admin_cannot_access_admin_dashboard(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->session(['cas_is_admin' => false, 'cas_model_category' => 'school'])
            ->get(route('admin.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_select_school(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->session(['cas_is_admin' => true, 'cas_model_category' => 'user'])
            ->post(route('admin.select-school'), [
                'school_id' => $this->school1->id,
            ]);

        $response->assertRedirect(route('admin.index'));
        $response->assertSessionHas('admin_selected_school', $this->school1->id);
    }

    public function test_admin_cannot_select_nonexistent_school(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->session(['cas_is_admin' => true, 'cas_model_category' => 'user'])
            ->post(route('admin.select-school'), [
                'school_id' => 999,
            ]);

        $response->assertRedirect(route('admin.index'));
        $response->assertSessionHas('errors');
    }

    public function test_admin_can_clear_school_selection(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->session(['cas_is_admin' => true, 'cas_model_category' => 'user', 'admin_selected_school' => $this->school1->id])
            ->post(route('admin.clear-school'));

        $response->assertRedirect(route('admin.index'));
        $this->assertNull(Session::get('admin_selected_school'));
    }

    public function test_admin_can_view_excursions_by_school(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->session(['cas_is_admin' => true, 'cas_model_category' => 'user'])
            ->get(route('admin.excursions-by-school', $this->school1->kodikos_sxoleiou));

        $response->assertStatus(200);
        $response->assertViewIs('admin.excursions-by-school');
        $response->assertViewHas('school', $this->school1);
        $response->assertViewHas('excursions');
    }

    public function test_admin_can_only_see_selected_school_excursions(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->session(['cas_is_admin' => true, 'cas_model_category' => 'user'])
            ->get(route('admin.excursions-by-school', $this->school1->kodikos_sxoleiou));

        $excursions = $response->viewData('excursions');
        $this->assertCount(1, $excursions);
        $this->assertEquals($this->excursion1->id, $excursions->first()->id);
        $response->assertSee('aria-label="Εκδρομές σχολικής μονάδας"', false);
        $response->assertSee('inline-flex whitespace-nowrap rounded-full border border-amber-200', false);
    }

    public function test_admin_search_includes_excursions_from_all_schools_when_none_is_selected(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->withSession(['cas_model_category' => 'user'])
            ->postJson(route('api.excursion.search'), []);

        $response->assertOk();
        $response->assertJsonPath('pagination.total', 2);
        $response->assertJsonPath('data.0.school.id', $this->school2->id);
    }

    public function test_admin_excursion_search_has_session_support_for_school_selection(): void
    {
        $route = app('router')->getRoutes()->getByName('api.excursion.search');

        $this->assertNotNull($route);
        $this->assertContains('web', $route->gatherMiddleware());
    }

    public function test_admin_dashboard_renders_search_controls_for_the_excursion_list(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->session(['cas_is_admin' => true, 'cas_model_category' => 'user'])
            ->get(route('admin.index'));

        $response->assertSee('data-search', false);
        $response->assertSee('data-sort', false);
        $response->assertSee('data-page-size', false);
        $response->assertSee('data-cards', false);
        $response->assertSee('data-table-body', false);
    }

    public function test_admin_dashboard_renders_an_accessibly_labeled_excursion_table(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->session(['cas_is_admin' => true, 'cas_model_category' => 'user'])
            ->get(route('admin.index'));

        $response->assertSee('aria-label="Λίστα όλων των εκδρομών"', false);
        $response->assertSee('aria-label="Σελιδοποίηση εκδρομών"', false);
    }

    public function test_excursion_search_marks_only_drafts_as_deletable(): void
    {
        $this->excursion1->update(['status' => 'ΥΠΟΒΛΗΘΗΚΕ']);

        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->withSession(['cas_model_category' => 'user'])
            ->postJson(route('api.excursion.search'), [
                'page' => 1,
                'per_page' => 10,
                'sort' => 'index',
                'direction' => 'asc',
            ]);

        $response->assertOk();
        $response->assertJsonPath('pagination.current_page', 1);
        $response->assertJsonPath('pagination.total', 2);
        $response->assertJsonPath('data.0.id', $this->excursion1->id);
        $response->assertJsonPath('data.0.isDraft', false);
        $response->assertJsonPath('data.1.id', $this->excursion2->id);
        $response->assertJsonPath('data.1.isDraft', true);
    }

    public function test_admin_selected_school_filter_is_applied_from_the_session(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->withSession([
                'cas_model_category' => 'user',
                'admin_selected_school' => $this->school1->id,
            ])
            ->postJson(route('api.excursion.search'), [
                'school_id' => $this->school2->id,
                'page' => 1,
                'per_page' => 10,
            ]);

        $response->assertOk();
        $response->assertJsonPath('pagination.total', 1);
        $response->assertJsonPath('data.0.school.id', $this->school1->id);
    }

    public function test_non_admin_cannot_select_school(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->session(['cas_is_admin' => false, 'cas_model_category' => 'school'])
            ->post(route('admin.select-school'), [
                'school_code' => $this->school1->kodikos_sxoleiou,
            ]);

        $response->assertForbidden();
    }

    public function test_non_admin_cannot_view_excursions_by_school(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->session(['cas_is_admin' => false, 'cas_model_category' => 'school'])
            ->get(route('admin.excursions-by-school', $this->school1->kodikos_sxoleiou));

        $response->assertForbidden();
    }

    public function test_school_search_uses_the_session_school_not_a_request_school_id(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->withSession(['school' => $this->school1])
            ->postJson(route('api.school.excursion.search'), [
                'page' => 1,
                'per_page' => 10,
                'school_id' => $this->school2->id,
            ]);

        $response->assertOk();
        $response->assertJsonPath('pagination.total', 1);
        $response->assertJsonPath('data.0.id', $this->excursion1->id);
    }

    public function test_admin_search_rejects_unlisted_sort_columns(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->withSession(['cas_model_category' => 'user'])
            ->postJson(route('api.excursion.search'), ['sort' => 'id desc']);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['sort']);
    }

    public function test_admin_search_filters_excursions_by_search_text(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->withSession(['cas_model_category' => 'user'])
            ->postJson(route('api.excursion.search'), ['search' => 'Ημερήσια']);

        $response->assertOk();
        $response->assertJsonPath('pagination.total', 1);
        $response->assertJsonPath('data.0.id', $this->excursion2->id);
    }

    public function test_admin_search_sorts_excursions_by_school_name(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->withSession(['cas_model_category' => 'user'])
            ->postJson(route('api.excursion.search'), [
                'sort' => 'school',
                'direction' => 'asc',
            ]);

        $response->assertOk();
        $response->assertJsonPath('data.0.school.id', $this->school1->id);
        $response->assertJsonPath('data.1.school.id', $this->school2->id);
    }

    public function test_search_rejects_page_and_page_size_out_of_bounds(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->withSession(['cas_model_category' => 'user'])
            ->postJson(route('api.excursion.search'), [
                'page' => 0,
                'per_page' => 51,
            ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors(['page', 'per_page']);
    }

    public function test_school_search_returns_forbidden_without_a_school_session(): void
    {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->postJson(route('api.school.excursion.search'), []);

        $response->assertForbidden();
    }
}
