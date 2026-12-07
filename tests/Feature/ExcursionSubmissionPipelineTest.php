<?php

namespace Tests\Feature;

use App\Enums\ExcursionStatus;
use App\Http\Controllers\ExcursionController;
use App\Models\Excursion;
use App\Models\School;
use App\Models\SchoolYear;
use App\Services\ExcursionFieldMap;
use App\Services\ExcursionService;
use App\Services\FileService;
use App\Services\PdfService;
use App\Services\ProtocolService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ExcursionSubmissionPipelineTest extends TestCase
{
    use RefreshDatabase;

    protected SchoolYear $year;

    protected School $school;

    protected Excursion $excursion;

    protected function setUp(): void
    {
        parent::setUp();

        // Create test data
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

        $this->excursion = Excursion::create([
            'school_year_id' => $this->year->id,
            'school_id' => $this->school->id,
            'eidos_ekdromis' => 'Σχολικός Περίπατος',
            'proorismos' => 'Θεσσαλονίκη',
            'hmera_ekdromis_anaxorisis' => '2026-11-05',
            'hmera_epistrofis' => '2026-11-05',
            'ora_anaxorisis' => '08:00:00',
            'ora_epistrofis' => '14:00:00',
            'ar_mathiton' => 20,
            'onoma_arxigos' => 'Γιάννης Παπαδόπουλος',
            'status' => 'ΠΡΟΣΩΡΙΝΑ ΑΠΟΘΗΚΕΥΜΕΝΗ',
            // Required submission fields
            'ar_prot_sxoleiou' => '123/2026',
            'onoma_ypografonta' => 'Γιάννης Παπαδόπουλος',
            'prosfonisi_ypografonta' => 'Δ/ντής',
            'hmera_diavivastikou' => '2026-08-28',
            'ar_prajis_syllogou' => '45/2026',
        ]);
    }

    public function test_pdf_service_generates_transmittal_letter(): void
    {
        Storage::fake('local');
        $pdfService = new PdfService;

        $result = $pdfService->generateExcursionFiles($this->excursion);

        // Check if PDF was generated (should return filename)
        $this->assertIsString($result[0]);
        $this->assertStringContainsString('A_', $result[0]);
        $this->assertStringContainsString('.pdf', $result[0]);
    }

    public function test_file_service_lists_files_for_excursion(): void
    {
        $fileService = new FileService;

        // Get file list (should be empty initially as no files are uploaded in test)
        $files = $fileService->getFileList($this->excursion);

        // Should return an array
        $this->assertIsArray($files);
    }

    public function test_excursion_service_validates_submission(): void
    {
        $service = new ExcursionService($this->year);

        // Test that validation passes when all required fields are present
        $missing = $service->validateSubmissionRequirements($this->excursion);
        $this->assertEmpty($missing, 'All required fields should be present');

        // Test that validation fails when required field is missing
        $this->excursion->ar_prot_sxoleiou = '';
        $this->excursion->save();
        $missing = $service->validateSubmissionRequirements($this->excursion);
        $this->assertContains('αριθμός πρωτοκόλλου σχολείου', $missing);
    }

    public function test_excursion_can_be_submitted(): void
    {
        $service = new ExcursionService($this->year);

        // Should be able to submit when all requirements are met
        $this->assertTrue($service->canSubmit($this->excursion));

        // Should not be able to submit when required field is empty
        $this->excursion->onoma_ypografonta = '';
        $this->excursion->save();
        $this->assertFalse($service->canSubmit($this->excursion));
    }

    public function test_submission_updates_excursion_status(): void
    {
        $service = new ExcursionService($this->year);

        $this->assertFalse($this->excursion->isSubmitted());

        // Submit the excursion
        $protocolNumber = '123/2026-08-29';
        $submitted = $service->submit($this->excursion, $protocolNumber);

        $this->assertTrue($submitted->isSubmitted());
        $this->assertEquals(ExcursionStatus::SUBMITTED, $submitted->status);
        $this->assertEquals($protocolNumber, $submitted->ar_prot);
    }

    public function test_protocol_service_does_not_log_in_without_credentials(): void
    {
        $baseUrl = 'https://protocol.example.test/protocol';
        config([
            'ekdromes.eprotocol_base_url' => $baseUrl,
            'ekdromes.eprotocol_username' => '',
            'ekdromes.eprotocol_password' => '',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            $baseUrl.'/index.php' => Http::response('', 200),
        ]);

        Storage::fake('local');
        $mainFile = $this->excursion->id.'A_transmittal.pdf';
        Storage::disk('local')->put(
            'arxeia/'.$this->year->sxoliko_etos.'/'.$this->school->kodikos_sxoleiou.'/'.$mainFile,
            'transmittal contents'
        );

        $result = (new ProtocolService)->submitToProtocol($this->excursion, [$mainFile]);

        $this->assertNull($result);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
            && $request->url() === $baseUrl.'/index.php'
        );
    }

    public function test_submission_pipeline_validation_flow(): void
    {
        $excursionService = new ExcursionService($this->year);
        $fileService = new FileService;

        // Step 1: Validate all required fields are present
        $missing = $excursionService->validateSubmissionRequirements($this->excursion);
        $this->assertEmpty($missing);

        // Step 2: Check if files exist (in test, folder may not exist)
        $fileService->getFileList($this->excursion);
        // Files list structure is validated, even if empty

        // Step 3: Validate submission can proceed
        $this->assertTrue($excursionService->canSubmit($this->excursion));

        // Step 4: Verify submission would update status correctly
        $protocolNumber = 'TEST-123-2026';
        $submitted = $excursionService->submit($this->excursion, $protocolNumber);
        $this->assertEquals(ExcursionStatus::SUBMITTED, $submitted->status);
    }

    public function test_submission_can_skip_protocol_in_manual_testing_mode(): void
    {
        config(['ekdromes.skip_protocol_submission' => true]);

        $fileService = Mockery::mock(FileService::class);
        $fileService->shouldReceive('getFileList')
            ->once()
            ->with($this->excursion)
            ->andReturn(['document.pdf']);
        $fileService->shouldReceive('makeFilesFinal')
            ->once()
            ->with($this->excursion);

        $pdfService = Mockery::mock(PdfService::class);
        $protocolService = Mockery::mock(ProtocolService::class);
        $protocolService->shouldNotReceive('submitToProtocol');

        $controller = new ExcursionController(
            new ExcursionService($this->year),
            $fileService,
            $pdfService,
            $protocolService,
            new ExcursionFieldMap,
        );

        $controller->submit($this->excursion);

        $submitted = $this->excursion->fresh();
        $this->assertTrue($submitted->isSubmitted());
        $this->assertSame('TEST-'.$this->excursion->id, $submitted->ar_prot);
    }
}
