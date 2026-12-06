<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Tests\TestCase;

class ManagementDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_export_reports(): void
    {
        $this->get(route('home.export', 'pdf'))->assertRedirect(route('login'));
    }

    public function test_dashboard_and_exports_use_the_selected_period(): void
    {
        $user = User::factory()->create(['is_system_admin' => true]);
        User::factory()->create(['created_at' => now()->subMonths(4)]);

        $this->actingAs($user)->get(route('home', ['months' => 3]))
            ->assertOk()->assertViewHas('periodTotal', 1)->assertViewHas('totalAccounts', 1)
            ->assertViewHas('kpis')->assertSee('SIG · Panel gerencial');

        $pdf = $this->get(route('home.export', ['format' => 'pdf', 'months' => 3]))
            ->assertOk()->assertDownload('sig-gerencial.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $xlsx = $this->get(route('home.export', ['format' => 'xlsx', 'months' => 3]))
            ->assertOk()->assertDownload('sig-gerencial.xlsx');
        $file = tmpfile();
        $this->assertIsResource($file);

        try {
            fwrite($file, $xlsx->streamedContent());
            fflush($file);
            $spreadsheet = (new Xlsx)->load(stream_get_meta_data($file)['uri']);
            $this->assertSame('Órdenes registradas', $spreadsheet->getActiveSheet()->getCell('A2')->getValue());
            $spreadsheet->disconnectWorksheets();
        } finally {
            fclose($file);
        }
    }
}
