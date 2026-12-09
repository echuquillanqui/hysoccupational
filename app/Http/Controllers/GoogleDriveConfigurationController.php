<?php

namespace App\Http\Controllers;

use App\Models\DriveSetting;
use App\Support\AuxiliaryExamStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class GoogleDriveConfigurationController extends Controller
{
    public function edit()
    {
        return view('configuration.google-drive', ['setting' => DriveSetting::query()->first()]);
    }

    public function update(Request $request)
    {
        $setting = DriveSetting::query()->firstOrNew();
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'root_folder_id' => ['required_if:enabled,1', 'nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9_-]+$/'],
            'credentials' => [$setting->credentials_path ? 'nullable' : 'required_if:enabled,1', 'file', 'mimes:json,txt', 'max:1024'],
        ], [
            'root_folder_id.required_if' => 'Ingresa el ID de la carpeta principal de Google Drive.',
            'root_folder_id.regex' => 'El ID de la carpeta de Google Drive no tiene un formato válido.',
            'credentials.required_if' => 'Sube el archivo JSON de la cuenta de servicio.',
            'credentials.mimes' => 'Las credenciales deben ser un archivo JSON.',
            'credentials.max' => 'El archivo de credenciales no puede superar 1 MB.',
        ]);

        $newPath = null;
        if ($request->hasFile('credentials')) {
            $contents = $request->file('credentials')->get();
            try {
                $account = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
            } catch (Throwable) {
                throw ValidationException::withMessages(['credentials' => 'El archivo no contiene un JSON válido.']);
            }
            if (($account['type'] ?? null) !== 'service_account' || empty($account['client_email']) || empty($account['private_key'])) {
                throw ValidationException::withMessages(['credentials' => 'El JSON debe corresponder a una cuenta de servicio de Google.']);
            }
            $newPath = 'private/google-drive/'.uniqid('service-account-', true).'.json';
            Storage::disk('local')->put($newPath, $contents);
            $setting->service_account_email = $account['client_email'];
        }

        $oldPath = $setting->credentials_path;
        $setting->fill([
            'enabled' => $request->boolean('enabled'),
            'root_folder_id' => $data['root_folder_id'] ?? null,
            'credentials_path' => $newPath ?: $oldPath,
            'last_tested_at' => null,
            'last_test_succeeded' => null,
            'last_test_message' => null,
        ])->save();
        if ($newPath && $oldPath) Storage::disk('local')->delete($oldPath);

        return back()->with('status', 'Configuración de Google Drive guardada. Usa “Probar conexión” para verificarla.');
    }

    public function test(AuxiliaryExamStorage $storage)
    {
        $setting = DriveSetting::query()->firstOrFail();
        try {
            $name = $storage->testConnection();
            $setting->update(['last_tested_at' => now(), 'last_test_succeeded' => true, 'last_test_message' => "Conexión correcta con la carpeta: {$name}"]);
            return back()->with('status', 'Conexión correcta con Google Drive.');
        } catch (Throwable $exception) {
            report($exception);
            $setting->update(['last_tested_at' => now(), 'last_test_succeeded' => false, 'last_test_message' => 'No se pudo acceder. Verifica el JSON, el ID y que la carpeta esté compartida con la cuenta de servicio.']);
            return back()->withErrors(['drive' => $setting->last_test_message]);
        }
    }
}
