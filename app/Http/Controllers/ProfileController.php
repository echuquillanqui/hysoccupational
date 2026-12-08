<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile.show', ['account' => $request->user()->load('role')]);
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'current_password.current_password' => 'La contraseña actual no es correcta.',
            'password.confirmed' => 'La confirmación de la nueva contraseña no coincide.',
        ]);

        $request->user()->forceFill([
            'password' => Hash::make($data['password']),
            'remember_token' => null,
        ])->save();

        return back()->with('status', 'Contraseña actualizada correctamente.');
    }

    public function storeStamp(Request $request)
    {
        abort_unless($request->user()->canUseOwnMedicalStamp(), 403);
        $data = $request->validateWithBag('profileStamp', [
            'stamp' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=2400,max_height=2400'],
        ], [
            'stamp.image' => 'El sello debe ser una imagen PNG, JPG o WebP.',
            'stamp.mimes' => 'El sello debe ser una imagen PNG, JPG o WebP.',
            'stamp.max' => 'El archivo no puede superar los 2 MB.',
            'stamp.dimensions' => 'La imagen no puede superar los 2400 píxeles por lado.',
        ]);
        $oldPath = $request->user()->medical_stamp_path;
        $path = $data['stamp']->store('medical-stamps', 'local');
        if (!$path) {
            throw ValidationException::withMessages(['stamp' => 'No se pudo guardar el sello.'])->errorBag('profileStamp');
        }

        try {
            $request->user()->forceFill(['medical_stamp_path' => $path])->save();
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        if ($oldPath && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('status', 'Sello profesional actualizado.');
    }

    public function showStamp(Request $request)
    {
        abort_unless($request->user()->canUseOwnMedicalStamp(), 403);
        $path = $request->user()->medical_stamp_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
