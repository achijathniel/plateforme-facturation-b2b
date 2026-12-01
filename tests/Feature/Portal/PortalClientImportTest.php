<?php

declare(strict_types=1);

namespace Tests\Feature\Portal;

use App\Enums\UserRole;
use App\Models\Client;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\TestCase;

final class PortalClientImportTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Crée un fichier .xlsx temporaire à partir de lignes brutes et le retourne sous forme d'UploadedFile.
     *
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function makeXlsxUpload(array $rows, string $filename = 'clients.xlsx'): UploadedFile
    {
        $tmpBase = tempnam(sys_get_temp_dir(), 'test_client_xlsx_');
        if ($tmpBase !== false) {
            @unlink($tmpBase);
            $path = $tmpBase.'.xlsx';
        } else {
            $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('test_client_', true).'.xlsx';
        }

        $writer = new XlsxWriter;
        $writer->openToFile($path);
        foreach ($rows as $rowValues) {
            $writer->addRow(Row::fromValues($rowValues));
        }
        $writer->close();

        return new UploadedFile(
            $path,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );
    }

    public function test_guest_cannot_access_client_import_endpoints(): void
    {
        $this->get(route('portal.clients.import.create'))
            ->assertRedirect(route('portal.login'));

        $this->get(route('portal.clients.import.template'))
            ->assertRedirect(route('portal.login'));

        $this->post(route('portal.clients.import.store'))
            ->assertRedirect(route('portal.login'));
    }

    public function test_collaborator_and_admin_are_forbidden_from_client_import_endpoints(): void
    {
        $org = Organization::factory()->create();
        $collaborator = User::factory()->create([
            'organization_id' => $org->id,
            'role' => UserRole::COLLABORATOR,
        ]);
        $admin = User::factory()->create([
            'organization_id' => null,
            'role' => UserRole::ADMIN,
        ]);

        foreach ([$collaborator, $admin] as $user) {
            $this->actingAs($user)
                ->get(route('portal.clients.import.create'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('portal.clients.import.template'))
                ->assertForbidden();

            $this->actingAs($user)
                ->post(route('portal.clients.import.store'))
                ->assertForbidden();
        }
    }

    public function test_accountant_and_director_can_view_client_import_page(): void
    {
        $org = Organization::factory()->create(['name' => 'Ivoiroise Test SA']);
        $accountant = User::factory()->create([
            'organization_id' => $org->id,
            'role' => UserRole::ACCOUNTANT,
        ]);
        $director = User::factory()->create([
            'organization_id' => $org->id,
            'role' => UserRole::DIRECTOR,
        ]);

        foreach ([$accountant, $director] as $user) {
            $this->actingAs($user)
                ->get(route('portal.clients.import.create'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Portal/Clients/Import')
                    ->where('organization.id', $org->id)
                    ->where('organization.name', 'Ivoiroise Test SA')
                );
        }
    }

    public function test_accountant_can_download_valid_xlsx_template(): void
    {
        $org = Organization::factory()->create();
        $accountant = User::factory()->create([
            'organization_id' => $org->id,
            'role' => UserRole::ACCOUNTANT,
        ]);

        $response = $this->actingAs($accountant)->get(route('portal.clients.import.template'));

        $response->assertOk();
        $response->assertHeader('content-disposition');
        $this->assertStringContainsString(
            'modele-import-clients.xlsx',
            (string) $response->headers->get('content-disposition')
        );

        $file = $response->getFile();
        $reader = new XlsxReader;
        $reader->open($file->getPathname());

        $readRows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $readRows[] = $row->toArray();
            }
            break;
        }
        $reader->close();

        $this->assertCount(2, $readRows);
        $this->assertSame(['nom', 'nif', 'email', 'telephone', 'adresse', 'notes'], $readRows[0]);
    }

    public function test_accountant_can_import_valid_xlsx_file_scoped_to_organization(): void
    {
        $org = Organization::factory()->create();
        $accountant = User::factory()->create([
            'organization_id' => $org->id,
            'role' => UserRole::ACCOUNTANT,
        ]);

        $file = $this->makeXlsxUpload([
            ['nom', 'nif', 'email', 'telephone', 'adresse', 'notes'],
            ['Boulangerie du Plateau SARL', 'CI-ABJ-2026-B-101', 'compta@plateau.ci', '+225 07 01 02 03', 'Plateau, Abidjan', 'Paiement 30j'],
            ['Quincaillerie Zone 4', '', '', '', '', ''],
        ]);

        $response = $this->actingAs($accountant)->post(route('portal.clients.import.store'), [
            'file' => $file,
            'mode' => 'skip_errors',
        ]);

        $response->assertRedirect(route('portal.clients.import.create'));
        $response->assertSessionHas('success');
        $response->assertSessionHas('import_report', function (array $report): bool {
            return $report['total_rows'] === 2
                && $report['created_count'] === 2
                && $report['error_count'] === 0
                && $report['aborted'] === false;
        });

        $this->assertDatabaseHas('clients', [
            'organization_id' => $org->id,
            'name' => 'Boulangerie du Plateau SARL',
            'tax_number' => 'CI-ABJ-2026-B-101',
            'email' => 'compta@plateau.ci',
            'notes' => 'Paiement 30j',
        ]);

        $this->assertDatabaseHas('clients', [
            'organization_id' => $org->id,
            'name' => 'Quincaillerie Zone 4',
            'email' => null,
        ]);
    }

    public function test_accountant_can_import_french_semicolon_and_windows_1252_csv_with_dde_protection(): void
    {
        $org = Organization::factory()->create();
        $accountant = User::factory()->create([
            'organization_id' => $org->id,
            'role' => UserRole::ACCOUNTANT,
        ]);

        $utf8Csv = "Nom;NIF;Email;Téléphone;Adresse;Notes\n"
            ."Société Énergie Ivoirienne;CI-CLI-001;factures@energie.ci;+225 27 20 20 20;Cocody;Client VIP\n"
            ."+cmd|' /C calc'!A0;CI-CLI-002;dde@bad.ci;+225 01 02 03 04;Abidjan;\n"
            ."Client Tel DDE;CI-CLI-003;telbad@bad.ci;=HYPERLINK(\"x\");Abidjan;\n";

        $cp1252Csv = mb_convert_encoding($utf8Csv, 'Windows-1252', 'UTF-8');
        $file = UploadedFile::fake()->createWithContent('clients_fr_cp1252.csv', $cp1252Csv);

        $response = $this->actingAs($accountant)->post(route('portal.clients.import.store'), [
            'file' => $file,
            'mode' => 'skip_errors',
        ]);

        $response->assertRedirect(route('portal.clients.import.create'));
        $response->assertSessionHas('warning');

        $this->assertDatabaseHas('clients', [
            'organization_id' => $org->id,
            'name' => 'Société Énergie Ivoirienne',
            'tax_number' => 'CI-CLI-001',
        ]);
        $this->assertDatabaseMissing('clients', ['tax_number' => 'CI-CLI-002']);
        $this->assertDatabaseMissing('clients', ['tax_number' => 'CI-CLI-003']);
    }

    public function test_skip_errors_mode_imports_valid_rows_and_reports_duplicates_and_invalid_rows(): void
    {
        $org = Organization::factory()->create();
        $accountant = User::factory()->create([
            'organization_id' => $org->id,
            'role' => UserRole::ACCOUNTANT,
        ]);

        Client::factory()->create([
            'organization_id' => $org->id,
            'name' => 'Déjà En Base SARL',
        ]);

        $file = $this->makeXlsxUpload([
            ['nom', 'nif', 'email', 'telephone', 'adresse', 'notes'],
            ['Valide Alpha SARL', 'CI-CLI-101', 'alpha@client.ci', '', '', ''],
            ['déjà en base sarl', 'CI-CLI-102', 'dup@client.ci', '', '', ''],
            ['VALIDE ALPHA SARL', 'CI-CLI-103', 'dupfile@client.ci', '', '', ''],
            ['Email Invalide SARL', 'CI-CLI-104', 'pas-un-email', '', '', ''],
            ['=CMD|calc', 'CI-CLI-105', 'inj@client.ci', '', '', ''],
        ]);

        $response = $this->actingAs($accountant)->post(route('portal.clients.import.store'), [
            'file' => $file,
            'mode' => 'skip_errors',
        ]);

        $response->assertRedirect(route('portal.clients.import.create'));
        $response->assertSessionHas('warning');

        $report = session('import_report');
        $this->assertIsArray($report);
        $this->assertSame(5, $report['total_rows']);
        $this->assertSame(1, $report['created_count']);
        $this->assertSame(4, $report['error_count']);
        $this->assertFalse($report['aborted']);
        $this->assertSame(3, $report['errors'][0]['row']);
        $this->assertSame(4, $report['errors'][1]['row']);
        $this->assertSame(5, $report['errors'][2]['row']);
        $this->assertSame(6, $report['errors'][3]['row']);

        $this->assertDatabaseHas('clients', ['organization_id' => $org->id, 'name' => 'Valide Alpha SARL']);
        $this->assertDatabaseMissing('clients', ['organization_id' => $org->id, 'name' => 'Email Invalide SARL']);
        $this->assertDatabaseMissing('clients', ['organization_id' => $org->id, 'tax_number' => 'CI-CLI-105']);
    }

    public function test_strict_mode_aborts_all_inserts_when_one_row_is_invalid(): void
    {
        $org = Organization::factory()->create();
        $accountant = User::factory()->create([
            'organization_id' => $org->id,
            'role' => UserRole::ACCOUNTANT,
        ]);

        $file = $this->makeXlsxUpload([
            ['nom', 'nif', 'email'],
            ['Client Sain SA', 'CI-STRICT-1', 'sain@client.ci'],
            ['Client Cassé SA', 'CI-STRICT-2', 'email-invalide'],
        ]);

        $response = $this->actingAs($accountant)->post(route('portal.clients.import.store'), [
            'file' => $file,
            'mode' => 'strict',
        ]);

        $response->assertRedirect(route('portal.clients.import.create'));
        $response->assertSessionHas('error');

        $report = session('import_report');
        $this->assertIsArray($report);
        $this->assertTrue($report['aborted']);
        $this->assertSame(0, $report['created_count']);
        $this->assertSame(1, $report['error_count']);

        $this->assertDatabaseMissing('clients', ['organization_id' => $org->id, 'name' => 'Client Sain SA']);
    }

    public function test_multi_tenancy_and_soft_delete_name_reuse_during_import(): void
    {
        $orgA = Organization::factory()->create();
        $orgB = Organization::factory()->create();
        $accountantB = User::factory()->create([
            'organization_id' => $orgB->id,
            'role' => UserRole::ACCOUNTANT,
        ]);

        // Client actif chez orgA : orgB doit pouvoir importer le même nom
        Client::factory()->create([
            'organization_id' => $orgA->id,
            'name' => 'Partenaire Commun SA',
        ]);

        // Client archivé (soft-deleted) chez orgB : orgB doit pouvoir le réimporter
        $archivedClient = Client::factory()->create([
            'organization_id' => $orgB->id,
            'name' => 'Ancien Client Archivé',
        ]);
        $archivedClient->delete();

        $file = $this->makeXlsxUpload([
            ['nom', 'email'],
            ['Partenaire Commun SA', 'orgb@partenaire.ci'],
            ['Ancien Client Archivé', 'reprise@archive.ci'],
        ]);

        $response = $this->actingAs($accountantB)->post(route('portal.clients.import.store'), [
            'file' => $file,
        ]);

        $response->assertRedirect(route('portal.clients.import.create'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('clients', [
            'organization_id' => $orgB->id,
            'name' => 'Partenaire Commun SA',
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('clients', [
            'organization_id' => $orgB->id,
            'name' => 'Ancien Client Archivé',
            'email' => 'reprise@archive.ci',
            'deleted_at' => null,
        ]);
    }

    public function test_upload_rejects_unsupported_extension_and_spoofed_xlsx_and_corrupted_zip(): void
    {
        $org = Organization::factory()->create();
        $accountant = User::factory()->create([
            'organization_id' => $org->id,
            'role' => UserRole::ACCOUNTANT,
        ]);

        // 1. Extension non autorisée
        $pdfFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->actingAs($accountant)
            ->post(route('portal.clients.import.store'), ['file' => $pdfFile])
            ->assertSessionHasErrors(['file']);

        // 2. Fichier texte renommé en .xlsx
        $tmpPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('spoof_client_', true).'.xlsx';
        file_put_contents($tmpPath, 'contenu texte brut malveillant');

        try {
            $fakeXlsx = new UploadedFile($tmpPath, 'faux.xlsx', null, null, true);
            $this->actingAs($accountant)
                ->post(route('portal.clients.import.store'), ['file' => $fakeXlsx])
                ->assertSessionHasErrors(['file']);
        } finally {
            @unlink($tmpPath);
        }

        // 3. Archive XLSX avec XML interne corrompu (doit avorter proprement sans HTTP 500)
        $xlsxPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('corrupt_client_', true).'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($xlsxPath);
        $writer->addRow(Row::fromValues(['nom', 'email']));
        $writer->close();

        $zip = new \ZipArchive;
        $zip->open($xlsxPath);
        $zip->addFromString('xl/worksheets/sheet1.xml', '<worksheet><unclosed');
        $zip->close();

        try {
            $corruptFile = new UploadedFile(
                $xlsxPath,
                'corrompu.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $response = $this->actingAs($accountant)->post(route('portal.clients.import.store'), [
                'file' => $corruptFile,
            ]);

            $response->assertRedirect(route('portal.clients.import.create'));
            $response->assertSessionHas('error');
            $this->assertTrue((bool) session('import_report')['aborted']);
        } finally {
            @unlink($xlsxPath);
        }
    }

    public function test_client_import_endpoint_is_rate_limited_to_five_requests_per_minute(): void
    {
        $org = Organization::factory()->create();
        $accountant = User::factory()->create([
            'organization_id' => $org->id,
            'role' => UserRole::ACCOUNTANT,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $file = $this->makeXlsxUpload([
                ['nom', 'email'],
                ["Client Rate {$i}", "rate{$i}@client.ci"],
            ]);

            $this->actingAs($accountant)
                ->post(route('portal.clients.import.store'), ['file' => $file])
                ->assertRedirect();
        }

        $sixthFile = $this->makeXlsxUpload([
            ['nom', 'email'],
            ['Client Rate 6', 'rate6@client.ci'],
        ]);

        $this->actingAs($accountant)
            ->post(route('portal.clients.import.store'), ['file' => $sixthFile])
            ->assertStatus(429);
    }
}
