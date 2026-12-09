<?php

namespace App\Support;

use App\Models\DriveSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class AuxiliaryExamStorage
{
    public function store(UploadedFile $file, string $patientFolder, string $date, string $category): array
    {
        $safeName = Str::ulid().'-'.Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'.'.strtolower($file->getClientOriginalExtension());
        $relative = 'auxiliary-exams/'.$patientFolder.'/'.$date.'/'.$category.'/'.$safeName;
        [$contents, $mimeType] = $this->optimized($file);
        if (!$this->usesGoogleDrive()) {
            if (!Storage::disk('local')->put($relative, $contents)) throw new RuntimeException('No se pudo almacenar el archivo auxiliar.');
            return ['disk' => 'local', 'path' => $relative, 'drive_id' => null, 'size' => strlen($contents), 'mime_type' => $mimeType];
        }
        $token = $this->token();
        $parent = $this->rootFolderId();
        if (!$parent) throw new RuntimeException('Falta GOOGLE_DRIVE_ROOT_FOLDER_ID.');
        foreach (['Pacientes', $patientFolder, $date, $category] as $folder) $parent = $this->folder($token, $parent, $folder);
        $created = $this->upload($token, $parent, $safeName, $mimeType, $contents);
        return ['disk' => 'google_drive', 'path' => $relative, 'drive_id' => $created['id'], 'size' => strlen($contents), 'mime_type' => $mimeType];
    }

    public function content(object $record): string
    {
        if ($record->storage_disk === 'google_drive') {
            return Http::withToken($this->token())->get('https://www.googleapis.com/drive/v3/files/'.$record->drive_file_id, ['alt' => 'media'])->throw()->body();
        }
        $disk = Storage::disk('local');
        if (!$disk->exists($record->storage_path)) abort(404);
        return $disk->get($record->storage_path);
    }

    public function testConnection(): string
    {
        $token = $this->token();
        $folder = Http::withToken($token)->get('https://www.googleapis.com/drive/v3/files/'.$this->rootFolderId(), [
            'fields' => 'id,name,mimeType,trashed',
            'supportsAllDrives' => 'true',
        ])->throw()->json();
        if (($folder['mimeType'] ?? null) !== 'application/vnd.google-apps.folder' || ($folder['trashed'] ?? false)) {
            throw new RuntimeException('El ID configurado no corresponde a una carpeta activa.');
        }
        $probe = $this->upload($token, $folder['id'], '.prueba-conexion-'.Str::ulid().'.txt', 'text/plain', 'Prueba de conexión');
        Http::withToken($token)->delete('https://www.googleapis.com/drive/v3/files/'.$probe['id'].'?supportsAllDrives=true')->throw();
        return $folder['name'] ?? $folder['id'];
    }

    public function isGoogleDrive(): bool { return $this->usesGoogleDrive(); }

    public function delete(array $stored): void
    {
        try {
            if ($stored['disk'] === 'google_drive' && $stored['drive_id']) {
                Http::withToken($this->token())->delete('https://www.googleapis.com/drive/v3/files/'.$stored['drive_id'].'?supportsAllDrives=true')->throw();
            } elseif (!empty($stored['path'])) {
                Storage::disk('local')->delete($stored['path']);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function token(): string
    {
        $setting = DriveSetting::query()->first();
        $credentials = $setting?->credentials_path
            ? Storage::disk('local')->get($setting->credentials_path)
            : config('auxiliary_exams.google_credentials');
        if (!$credentials) throw new RuntimeException('Falta GOOGLE_DRIVE_CREDENTIALS.');
        $account = str_starts_with(trim($credentials), '{') ? json_decode($credentials, true, 512, JSON_THROW_ON_ERROR)
            : json_decode(file_get_contents($credentials), true, 512, JSON_THROW_ON_ERROR);
        $now = time();
        $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'], JSON_THROW_ON_ERROR));
        $claims = $this->base64Url(json_encode(['iss' => $account['client_email'], 'scope' => 'https://www.googleapis.com/auth/drive',
            'aud' => $account['token_uri'] ?? 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600], JSON_THROW_ON_ERROR));
        $unsigned = $header.'.'.$claims;
        if (!openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) throw new RuntimeException('No se pudo firmar la credencial de Google Drive.');
        return Http::asForm()->post($account['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $unsigned.'.'.$this->base64Url($signature),
        ])->throw()->json('access_token');
    }

    private function folder(string $token, string $parent, string $name): string
    {
        $escaped = str_replace(["\\", "'"], ["\\\\", "\\'"], $name);
        $found = Http::withToken($token)->get('https://www.googleapis.com/drive/v3/files', [
            'q' => "name = '$escaped' and '$parent' in parents and mimeType = 'application/vnd.google-apps.folder' and trashed = false",
            'fields' => 'files(id)', 'pageSize' => 1, 'supportsAllDrives' => 'true', 'includeItemsFromAllDrives' => 'true',
        ])->throw()->json('files', []);
        if ($found) return $found[0]['id'];
        return Http::withToken($token)->post('https://www.googleapis.com/drive/v3/files?fields=id&supportsAllDrives=true', [
            'name' => $name, 'mimeType' => 'application/vnd.google-apps.folder', 'parents' => [$parent],
        ])->throw()->json('id');
    }

    private function upload(string $token, string $parent, string $name, string $mimeType, string $contents): array
    {
        $boundary = 'drive_'.Str::random(32);
        $metadata = json_encode(['name' => $name, 'parents' => [$parent]], JSON_THROW_ON_ERROR);
        $body = "--{$boundary}\r\nContent-Type: application/json; charset=UTF-8\r\n\r\n{$metadata}\r\n"
            ."--{$boundary}\r\nContent-Type: {$mimeType}\r\n\r\n{$contents}\r\n--{$boundary}--";
        return Http::withToken($token)->withBody($body, 'multipart/related; boundary='.$boundary)
            ->post('https://www.googleapis.com/upload/drive/v3/files?uploadType=multipart&supportsAllDrives=true&fields=id')->throw()->json();
    }

    private function optimized(UploadedFile $file): array
    {
        $original = $file->get();
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $optimized = str_starts_with($mime, 'image/') ? $this->optimizeImage($original, $mime)
            : ($mime === 'application/pdf' ? $this->optimizePdf($original) : null);
        return [$optimized !== null && strlen($optimized) < strlen($original) ? $optimized : $original, $mime];
    }

    private function optimizeImage(string $contents, string $mime): ?string
    {
        if (!function_exists('imagecreatefromstring')) return null;
        $image = @imagecreatefromstring($contents);
        if (!$image) return null;
        $bufferLevel = ob_get_level();
        try {
            ob_start();
            $written = match ($mime) {
                'image/jpeg' => imagejpeg($image, null, 90),
                'image/png' => imagepng($image, null, 9),
                'image/webp' => function_exists('imagewebp') && imagewebp($image, null, 90),
                default => false,
            };
            $result = ob_get_clean();
            return $written && is_string($result) ? $result : null;
        } finally {
            imagedestroy($image);
            while (ob_get_level() > $bufferLevel) ob_end_clean();
        }
    }

    private function optimizePdf(string $contents): ?string
    {
        $source = tempnam(sys_get_temp_dir(), 'aux-pdf-source-');
        $target = tempnam(sys_get_temp_dir(), 'aux-pdf-target-');
        if (!$source || !$target) return null;
        file_put_contents($source, $contents);
        try {
            $binaries = PHP_OS_FAMILY === 'Windows' ? ['gswin64c', 'gswin32c', 'gs'] : ['gs'];
            foreach ($binaries as $binary) {
                try {
                    $process = new Process([$binary, '-sDEVICE=pdfwrite', '-dCompatibilityLevel=1.6', '-dPDFSETTINGS=/printer',
                        '-dNOPAUSE', '-dQUIET', '-dBATCH', '-dDetectDuplicateImages=true', '-dCompressFonts=true',
                        '-sOutputFile='.$target, $source]);
                    $process->setTimeout(45)->run();
                    if ($process->isSuccessful() && is_file($target) && filesize($target) > 0) return file_get_contents($target) ?: null;
                } catch (Throwable) {
                    // Si Ghostscript no está instalado se conserva el PDF original.
                }
            }
            return null;
        } finally {
            @unlink($source);
            @unlink($target);
        }
    }

    private function usesGoogleDrive(): bool
    {
        $setting = DriveSetting::query()->first();
        return $setting ? $setting->enabled : config('auxiliary_exams.disk') === 'google_drive';
    }

    private function rootFolderId(): string
    {
        $folder = DriveSetting::query()->value('root_folder_id') ?: config('auxiliary_exams.google_root_folder_id');
        if (!$folder) throw new RuntimeException('Falta configurar la carpeta principal de Google Drive.');
        return $folder;
    }

    private function base64Url(string $value): string { return rtrim(strtr(base64_encode($value), '+/', '-_'), '='); }
}
