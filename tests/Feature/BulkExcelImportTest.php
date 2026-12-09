<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class BulkExcelImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_imports_and_exports_patients_and_medications_from_excel(): void
    {
        $company=Company::create(['ruc'=>'20123456789','legal_name'=>'Empresa']);
        $site=$company->sites()->create(['name'=>'Principal']);
        $role=Role::create(['name'=>'Carga masiva','permissions'=>['patients.view','patients.create','logistics.view','logistics.create','logistics.export','logistics.valuation']]);
        $user=User::factory()->create(['role_id'=>$role->id]);$user->sites()->attach($site);
        $this->actingAs($user)->post(route('work-site.select'),['site_id'=>$site->id]);

        $this->get(route('patients.template'))->assertOk()->assertDownload('plantilla-pacientes.xlsx');
        $patient=$this->excel(['tipo_documento','numero_documento','nombres','apellidos','fecha_nacimiento','sexo','telefono','correo','direccion','tipo_paciente','contrata','area_trabajo','puesto','codigo_empleado','estado_alergias','alergias','antecedentes','activo'],['dni','87654321','ANA','TORRES','1995-05-20','female','','','','employee','','Administración','Analista','EMP-8','denies','','','1']);
        $this->post(route('patients.import'),['file'=>new UploadedFile($patient,'pacientes.xlsx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',null,true)])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('patients',['document_number'=>'87654321','first_names'=>'ANA','site_id'=>$site->id]);
        $this->get(route('patients.export'))->assertOk()->assertDownload('pacientes-'.$site->id.'.xlsx');

        $this->get(route('logistics.medications.template',$site))->assertOk()->assertDownload('plantilla-medicamentos.xlsx');
        $medicine=$this->excel(['descripcion','presentacion','stock_inicial','stock_minimo','costo_unitario','activo'],['Paracetamol 500 mg','Caja x 100 tabletas',100,20,'0.15','1']);
        $this->post(route('logistics.medications.import',$site),['file'=>new UploadedFile($medicine,'medicamentos.xlsx','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',null,true)])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('medications',['site_id'=>$site->id,'description'=>'Paracetamol 500 mg','stock'=>100,'minimum_stock'=>20]);
        $this->assertDatabaseHas('medication_movements',['quantity'=>100,'reason'=>'Carga inicial por importación Excel']);
        @unlink($patient);@unlink($medicine);
    }

    private function excel(array $headers,array $row): string
    {
        $path=tempnam(sys_get_temp_dir(),'excel-').'.xlsx';$book=new Spreadsheet;$book->getActiveSheet()->fromArray([$headers,$row]);(new Xlsx($book))->save($path);$book->disconnectWorksheets();return $path;
    }
}
