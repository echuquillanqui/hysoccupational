<?php

namespace App\Http\Controllers;

use App\Support\BackupManager;
use App\Support\BackupRestoreManager;
use App\Support\SystemResetManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SecurityBackupController extends Controller
{
    public function index(BackupManager $backups)
    {
        $settings = DB::table('backup_settings')->find(1);
        $records = $backups->records();

        return view('security.index', compact('settings', 'records'));
    }

    public function system()
    {
        return view('security.system');
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'database_frequency' => ['required', Rule::in(array_keys(BackupManager::FREQUENCIES))],
            'files_frequency' => ['required', Rule::in(array_keys(BackupManager::FREQUENCIES))],
        ]);
        DB::table('backup_settings')->where('id', 1)->update($data + ['updated_at' => now()]);

        return back()->with('status', 'Programación de respaldos actualizada.');
    }

    public function create(Request $request, BackupManager $backups, string $type)
    {
        abort_unless(in_array($type, ['database', 'files'], true), 404);
        $path = $backups->create($type, 'manual');

        return response()->download($path, basename($path), ['Cache-Control' => 'private, no-store']);
    }

    public function download(BackupManager $backups, string $type, string $frequency, string $file)
    {
        $path = $backups->path($type, $frequency, $file);

        return response()->download($path, basename($path), ['Cache-Control' => 'private, no-store']);
    }

    public function reset(Request $request, SystemResetManager $resetter)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'confirmation' => ['required', 'in:REINICIAR SISTEMA'],
        ], ['confirmation.in' => 'Escribe exactamente REINICIAR SISTEMA para confirmar.']);
        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'La contraseña actual es incorrecta.']);
        }

        $resetter->reset($request->user(), $request->session()->getId());

        return redirect()->route('security.system')->with('status', 'El sistema fue reiniciado. Se conservó únicamente tu usuario administrador y se generaron respaldos previos.');
    }

    public function restore(Request $request, BackupRestoreManager $restorer, string $type)
    {
        abort_unless(in_array($type, ['database', 'files'], true), 404);
        $data = $request->validate([
            'backup' => ['required', 'file', 'mimes:zip', 'max:512000'],
            'current_password' => ['required', 'string'],
            'confirmation' => ['required', 'in:RESTAURAR RESPALDO'],
        ], [
            'backup.mimes' => 'Selecciona un archivo ZIP de respaldo.',
            'backup.max' => 'El respaldo no puede superar los 500 MB.',
            'confirmation.in' => 'Escribe exactamente RESTAURAR RESPALDO para confirmar.',
        ]);
        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'La contraseña actual es incorrecta.']);
        }

        try {
            $restorer->restore($type, $data['backup'], $request->user());
        } catch (\RuntimeException $exception) {
            throw ValidationException::withMessages(['backup' => $exception->getMessage()]);
        }

        return redirect()->route('security.system')->with('status', $type === 'database'
            ? 'La base de datos fue restaurada correctamente. Se creó un respaldo de seguridad previo.'
            : 'Los exámenes auxiliares fueron restaurados correctamente. Se creó un respaldo de seguridad previo.');
    }
}
