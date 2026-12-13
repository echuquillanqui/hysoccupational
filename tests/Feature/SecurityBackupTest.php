<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\BackupManager;
use App\Support\BackupRestoreManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class SecurityBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_system_administrators_manage_and_download_backups(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('security.index'))->assertForbidden();
        $this->get(route('home'))->assertOk()->assertDontSee('Respaldos del sistema');

        $admin = User::factory()->create(['is_system_admin' => true]);
        $this->actingAs($admin)->get(route('security.index'))->assertOk()->assertSee('Respaldos del sistema')
            ->assertSee('Respaldo de base de datos')->assertSee('Respaldo de exámenes auxiliares')->assertSee('Diario')->assertSee('Semanal')->assertSee('Mensual')
            ->assertDontSee('Volver el sistema a cero')->assertDontSee('Restaurar un respaldo');
        $this->get(route('security.system'))->assertOk()->assertSee('Seguridad · Sistema')
            ->assertSee('Restaurar un respaldo')->assertSee('Volver el sistema a cero');
        $this->put(route('security.schedule.update'), ['database_frequency' => 'weekly', 'files_frequency' => 'monthly'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('backup_settings', ['id' => 1, 'database_frequency' => 'weekly', 'files_frequency' => 'monthly']);

        Storage::disk('local')->put('auxiliary-exams/12345678-paciente/2026-12-09/Laboratorio/resultado.pdf', 'PDF');
        Storage::disk('local')->put('medical-stamps/no-incluir.png', 'SELLO');
        $manager = app(BackupManager::class);
        $database = $manager->create('database', 'manual');
        $files = $manager->create('files', 'manual');
        $this->assertFileExists($database);
        $this->assertFileExists($files);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($database));
        $sql = $zip->getFromIndex(0);
        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString('INSERT INTO', $sql);
        $zip->close();
        $this->assertTrue($zip->open($files));
        $this->assertNotFalse($zip->locateName('auxiliary-exams/12345678-paciente/2026-12-09/Laboratorio/resultado.pdf'));
        $this->assertFalse($zip->locateName('medical-stamps/no-incluir.png'));
        $zip->close();

        $record = collect($manager->records())->firstWhere('type', 'database');
        $this->get(route('security.backups.download', [$record->type, $record->frequency, $record->file]))
            ->assertOk()->assertDownload($record->file);
    }

    public function test_system_reset_requires_strong_confirmation_and_keeps_only_current_admin(): void
    {
        $admin = User::factory()->create(['is_system_admin' => true, 'password' => Hash::make('secreto123')]);
        $otherAdmin = User::factory()->create(['is_system_admin' => true]);
        $company = DB::table('companies')->insertGetId(['ruc' => '20123456789', 'legal_name' => 'Empresa de prueba', 'created_at' => now(), 'updated_at' => now()]);
        $site = DB::table('sites')->insertGetId(['company_id' => $company, 'name' => 'Sede de prueba', 'created_at' => now(), 'updated_at' => now()]);
        $patient = DB::table('patients')->insertGetId([
            'company_id' => $company, 'site_id' => $site, 'created_by' => $admin->id,
            'document_type' => 'dni', 'document_number' => '12345678', 'first_names' => 'Paciente',
            'last_names' => 'De prueba', 'birth_date' => '1990-01-01', 'sex' => 'male',
            'patient_type' => 'employee', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('security.reset'), [
            'confirmation' => 'REINICIAR', 'current_password' => 'secreto123',
        ])->assertSessionHasErrors('confirmation');
        $this->assertDatabaseHas('patients', ['id' => $patient]);

        $this->post(route('security.reset'), [
            'confirmation' => 'REINICIAR SISTEMA', 'current_password' => 'incorrecta',
        ])->assertSessionHasErrors('current_password');

        $this->post(route('security.reset'), [
            'confirmation' => 'REINICIAR SISTEMA', 'current_password' => 'secreto123',
        ])->assertRedirect(route('security.system'))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_system_admin' => true, 'role_id' => null]);
        $this->assertDatabaseMissing('users', ['id' => $otherAdmin->id]);
        $this->assertDatabaseCount('patients', 0);
        $this->assertDatabaseHas('backup_settings', ['id' => 1, 'database_frequency' => 'disabled', 'files_frequency' => 'disabled']);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'site_id' => null, 'route_name' => 'security.reset']);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_administrator_can_restore_auxiliary_exam_zip_with_confirmation(): void
    {
        $admin = User::factory()->create(['is_system_admin' => true, 'password' => Hash::make('secreto123')]);
        $path = tempnam(sys_get_temp_dir(), 'hys-restore-').'.zip';
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('auxiliary-exams/12345678-paciente/2026-12-12/Laboratorio/resultado.pdf', 'PDF RESTAURADO');
        $zip->close();

        try {
            $this->actingAs($admin)->post(route('security.restore', 'files'), [
                'backup' => new UploadedFile($path, 'files_2026-12-12.zip', 'application/zip', null, true),
                'confirmation' => 'RESTAURAR RESPALDO',
                'current_password' => 'secreto123',
            ])->assertRedirect(route('security.system'))->assertSessionHasNoErrors();

            $restored = storage_path('app/private/auxiliary-exams/12345678-paciente/2026-12-12/Laboratorio/resultado.pdf');
            $this->assertFileExists($restored);
            $this->assertSame('PDF RESTAURADO', File::get($restored));
            $this->assertDatabaseHas('audit_logs', ['user_id' => $admin->id, 'route_name' => 'security.restore']);
        } finally {
            @unlink($path);
        }
    }

    public function test_legacy_database_insert_discards_generated_column_values(): void
    {
        $method = new \ReflectionMethod(BackupRestoreManager::class, 'withoutGeneratedValues');
        $statement = 'INSERT INTO "attention_orders" ("id", "reason", "active_attention_date") VALUES (\'1\', \'Consulta, control\', \'2026-12-01\');';
        $clean = $method->invoke(app(BackupRestoreManager::class), $statement, 'sqlite');

        $this->assertStringNotContainsString('active_attention_date', $clean);
        $this->assertStringContainsString("'Consulta, control'", $clean);
        $this->assertStringContainsString('INSERT INTO "attention_orders" ("id", "reason")', $clean);
    }
}
