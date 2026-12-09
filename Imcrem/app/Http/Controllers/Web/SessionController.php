<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->route('dashboard')
            : view('auth.login');
    }

    public function store(LoginRequest $request, AuthService $authService): RedirectResponse
    {
        $usuario = $authService->authenticate(
            $request->string('username')->toString(),
            $request->string('password')->toString(),
        );

        if ($usuario === null) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Las credenciales no son válidas.']);
        }

        Auth::guard('web')->login($usuario, false);
        $request->session()->regenerate();

        return redirect()->route($this->routeFor($usuario->rol));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Sesión cerrada correctamente.');
    }

    private function routeFor(string $rol): string
    {
        return match ($rol) {
            'superadmin' => 'dashboard.superadmin',
            'admin' => 'dashboard.business',
            default => 'dashboard.operations',
        };
    }
}
