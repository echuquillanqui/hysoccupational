<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\BackupManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ->assertSee('Respaldo de base de datos')->assertSee('Respaldo de exámenes auxiliares')->assertSee('Diario')->assertSee('Semanal')->assertSee('Mensual');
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
}
