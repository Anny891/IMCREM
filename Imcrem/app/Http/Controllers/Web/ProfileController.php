<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View { return view('configuracion.index', ['usuario' => $request->user()]); }
    public function update(UpdateProfileRequest $request, ProfileService $service): RedirectResponse { $service->actualizar($request->user(), $request->validated()); return back()->with('status', 'Perfil actualizado correctamente.'); }
    public function password(ChangePasswordRequest $request, ProfileService $service): RedirectResponse { if (! Hash::check($request->string('current_password')->toString(), $request->user()->password)) { return back()->withErrors(['current_password' => 'La contraseña actual no es válida.']); } $service->cambiarPassword($request->user(), $request->string('password')->toString(), $request->session()->getId()); $request->session()->regenerate(); return back()->with('status', 'Contraseña actualizada y sesiones anteriores revocadas.'); }
}
