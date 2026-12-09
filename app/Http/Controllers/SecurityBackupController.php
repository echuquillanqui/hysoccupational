<?php

namespace App\Http\Controllers;

use App\Support\BackupManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
}
