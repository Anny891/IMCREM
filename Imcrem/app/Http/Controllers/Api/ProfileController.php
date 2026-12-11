<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\PlatformUserResource;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request): PlatformUserResource { return new PlatformUserResource($request->user()->load('empresa')); }
    public function update(UpdateProfileRequest $request, ProfileService $service): PlatformUserResource { return new PlatformUserResource($service->actualizar($request->user(), $request->validated())); }
    public function password(ChangePasswordRequest $request, ProfileService $service): JsonResponse { if (! Hash::check($request->string('current_password')->toString(), $request->user()->password)) { return response()->json(['message' => 'La contraseña actual no es válida.'], 422); } $service->cambiarPassword($request->user(), $request->string('password')->toString()); return response()->json(['message' => 'Contraseña actualizada y sesiones revocadas.']); }
}
