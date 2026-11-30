<?php

use App\Enums\ExcursionStatus;
use App\Http\Middleware\EnsureCasAccountHasAccess;
use App\Models\Excursion;
use App\Models\School;
use App\Models\SchoolYear;
use App\Services\ExcursionFieldMap;
use App\Services\ExcursionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Subfission\Cas\Middleware\CASAuth;

beforeEach(function (): void {
    $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class]);

    $this->year = SchoolYear::create([
        'sxoliko_etos' => '2026_2027',
        'is_current' => true,
    ]);

    $this->school = School::create([
        'school_year_id' => $this->year->id,
        'kodikos_sxoleiou' => '1901000',
        'typos_sxoleiou' => 'ΓΥΜΝΑΣΙΟ',
        'displayname' => 'Γυμνάσιο Δοκιμής',
        'email' => 'school@example.com',
        'phonenumbers' => '2310000000',
    ]);

    $this->withSession(['school' => $this->school]);

    $this->fieldMap = new ExcursionFieldMap;
});

it('passes field map to create view', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->get(route('excursion.create'));

    $response->assertStatus(200);
    $response->assertViewHas('fieldMap');
    $response->assertViewHas('types');
});

it('passes field map to edit view', function (): void {
    $excursion = Excursion::create([
        'school_year_id' => $this->year->id,
        'school_id' => $this->school->id,
        'kodikos_sxoleiou' => $this->school->kodikos_sxoleiou,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'hmera_ekdromis_anaxorisis' => '2026-11-05',
        'status' => 'ΠΡΟΣΩΡΙΝΑ ΑΠΟΘΗΚΕΥΜΕΝΗ',
    ]);

    $response = $this->withoutMiddleware(CASAuth::class)
        ->get(route('excursion.edit', $excursion));

    $response->assertStatus(200);
    $response->assertViewHas('fieldMap');
    $response->assertSee('data-unsaved-changes-form');
    $response->assertSee('data-unsaved-changes-link');
    $response->assertSee('id="mobile-navigation"', false);
    $response->assertSee('aria-controls="mobile-navigation"', false);
    $response->assertSee('focus-visible:outline-2', false);
    $response->assertSee('sm:w-auto', false);
    $response->assertSee('Αποθήκευση');
    $response->assertDontSee('<fieldset disabled', false);
});

it('renders submitted excursions as read-only and hides the save button', function (): void {
    $excursion = Excursion::create([
        'school_year_id' => $this->year->id,
        'school_id' => $this->school->id,
        'kodikos_sxoleiou' => $this->school->kodikos_sxoleiou,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'hmera_ekdromis_anaxorisis' => '2026-11-05',
        'status' => ExcursionStatus::SUBMITTED,
    ]);

    $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
        ->withSession(['school' => $this->school])
        ->get(route('excursion.edit', $excursion));

    $response->assertOk();
    $response->assertSee('disabled  class="min-w-0"', false);
    $response->assertSee('Θεσσαλονίκη');
    $response->assertDontSee('Αποθήκευση Αλλαγών');
});

it('hides the file uploader for submitted excursions', function (): void {
    $excursion = Excursion::create([
        'school_year_id' => $this->year->id,
        'school_id' => $this->school->id,
        'kodikos_sxoleiou' => $this->school->kodikos_sxoleiou,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'hmera_ekdromis_anaxorisis' => '2026-11-05',
        'status' => ExcursionStatus::SUBMITTED,
    ]);

    $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
        ->withSession(['school' => $this->school])
        ->get(route('excursion.files', $excursion));

    $response->assertOk();
    $response->assertDontSee('fileUploader(', false);
    $response->assertDontSee('Επιπλέον Αρχεία');
    $response->assertSee('Δεν είναι δυνατή η προσθήκη ή αλλαγή αρχείων.');
});

it('rejects uploads to submitted excursions without storing the file', function (): void {
    $excursion = Excursion::create([
        'school_year_id' => $this->year->id,
        'school_id' => $this->school->id,
        'kodikos_sxoleiou' => $this->school->kodikos_sxoleiou,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'hmera_ekdromis_anaxorisis' => '2026-11-05',
        'status' => ExcursionStatus::SUBMITTED,
    ]);
    $uploadRoot = sys_get_temp_dir().'/ekdromes-uploads-'.bin2hex(random_bytes(8));
    config(['ekdromes.arxeia_path' => $uploadRoot]);

    try {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->withSession(['school' => $this->school, 'cas_model_category' => 'school'])
            ->post(route('excursion.upload-file', $excursion), [
                'file' => UploadedFile::fake()->create('attachment.txt', 1, 'text/plain'),
            ]);

        $response->assertForbidden();
        $this->assertFileDoesNotExist($uploadRoot.'/2026_2027/1901000/'.$excursion->id.'U_attachment.txt');
    } finally {
        File::deleteDirectory($uploadRoot);
    }
});

it('hides another school’s excursion from file upload requests', function (): void {
    $otherSchool = School::create([
        'school_year_id' => $this->year->id,
        'kodikos_sxoleiou' => '1902000',
        'typos_sxoleiou' => 'ΓΥΜΝΑΣΙΟ',
        'displayname' => 'Άλλο Γυμνάσιο',
        'phonenumbers' => '2310000001',
        'email' => 'other-school@example.com',
    ]);
    $excursion = Excursion::create([
        'school_year_id' => $this->year->id,
        'school_id' => $otherSchool->id,
        'kodikos_sxoleiou' => $otherSchool->kodikos_sxoleiou,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'hmera_ekdromis_anaxorisis' => '2026-11-05',
        'status' => 'ΠΡΟΣΩΡΙΝΑ ΑΠΟΘΗΚΕΥΜΕΝΗ',
    ]);

    $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
        ->withSession(['school' => $this->school, 'cas_model_category' => 'school'])
        ->post(route('excursion.upload-file', $excursion), [
            'file' => UploadedFile::fake()->create('attachment.txt', 1, 'text/plain'),
        ]);

    $response->assertNotFound();
});

it('allows a school to upload a file to its draft excursion', function (): void {
    $excursion = Excursion::create([
        'school_year_id' => $this->year->id,
        'school_id' => $this->school->id,
        'kodikos_sxoleiou' => $this->school->kodikos_sxoleiou,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'hmera_ekdromis_anaxorisis' => '2026-11-05',
        'status' => 'ΠΡΟΣΩΡΙΝΑ ΑΠΟΘΗΚΕΥΜΕΝΗ',
    ]);
    $uploadRoot = sys_get_temp_dir().'/ekdromes-uploads-'.bin2hex(random_bytes(8));
    config(['ekdromes.arxeia_path' => $uploadRoot]);

    try {
        $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
            ->withSession(['school' => $this->school, 'cas_model_category' => 'school'])
            ->post(route('excursion.upload-file', $excursion), [
                'file' => UploadedFile::fake()->create('attachment.txt', 1, 'text/plain'),
            ]);

        $response->assertRedirect(route('excursion.files', $excursion));
        $this->assertFileExists($uploadRoot.'/2026_2027/1901000/'.$excursion->id.'U_attachment.txt');
    } finally {
        File::deleteDirectory($uploadRoot);
    }
});

it('rejects update requests for submitted excursions without changing their data', function (): void {
    $excursion = Excursion::create([
        'school_year_id' => $this->year->id,
        'school_id' => $this->school->id,
        'kodikos_sxoleiou' => $this->school->kodikos_sxoleiou,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'hmera_ekdromis_anaxorisis' => '2026-11-05',
        'status' => ExcursionStatus::SUBMITTED,
    ]);

    $response = $this->withoutMiddleware([CASAuth::class, EnsureCasAccountHasAccess::class])
        ->withSession(['cas_model_category' => 'user'])
        ->put(route('excursion.update', $excursion), [
            'eidos_ekdromis' => 'Σχολικός Περίπατος',
            'proorismos' => 'Αθήνα',
        ]);

    $response->assertForbidden();
    $this->assertDatabaseHas('excursions', [
        'id' => $excursion->id,
        'proorismos' => 'Θεσσαλονίκη',
        'status' => ExcursionStatus::SUBMITTED->value,
    ]);
});

it('resolves a Blade component for every excursion form type', function (): void {
    $service = app(ExcursionService::class);

    foreach ($service->getExcursionTypes() as $type => $definition) {
        $excursion = new Excursion(['eidos_ekdromis' => $type]);
        $component = $service->formComponent($excursion);

        $this->assertNotSame('', $component, $type);
        $this->assertTrue(view()->exists('components.'.$component), $type);
    }
});

it('renders a readonly calculated duration for every form with a return date', function (): void {
    $service = app(ExcursionService::class);
    $formsWithReturnDate = 0;
    $checkedComponents = [];

    foreach ($service->getExcursionTypes() as $type => $definition) {
        $excursion = new Excursion(['eidos_ekdromis' => $type]);
        $component = $service->formComponent($excursion);

        if (isset($checkedComponents[$component])) {
            continue;
        }

        $checkedComponents[$component] = true;
        $html = view('components.'.$component, ['excursion' => $excursion])->render();

        if (! str_contains($html, 'id="hmera_epistrofis"')) {
            continue;
        }

        $formsWithReturnDate++;

        preg_match('/<input\b[^>]*\bid="diarkeia_hmeres"[^>]*>/s', $html, $durationInput);
        preg_match('/<input\b[^>]*\bid="hmera_epistrofis"[^>]*>/s', $html, $returnDateInput);

        $this->assertArrayHasKey(0, $durationInput, $type);
        $this->assertStringContainsString('readonly', $durationInput[0], $type);
        $this->assertArrayHasKey(0, $returnDateInput, $type);
        $this->assertStringNotContainsString('readonly', $returnDateInput[0], $type);
    }

    $this->assertSame(11, $formsWithReturnDate);
});

it('filters excursion types to those allowed for the active school type', function (): void {
    $types = app(ExcursionService::class)->getExcursionTypes($this->school);

    $this->assertArrayHasKey('Σχολικός Περίπατος', $types);
    $this->assertArrayNotHasKey('Πολυήμερη τελευταίας τάξης στο εσωτερικό', $types);
});

it('does not show excursion types unavailable to the active school', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->withSession(['school' => $this->school])
        ->get(route('excursion.create', ['IKnowWhatIAmDoing' => true]));

    $response->assertSee('Σχολικός Περίπατος');
    $response->assertDontSee('Πολυήμερη τελευταίας τάξης στο εσωτερικό');
    $response->assertSee('admin-list-table', false);
    $response->assertSee('overflow-x-auto', false);
});

it('rejects creating an excursion type unavailable to the active school', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->withSession(['school' => $this->school])
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'Πολυήμερη τελευταίας τάξης στο εσωτερικό',
        ]);

    $response->assertSessionHasErrors('eidos_ekdromis');
    $this->assertDatabaseMissing('excursions', [
        'school_id' => $this->school->id,
        'eidos_ekdromis' => 'Πολυήμερη τελευταίας τάξης στο εσωτερικό',
    ]);
});

it('rejects updating an excursion to a type unavailable to its school', function (): void {
    $excursion = Excursion::create([
        'school_year_id' => $this->year->id,
        'school_id' => $this->school->id,
        'kodikos_sxoleiou' => $this->school->kodikos_sxoleiou,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'hmera_ekdromis_anaxorisis' => '2026-11-05',
        'status' => 'ΠΡΟΣΩΡΙΝΑ ΑΠΟΘΗΚΕΥΜΕΝΗ',
    ]);

    $response = $this->withoutMiddleware(CASAuth::class)
        ->withSession(['school' => $this->school])
        ->put(route('excursion.update', $excursion), [
            'eidos_ekdromis' => 'Πολυήμερη τελευταίας τάξης στο εσωτερικό',
        ]);

    $response->assertSessionHasErrors('eidos_ekdromis');
    $this->assertDatabaseHas('excursions', [
        'id' => $excursion->id,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
    ]);
});

it('creates excursion with peripatos type fields', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->withSession(['school' => $this->school])
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'peripatos',
            'proorismos' => 'Θεσσαλονίκη',
            'hmera_ekdromis_anaxorisis' => '2026-11-05',
            'ar_prajis_syllogou' => '123/2026',
            'a_arithmos' => '1',
            'metaforika_mesa' => 'Πεζή',
        ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('excursions', [
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'ar_prajis_syllogou' => '123/2026',
    ]);
});

it('validates required fields for peripatos type', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'peripatos',
        ]);

    $response->assertSessionHasErrors(['proorismos', 'hmera_ekdromis_anaxorisis', 'ar_prajis_syllogou', 'a_arithmos']);
});

it('preserves submitted create values after validation fails', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->from(route('excursion.create', ['excursionType' => 'peripatos', 'informed' => true]))
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'peripatos',
            'proorismos' => 'Νέος Προορισμός',
            'hmera_ekdromis_anaxorisis' => 'not-a-date',
            'ar_prajis_syllogou' => '123/2026',
            'a_arithmos' => '1',
        ]);

    $response->assertSessionHasErrors('hmera_ekdromis_anaxorisis');
    $response->assertSessionHasInput('proorismos', 'Νέος Προορισμός');
});

it('renders accessible inline feedback when excursion dates are invalid', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->followingRedirects()
        ->from(route('excursion.create', ['excursionType' => 'Σχολικός Περίπατος', 'informed' => true]))
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'Σχολικός Περίπατος',
            'proorismos' => 'Νέος Προορισμός',
            'hmera_ekdromis_anaxorisis' => 'not-a-date',
            'ar_prajis_syllogou' => '123/2026',
            'a_arithmos' => '1',
        ]);

    $response->assertSee('aria-invalid="true"', false);
    $response->assertSee('id="hmera_ekdromis_anaxorisis-error"', false);
});

it('validates required fields for hmerisiaxoris type', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'hmerisiaxoris',
            'proorismos' => 'Θεσσαλονίκη',
            'hmera_ekdromis_anaxorisis' => '2026-11-05',
        ]);

    $response->assertSessionHasErrors(['ar_prajis_syllogou', 'a_arithmos', 'ar_mathiton', 'ar_metakinoumenon', 'plithos_synodoi']);
});

it('validates required fields for ekp_exotiko type', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'ekp_exotiko',
            'proorismos' => 'Βερολίνο',
            'hmera_ekdromis_anaxorisis' => '2026-11-05',
        ]);

    $response->assertSessionHasErrors([
        'ar_prajis_syllogou', 'a_arithmos', 'ar_metakinoumenon', 'plithos_synodoi',
    ]);
});

it('validates required fields for erasmus2 type', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'erasmus2',
            'proorismos' => 'Βερολίνο',
            'hmera_ekdromis_anaxorisis' => '2026-11-05',
        ]);

    $response->assertSessionHasErrors(['plithos_synodoi']);
});

it('rejects invalid excursion type', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'invalid_type',
            'proorismos' => 'Θεσσαλονίκη',
            'hmera_ekdromis_anaxorisis' => '2026-11-05',
        ]);

    $response->assertSessionHasErrors(['eidos_ekdromis']);
});

it('updates excursion with type-specific validation', function (): void {
    $excursion = Excursion::create([
        'school_year_id' => $this->year->id,
        'school_id' => $this->school->id,
        'kodikos_sxoleiou' => $this->school->kodikos_sxoleiou,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'hmera_ekdromis_anaxorisis' => '2026-11-05',
        'ar_prajis_syllogou' => '123/2026',
        'a_arithmos' => '1',
        'status' => 'ΠΡΟΣΩΡΙΝΑ ΑΠΟΘΗΚΕΥΜΕΝΗ',
    ]);

    $response = $this->withoutMiddleware(CASAuth::class)
        ->put(route('excursion.update', $excursion), [
            'eidos_ekdromis' => 'Σχολικός Περίπατος',
            'proorismos' => 'Λαγκαδάς',
            'hmera_ekdromis_anaxorisis' => '2026-11-10',
            'ar_prajis_syllogou' => '456/2026',
            'a_arithmos' => '2',
        ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('excursions', [
        'id' => $excursion->id,
        'proorismos' => 'Λαγκαδάς',
        'ar_prajis_syllogou' => '456/2026',
    ]);
});

it('preserves submitted edit values after validation fails', function (): void {
    $excursion = Excursion::create([
        'school_year_id' => $this->year->id,
        'school_id' => $this->school->id,
        'kodikos_sxoleiou' => $this->school->kodikos_sxoleiou,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'hmera_ekdromis_anaxorisis' => '2026-11-05',
        'ar_prajis_syllogou' => '123/2026',
        'a_arithmos' => '1',
        'status' => 'ΠΡΟΣΩΡΙΝΑ ΑΠΟΘΗΚΕΥΜΕΝΗ',
    ]);

    $response = $this->withoutMiddleware(CASAuth::class)
        ->put(route('excursion.update', $excursion), [
            'eidos_ekdromis' => 'Σχολικός Περίπατος',
            'proorismos' => 'Προσωρινός Προορισμός',
            'hmera_ekdromis_anaxorisis' => 'not-a-date',
            'ar_prajis_syllogou' => '456/2026',
            'a_arithmos' => '2',
        ]);

    $response->assertSessionHasErrors('hmera_ekdromis_anaxorisis');
    $response->assertSessionHasInput('proorismos', 'Προσωρινός Προορισμός');
});

it('validates date fields for multi-day types', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->withSession(['school' => $this->school])
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'pollesesjot',
            'proorismos' => 'Θεσσαλονίκη',
            'hmera_ekdromis_anaxorisis' => '2026-11-05',
            'ar_prajis_syllogou' => '123/2026',
            'a_arithmos' => '1',
            'ar_metakinoumenon' => '20',
            'plithos_synodoi' => '2',
        ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('excursions', [
        'eidos_ekdromis' => 'Πολλήμερη Εκδρομή εκτός Τόπου Εκπαίδευσης',
    ]);
});

it('validates erasmus-specific fields for erasmus2', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->withSession(['school' => $this->school])
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'erasmus2',
            'proorismos' => 'Βερολίνο',
            'hmera_ekdromis_anaxorisis' => '2026-11-05',
            'plithos_synodoi' => '2',
            'ar_prajis_syllogou' => '100/2026',
            'a_arithmos' => '1',
            'erasmus_ar_simbasis' => '2024-1-GR01-KA2',
            'erasmus_lista_kathig_kaieidikotita' => 'Παπαδόπουλος Γιάννης ΠΛΗΡ',
        ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('excursions', [
        'eidos_ekdromis' => 'Erasmus+ ΚΑ2',
        'erasmus_ar_simbasis' => '2024-1-GR01-KA2',
    ]);
});

it('finds type key from display name for edit', function (): void {
    $excursion = Excursion::create([
        'school_year_id' => $this->year->id,
        'school_id' => $this->school->id,
        'kodikos_sxoleiou' => $this->school->kodikos_sxoleiou,
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
        'proorismos' => 'Θεσσαλονίκη',
        'hmera_ekdromis_anaxorisis' => '2026-11-05',
        'ar_prajis_syllogou' => '123/2026',
        'a_arithmos' => '1',
        'status' => 'ΠΡΟΣΩΡΙΝΑ ΑΠΟΘΗΚΕΥΜΕΝΗ',
    ]);

    $response = $this->withoutMiddleware(CASAuth::class)
        ->put(route('excursion.update', $excursion), [
            'eidos_ekdromis' => 'Σχολικός Περίπατος',
            'proorismos' => 'Νέος Προορισμός',
            'hmera_ekdromis_anaxorisis' => '2026-12-01',
            'ar_prajis_syllogou' => '789/2026',
            'a_arithmos' => '3',
        ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('excursions', [
        'id' => $excursion->id,
        'proorismos' => 'Νέος Προορισμός',
    ]);
});

it('allows empty optional fields for peripatos', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->withSession(['school' => $this->school])
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'peripatos',
            'proorismos' => 'Θεσσαλονίκη',
            'hmera_ekdromis_anaxorisis' => '2026-11-05',
            'ar_prajis_syllogou' => '123/2026',
            'a_arithmos' => '1',
        ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('excursions', [
        'eidos_ekdromis' => 'Σχολικός Περίπατος',
    ]);
});

it('allows empty optional fields for programma_esoteriko', function (): void {
    $response = $this->withoutMiddleware(CASAuth::class)
        ->withSession(['school' => $this->school])
        ->post(route('excursion.store'), [
            'eidos_ekdromis' => 'programma_esoteriko',
            'proorismos' => 'Θεσσαλονίκη',
            'hmera_ekdromis_anaxorisis' => '2026-11-05',
            'ar_prajis_syllogou' => '123/2026',
            'a_arithmos' => '1',
            'ar_metakinoumenon' => '20',
            'plithos_synodoi' => '2',
        ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('excursions', [
        'eidos_ekdromis' => 'Εκπαιδευτική Επίσκεψη μέσω Προγράμματος Εσωτερικού',
    ]);
});
