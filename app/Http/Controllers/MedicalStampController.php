<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class MedicalStampController extends Controller
{
    public function store(Request $request, User $user)
    {
        abort_unless($request->user()->canManageMedicalStampOf($user), 403);
        $bag = 'stamp'.$user->id;
        $data = $request->validateWithBag($bag, [
            'stamp' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=2400,max_height=2400'],
        ], [
            'stamp.image' => 'El sello debe ser una imagen PNG, JPG o WebP.',
            'stamp.mimes' => 'El sello debe ser una imagen PNG, JPG o WebP.',
            'stamp.max' => 'El archivo no puede superar los 2 MB.',
            'stamp.dimensions' => 'La imagen no puede superar los 2400 píxeles por lado.',
        ]);
        $path = $data['stamp']->store('medical-stamps', 'local');
        if (!$path) {
            throw ValidationException::withMessages(['stamp' => 'No se pudo guardar el sello.'])->errorBag($bag);
        }

        try {
            $user->forceFill(['medical_stamp_path' => $path])->save();
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return back()->with('status', 'Sello médico guardado.');
    }

    public function show(Request $request, User $user)
    {
        abort_unless($request->user()->canManageMedicalStampOf($user), 403);
        $disk = Storage::disk('local');
        $path = $user->medical_stamp_path;
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
