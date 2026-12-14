<?php

use App\Http\Controllers\AccessController;
use App\Http\Controllers\ActionAuthorizationController;
use App\Http\Controllers\AttentionOrderController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\Cie10ConfigurationController;
use App\Http\Controllers\ClinicalHistoryController;
use App\Http\Controllers\CompanyConfigurationController;
use App\Http\Controllers\ContractorController;
use App\Http\Controllers\EquipmentSupportController;
use App\Http\Controllers\GoogleDriveConfigurationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LogisticsController;
use App\Http\Controllers\ManagementReportController;
use App\Http\Controllers\MedicalStampController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SecurityBackupController;
use App\Http\Controllers\SupportManagementController;
use App\Http\Controllers\ValuationController;
use App\Http\Controllers\WorkSiteController;
use App\Http\Middleware\RequirePermission;
use App\Http\Middleware\RequireSystemAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'home' : 'login');
});

Auth::routes(['register' => false]);

Route::middleware(['auth', RequirePermission::class.':logistics.valuation,valuation.attentions.view'])
    ->get('valorizacion', [ValuationController::class, 'index'])->name('valuation.index');

Route::middleware(['auth', RequirePermission::class.':dashboard.reports.view'])->prefix('sig/reportes')->name('management-reports.')->group(function () {
    Route::get('/', [ManagementReportController::class, 'index'])->name('index');
    Route::post('vista-previa', [ManagementReportController::class, 'preview'])->name('preview');
    Route::post('/', [ManagementReportController::class, 'store'])->middleware(RequirePermission::class.':dashboard.reports.create')->name('store');
    Route::patch('{report}/panel', [ManagementReportController::class, 'publish'])->middleware(RequirePermission::class.':dashboard.reports.create')->name('publish');
    Route::get('{report}/pdf', [ManagementReportController::class, 'pdf'])->middleware(RequirePermission::class.':dashboard.reports.export')->name('pdf');
    Route::get('{report}/excel', [ManagementReportController::class, 'export'])->middleware(RequirePermission::class.':dashboard.reports.export')->name('export');
    Route::delete('{report}', [ManagementReportController::class, 'destroy'])->middleware(RequirePermission::class.':dashboard.reports.delete')->name('destroy');
});

Route::middleware(['auth', RequirePermission::class.':pharmacy.view'])->prefix('farmacia')->name('pharmacy.')->group(function () {
    Route::get('/', [PharmacyController::class, 'index'])->name('index');
    Route::post('recetas/{prescription}/entregar', [PharmacyController::class, 'dispense'])->whereNumber('prescription')
        ->middleware(RequirePermission::class.':pharmacy.dispense')->name('dispense');
    Route::post('recetas/{prescription}/solicitar-reversion', [ActionAuthorizationController::class, 'requestPrescription'])
        ->whereNumber('prescription')->middleware(RequirePermission::class.':pharmacy.reverse')->name('reversal.request');
});

Route::get('atenciones/medicina', [ClinicalHistoryController::class, 'queue'])
    ->middleware(['auth', RequirePermission::class.':clinical-history.view'])->name('clinical-history.queue');
Route::get('atenciones/medicina/cie10', [ClinicalHistoryController::class, 'searchCie10'])
    ->middleware(['auth', RequirePermission::class.':clinical-history.view', RequirePermission::class.':clinical-history.edit'])
    ->name('clinical-history.cie10');
Route::get('atenciones/medicina/medicamentos', [ClinicalHistoryController::class, 'searchMedications'])
    ->middleware(['auth', RequirePermission::class.':clinical-history.view', RequirePermission::class.':clinical-history.edit'])
    ->name('clinical-history.medications');
Route::get('atenciones/medicina/examenes-auxiliares', [ClinicalHistoryController::class, 'auxiliarySearch'])
    ->middleware(['auth', RequirePermission::class.':clinical-history.view'])->name('clinical-history.auxiliary-search');

Route::middleware(['auth', RequirePermission::class.':clinical-history.view'])
    ->prefix('atenciones/ordenes/{order}/historia')->where(['order' => '[0-9]+', 'entry' => '[0-9]+'])
    ->name('clinical-history.')->group(function () {
        Route::get('/', [ClinicalHistoryController::class, 'index'])->name('index');
        Route::get('pdf', [ClinicalHistoryController::class, 'pdf'])->name('pdf');
        Route::get('documentos', [ClinicalHistoryController::class, 'documents'])->name('documents');
        Route::post('recetas', [ClinicalHistoryController::class, 'savePrescription'])
            ->middleware(RequirePermission::class.':clinical-history.edit')->name('prescriptions.store');
        Route::get('recetas/{prescription}/pdf', [ClinicalHistoryController::class, 'prescriptionPdf'])
            ->whereNumber('prescription')->name('prescriptions.pdf');
        Route::put('descanso-medico', [ClinicalHistoryController::class, 'saveMedicalLeave'])
            ->middleware(RequirePermission::class.':clinical-history.edit')->name('medical-leave.save');
        Route::get('descanso-medico/pdf', [ClinicalHistoryController::class, 'medicalLeavePdf'])->name('medical-leave.pdf');
        Route::put('dieta', [ClinicalHistoryController::class, 'saveDiet'])
            ->middleware(RequirePermission::class.':clinical-history.edit')->name('diet.save');
        Route::get('dieta/pdf', [ClinicalHistoryController::class, 'dietPdf'])->name('diet.pdf');
        Route::put('referencia', [ClinicalHistoryController::class, 'saveReferral'])
            ->middleware(RequirePermission::class.':clinical-history.edit')->name('referral.save');
        Route::get('referencia/pdf', [ClinicalHistoryController::class, 'referralPdf'])->name('referral.pdf');
        Route::post('examenes-auxiliares', [ClinicalHistoryController::class, 'uploadAuxiliaryExams'])
            ->middleware(RequirePermission::class.':clinical-history.edit')->name('auxiliary-exams.store');
        Route::get('examenes-auxiliares/{file}/ver', [ClinicalHistoryController::class, 'previewAuxiliaryExam'])
            ->whereNumber('file')->name('auxiliary-exams.preview');
        Route::post('finalizar', [ClinicalHistoryController::class, 'complete'])->middleware(RequirePermission::class.':clinical-history.status')->name('complete');
        Route::get('{entry}', [ClinicalHistoryController::class, 'show'])->name('show');
        Route::get('{entry}/editar', [ClinicalHistoryController::class, 'form'])->middleware(RequirePermission::class.':clinical-history.edit')->name('edit');
        Route::put('{entry}', [ClinicalHistoryController::class, 'save'])->middleware(RequirePermission::class.':clinical-history.edit')->name('update');
        Route::delete('{entry}', [ClinicalHistoryController::class, 'destroy'])->middleware(RequirePermission::class.':clinical-history.delete')->name('destroy');
    });

Route::middleware(['auth', RequirePermission::class.':attention-orders.view'])->prefix('atenciones/ordenes')->name('attention-orders.')->group(function () {
    Route::get('/', [AttentionOrderController::class, 'index'])->name('index');
    Route::get('exportar-excel', [AttentionOrderController::class, 'export'])
        ->middleware(RequirePermission::class.':attention-orders.view')->name('export');
    Route::get('nueva', [AttentionOrderController::class, 'form'])->middleware(RequirePermission::class.':attention-orders.create')->name('create');
    Route::get('buscar-pacientes', [AttentionOrderController::class, 'search'])->middleware(RequirePermission::class.':attention-orders.create')->name('search');
    Route::post('catalogo-laboral', [AttentionOrderController::class, 'addCatalogItem'])->middleware(RequirePermission::class.':attention-orders.create,attention-orders.edit')->name('catalog.store');
    Route::post('/', [AttentionOrderController::class, 'store'])->middleware(RequirePermission::class.':attention-orders.create')->name('store');
    Route::get('{order}', [AttentionOrderController::class, 'show'])->whereNumber('order')->name('show');
    Route::get('{order}/editar', [AttentionOrderController::class, 'edit'])->whereNumber('order')
        ->middleware(RequirePermission::class.':attention-orders.edit')->name('edit');
    Route::put('{order}', [AttentionOrderController::class, 'store'])->whereNumber('order')
        ->middleware(RequirePermission::class.':attention-orders.edit')->name('update');
    Route::post('{order}/solicitar-anulacion', [ActionAuthorizationController::class, 'requestOrder'])->whereNumber('order')
        ->middleware(RequirePermission::class.':attention-orders.cancel')->name('cancellation.request');
});

Route::middleware('auth')->group(function () {
    Route::get('marca/favicon', [BrandingController::class, 'favicon'])->name('branding.favicon');
    Route::get('sede-de-trabajo', [WorkSiteController::class, 'show'])->name('work-site.show');
    Route::post('sede-de-trabajo', [WorkSiteController::class, 'select'])->name('work-site.select');
});

Route::middleware('auth')->prefix('autorizaciones')->name('authorizations.')->group(function () {
    Route::get('/', [ActionAuthorizationController::class, 'index'])->name('index');
    Route::get('conversaciones', [ActionAuthorizationController::class, 'conversations'])->name('conversations');
    Route::get('{authorization}/mensajes', [ActionAuthorizationController::class, 'messages'])->name('messages.index');
    Route::post('{authorization}/mensajes', [ActionAuthorizationController::class, 'sendMessage'])->name('messages.store');
    Route::post('{authorization}/aprobar', [ActionAuthorizationController::class, 'approve'])
        ->middleware(RequirePermission::class.':authorizations.approve')->name('approve');
    Route::post('{authorization}/rechazar', [ActionAuthorizationController::class, 'reject'])
        ->middleware(RequirePermission::class.':authorizations.approve')->name('reject');
    Route::post('{authorization}/ejecutar', [ActionAuthorizationController::class, 'execute'])->name('execute');
});

Route::middleware('auth')->prefix('soporte')->name('support.')->group(function () {
    Route::get('/', [SupportManagementController::class, 'portal'])->name('portal');
    Route::get('conversaciones', [SupportManagementController::class, 'conversations'])->name('conversations');
    Route::post('tickets', [SupportManagementController::class, 'requestTicket'])->name('request');
    Route::get('tickets/{ticket}/mensajes', [SupportManagementController::class, 'messages'])->name('messages.index');
    Route::post('tickets/{ticket}/mensajes', [SupportManagementController::class, 'addMessage'])->name('messages.store');
    Route::get('averias/{incident}/mensajes', [SupportManagementController::class, 'incidentMessages'])->name('incident-messages.index');
    Route::post('averias/{incident}/mensajes', [SupportManagementController::class, 'addIncidentMessage'])->name('incident-messages.store');
});

Route::middleware(['auth', RequirePermission::class.':patients.view'])->prefix('atenciones/pacientes')->name('patients.')->group(function () {
    Route::get('/', [PatientController::class, 'index'])->name('index');
    Route::get('plantilla-excel', [PatientController::class, 'template'])->middleware(RequirePermission::class.':patients.create')->name('template');
    Route::get('exportar-excel', [PatientController::class, 'export'])->middleware(RequirePermission::class.':patients.view')->name('export');
    Route::post('importar-excel', [PatientController::class, 'import'])->middleware(RequirePermission::class.':patients.create')->name('import');
    Route::get('nuevo', [PatientController::class, 'form'])->middleware(RequirePermission::class.':patients.create')->name('create');
    Route::post('/', [PatientController::class, 'save'])->middleware(RequirePermission::class.':patients.create')->name('store');
    Route::get('{patient}', [PatientController::class, 'show'])->name('show');
    Route::get('{patient}/editar', [PatientController::class, 'form'])->middleware(RequirePermission::class.':patients.edit')->name('edit');
    Route::put('{patient}', [PatientController::class, 'save'])->middleware(RequirePermission::class.':patients.edit')->name('update');
    Route::patch('{patient}/estado', [PatientController::class, 'status'])->middleware(RequirePermission::class.':patients.status')->name('status');
});

Route::middleware(['auth', RequirePermission::class.':logistics.view'])->prefix('logistica')->name('logistics.')->group(function () {
    Route::get('/', [LogisticsController::class, 'index'])->name('index');
    Route::get('almacen-despacho', [LogisticsController::class, 'dispatchIndex'])
        ->middleware(RequirePermission::class.':logistics.dispatch')->name('dispatch.index');
    Route::patch('almacen-despacho/{site}/{order}/atender', [LogisticsController::class, 'startDispatch'])->whereNumber(['site', 'order'])
        ->middleware(RequirePermission::class.':logistics.dispatch')->name('dispatch.start');
    Route::patch('almacen-despacho/{site}/{order}/despachar', [LogisticsController::class, 'completeDispatch'])->whereNumber(['site', 'order'])
        ->middleware(RequirePermission::class.':logistics.dispatch')->name('dispatch.complete');
    Route::get('almacen-despacho/{site}/{order}/cargo', [LogisticsController::class, 'dispatchCargoPdf'])->whereNumber(['site', 'order'])
        ->middleware(RequirePermission::class.':logistics.export')->name('dispatch.cargo');
    Route::get('almacen-despacho/{site}/{order}/rotulo', [LogisticsController::class, 'dispatchLabelPdf'])->whereNumber(['site', 'order'])
        ->middleware(RequirePermission::class.':logistics.export')->name('dispatch.label');
    Route::get('{site}/medicamentos/plantilla-excel', [LogisticsController::class, 'medicationTemplate'])
        ->middleware(RequirePermission::class.':logistics.create')->name('medications.template');
    Route::post('{site}/medicamentos/importar-excel', [LogisticsController::class, 'importMedications'])
        ->middleware(RequirePermission::class.':logistics.create')->name('medications.import');
    Route::get('{site}/exportar/{format}', [LogisticsController::class, 'export'])->whereIn('format', ['xlsx', 'pdf'])
        ->middleware(RequirePermission::class.':logistics.export')->name('export');
    Route::post('{site}/medicamentos', [LogisticsController::class, 'saveMedication'])
        ->middleware(RequirePermission::class.':logistics.create')->name('store');
    Route::put('{site}/medicamentos/{medication}', [LogisticsController::class, 'saveMedication'])->whereNumber('medication')
        ->middleware(RequirePermission::class.':logistics.edit')->name('update');
    Route::patch('{site}/medicamentos/{medication}/estado', [LogisticsController::class, 'status'])->whereNumber('medication')
        ->middleware(RequirePermission::class.':logistics.status')->name('status');
    Route::post('{site}/medicamentos/{medication}/movimientos', [LogisticsController::class, 'movement'])->whereNumber('medication')
        ->middleware(RequirePermission::class.':logistics.movement.entry,logistics.movement.exit')->name('movement');
    Route::post('{site}/botiquines/implementaciones', [LogisticsController::class, 'implementFirstAidKit'])
        ->middleware(RequirePermission::class.':logistics.movement')->name('first-aid.implement');
    Route::post('{site}/solicitudes', [LogisticsController::class, 'saveRequest'])
        ->middleware(RequirePermission::class.':logistics.request')->name('request');
    Route::put('{site}/solicitudes/{order}', [LogisticsController::class, 'saveRequest'])->whereNumber('order')
        ->middleware(RequirePermission::class.':logistics.request')->name('request.update');
    Route::patch('{site}/solicitudes/{order}/enviar', [LogisticsController::class, 'submitRequest'])->whereNumber('order')
        ->middleware(RequirePermission::class.':logistics.request')->name('request.submit');
    Route::get('{site}/solicitudes/{order}/pdf', [LogisticsController::class, 'requestPdf'])->whereNumber('order')
        ->middleware(RequirePermission::class.':logistics.export')->name('request.pdf');
    Route::get('{site}/solicitudes/{order}/recepcion', [LogisticsController::class, 'receipt'])->whereNumber('order')
        ->middleware(RequirePermission::class.':logistics.receipt')->name('receipt');
    Route::post('{site}/solicitudes/{order}/recepcion', [LogisticsController::class, 'saveReceipt'])->whereNumber('order')
        ->middleware(RequirePermission::class.':logistics.receipt')->name('receipt.store');
    Route::get('{site}/solicitudes/{order}/recepcion/{receipt}/cargo', [LogisticsController::class, 'receiptEvidence'])
        ->whereNumber(['order', 'receipt'])->middleware(RequirePermission::class.':logistics.receipt')->name('receipt.evidence');
});

Route::middleware(['auth', RequireSystemAdmin::class])
    ->prefix('soporte/equipos')->name('equipment-support.')->group(function () {
        Route::get('/', [EquipmentSupportController::class, 'index'])
            ->middleware(RequirePermission::class.':equipment-support.view')->name('index');
        Route::get('exportar/{format}', [EquipmentSupportController::class, 'export'])->whereIn('format', ['xlsx', 'pdf'])
            ->middleware(RequirePermission::class.':equipment-support.export')->name('export');
        Route::post('equipos', [EquipmentSupportController::class, 'saveEquipment'])
            ->middleware(RequirePermission::class.':equipment-support.create')->name('equipment.store');
        Route::put('equipos/{asset}', [EquipmentSupportController::class, 'saveEquipment'])
            ->middleware(RequirePermission::class.':equipment-support.edit')->name('equipment.update');
        Route::post('categorias', [EquipmentSupportController::class, 'saveCategory'])
            ->middleware(RequirePermission::class.':equipment-support.create,equipment-support.edit')->name('categories.store');
        Route::post('areas', [EquipmentSupportController::class, 'saveArea'])
            ->middleware(RequirePermission::class.':equipment-support.create,equipment-support.edit')->name('areas.store');
        Route::post('tipos', [EquipmentSupportController::class, 'saveType'])
            ->middleware(RequirePermission::class.':equipment-support.types')->name('types.store');
        Route::put('tipos/{type}', [EquipmentSupportController::class, 'saveType'])
            ->middleware(RequirePermission::class.':equipment-support.types')->name('types.update');
        Route::post('averias', [EquipmentSupportController::class, 'storeIncident'])
            ->middleware(RequirePermission::class.':equipment-support.report')->name('incidents.store');
        Route::patch('averias/{incident}', [EquipmentSupportController::class, 'updateIncident'])
            ->middleware(RequirePermission::class.':equipment-support.manage')->name('incidents.update');
    });

Route::middleware('auth')->prefix('soporte/equipos')->name('equipment-support.')->group(function () {
    Route::get('averias/{incident}', [EquipmentSupportController::class, 'show'])->name('show');
    Route::post('averias/{incident}/seguimiento', [EquipmentSupportController::class, 'addComment'])->name('comments.store');
    Route::get('averias/{incident}/adjuntos/{comment}', [EquipmentSupportController::class, 'attachment'])->name('attachments.show');
});

Route::middleware('auth')->prefix('mi-perfil')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'show'])->name('show');
    Route::put('contrasena', [ProfileController::class, 'updatePassword'])->name('password.update');
    Route::post('sello', [ProfileController::class, 'storeStamp'])->name('stamp.store');
    Route::get('sello', [ProfileController::class, 'showStamp'])->name('stamp.show');
});

Route::middleware(['auth', RequireSystemAdmin::class])->prefix('administracion/auditoria')->name('audit.')->group(function () {
    Route::get('/', [AuditController::class, 'index'])->name('index');
    Route::get('{auditLog}', [AuditController::class, 'show'])->name('show');
});

Route::middleware(['auth', RequireSystemAdmin::class])->prefix('seguridad')->name('security.')->group(function () {
    Route::get('/', [SecurityBackupController::class, 'index'])->name('index');
    Route::get('sistema', [SecurityBackupController::class, 'system'])->name('system');
    Route::put('programacion', [SecurityBackupController::class, 'update'])->name('schedule.update');
    Route::post('respaldos/{type}', [SecurityBackupController::class, 'create'])->whereIn('type', ['database', 'files'])->name('backups.create');
    Route::post('reiniciar', [SecurityBackupController::class, 'reset'])->name('reset');
    Route::post('restaurar/{type}', [SecurityBackupController::class, 'restore'])->whereIn('type', ['database', 'files'])->name('restore');
    Route::get('respaldos/{type}/{frequency}/{file}', [SecurityBackupController::class, 'download'])
        ->whereIn('type', ['database', 'files'])->where('frequency', '[a-z]+')->where('file', '[A-Za-z0-9_.-]+\.zip')->name('backups.download');
});

Route::get('/home', [HomeController::class, 'index'])->name('home');
Route::get('/home/export/{format}', [HomeController::class, 'export'])
    ->middleware(['auth', RequirePermission::class.':dashboard.export'])
    ->whereIn('format', ['xlsx', 'pdf'])->name('home.export');

Route::middleware('auth')->prefix('administracion')->group(function () {
    Route::prefix('soporte')->middleware(RequireSystemAdmin::class)->name('support.')->group(function () {
        Route::get('/', [SupportManagementController::class, 'index'])->name('index');
        Route::post('planes', [SupportManagementController::class, 'savePlan'])->name('plans.store');
        Route::put('planes/{plan}', [SupportManagementController::class, 'savePlan'])->name('plans.update');
        Route::post('suscripciones', [SupportManagementController::class, 'saveSubscription'])->name('subscriptions.store');
        Route::patch('suscripciones/{subscription}', [SupportManagementController::class, 'updateSubscription'])->name('subscriptions.update');
        Route::post('facturacion/generar', [SupportManagementController::class, 'generateInvoices'])->name('invoices.generate');
        Route::post('facturacion/{invoice}/pagos', [SupportManagementController::class, 'savePayment'])->name('payments.store');
        Route::get('pagos/{payment}/comprobante', [SupportManagementController::class, 'paymentProof'])->name('payments.proof');
        Route::patch('tickets/{ticket}', [SupportManagementController::class, 'updateTicket'])->name('tickets.update');
    });
    Route::prefix('contratistas')->middleware(RequirePermission::class.':contractors.view')->name('contractors.')->group(function () {
        Route::get('/', [ContractorController::class, 'index'])->name('index');
        Route::post('/', [ContractorController::class, 'store'])->middleware(RequirePermission::class.':contractors.create')->name('store');
    });
    Route::prefix('configuracion')->middleware(RequirePermission::class.':configuration.view')->group(function () {
        Route::get('/', [CompanyConfigurationController::class, 'index'])->name('configuration.index');
        Route::get('cie10', [Cie10ConfigurationController::class, 'index'])->name('configuration.cie10.index');
        Route::get('google-drive', [GoogleDriveConfigurationController::class, 'edit'])->name('configuration.google-drive.edit');
        Route::get('empresas/{company}/logo', [CompanyConfigurationController::class, 'logo'])->name('configuration.companies.logo');
        Route::middleware(RequirePermission::class.':configuration.create')->group(function () {
            Route::post('empresas', [CompanyConfigurationController::class, 'storeCompany'])->name('configuration.companies.store');
            Route::post('cie10', [Cie10ConfigurationController::class, 'store'])->name('configuration.cie10.store');
            Route::post('empresas/{company}/sedes', [CompanyConfigurationController::class, 'storeSite'])->name('configuration.sites.store');
        });
        Route::middleware(RequirePermission::class.':configuration.edit')->group(function () {
            Route::put('google-drive', [GoogleDriveConfigurationController::class, 'update'])->name('configuration.google-drive.update');
            Route::post('google-drive/probar', [GoogleDriveConfigurationController::class, 'test'])->name('configuration.google-drive.test');
            Route::put('empresas/{company}', [CompanyConfigurationController::class, 'storeCompany'])->name('configuration.companies.update');
            Route::put('cie10/{cie10}', [Cie10ConfigurationController::class, 'store'])->name('configuration.cie10.update');
            Route::put('empresas/{company}/sedes/{site}', [CompanyConfigurationController::class, 'storeSite'])->name('configuration.sites.update');
        });
        Route::middleware(RequirePermission::class.':configuration.delete')->group(function () {
            Route::delete('empresas/{company}', [CompanyConfigurationController::class, 'destroyCompany'])->name('configuration.companies.destroy');
            Route::delete('empresas/{company}/sedes/{site}', [CompanyConfigurationController::class, 'destroySite'])->name('configuration.sites.destroy');
        });
    });
    Route::get('modulos/{module}', function (string $module) {
        abort_unless(request()->user()->is_system_admin, 403);
        $definition = config('crm_modules')[$module] ?? null;
        abort_unless($definition, 404);

        return view('modules.overview', ['module' => $definition]);
    })->name('modules.overview');
    Route::get('roles', [AccessController::class, 'index'])->middleware(RequirePermission::class.':roles.view')->name('roles.index');
    Route::get('roles/nuevo', [AccessController::class, 'createRole'])->middleware(RequirePermission::class.':roles.create')->name('roles.create');
    Route::get('roles/{role}/editar', [AccessController::class, 'editRole'])->middleware(RequirePermission::class.':roles.edit')->name('roles.edit');
    Route::post('roles', [AccessController::class, 'save'])->middleware(RequirePermission::class.':roles.create')->name('roles.store');
    Route::put('roles/{role}', [AccessController::class, 'save'])->middleware(RequirePermission::class.':roles.edit')->name('roles.update');
    Route::delete('roles/{role}', [AccessController::class, 'destroy'])->middleware(RequirePermission::class.':roles.delete')->name('roles.destroy');
    Route::get('usuarios', [AccessController::class, 'users'])->middleware(RequirePermission::class.':users.view,users.create,users.edit,users.assign,users.delete,users.status,users.stamp')->name('access.users');
    Route::get('usuarios/{user}/sello', [MedicalStampController::class, 'show'])
        ->middleware(RequirePermission::class.':users.stamp')->name('access.users.stamp.show');
    Route::post('usuarios/{user}/sello', [MedicalStampController::class, 'store'])
        ->middleware(RequirePermission::class.':users.stamp')->name('access.users.stamp.store');
    Route::post('usuarios', [AccessController::class, 'saveUser'])->middleware(RequirePermission::class.':users.create')->name('access.users.store');
    Route::patch('usuarios/{user}', [AccessController::class, 'saveUser'])->middleware(RequirePermission::class.':users.edit')->name('access.users.update');
    Route::get('usuarios/{user}/accesos', [AccessController::class, 'assignment'])->middleware(RequirePermission::class.':users.assign')->name('access.assignment');
    Route::patch('usuarios/{user}/accesos', [AccessController::class, 'assign'])->middleware(RequirePermission::class.':users.assign')->name('access.assign');
    Route::delete('usuarios/{user}', [AccessController::class, 'deleteUser'])->middleware(RequirePermission::class.':users.delete')->name('access.users.destroy');
    Route::patch('usuarios/{user}/estado', [AccessController::class, 'changeStatus'])->middleware(RequirePermission::class.':users.status')->name('access.users.status');
});
