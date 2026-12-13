<?php

namespace App\Http\Controllers;

use App\Support\BackupManager;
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
        if (!Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => 'La contraseña actual es incorrecta.']);
        }

        $resetter->reset($request->user(), $request->session()->getId());

        return redirect()->route('security.index')->with('status', 'El sistema fue reiniciado. Se conservó únicamente tu usuario administrador y se generaron respaldos previos.');
    }
}
