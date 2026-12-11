<?php

use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\SessionController;
use App\Http\Controllers\Web\EmpresaController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\ModuloController;
use App\Http\Controllers\Web\BitacoraController;
use App\Http\Controllers\Web\ProfileController;
use App\Http\Controllers\Web\BusinessController;
use App\Http\Controllers\Web\EmpleadoController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])
        ->middleware('throttle:auth.login')
        ->name('login.store');
});

Route::post('/logout', [SessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'account.active', 'company.active'])->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/superadministracion', [DashboardController::class, 'superadmin'])
        ->middleware('role:superadmin')
        ->name('dashboard.superadmin');

    Route::middleware('role:superadmin')->prefix('empresas')->name('empresas.')->group(function (): void {
        Route::get('/papelera', [EmpresaController::class, 'trash'])->name('trash');
        Route::patch('/{empresa}/restaurar', [EmpresaController::class, 'restore'])->name('restore');
        Route::get('/', [EmpresaController::class, 'index'])->name('index');
        Route::get('/crear', [EmpresaController::class, 'create'])->name('create');
        Route::post('/', [EmpresaController::class, 'store'])->name('store');
        Route::get('/{empresa}', [EmpresaController::class, 'show'])->name('show');
        Route::get('/{empresa}/editar', [EmpresaController::class, 'edit'])->name('edit');
        Route::put('/{empresa}', [EmpresaController::class, 'update'])->name('update');
        Route::put('/{empresa}/modulos', [EmpresaController::class, 'modules'])->name('modules');
        Route::patch('/{empresa}/estado', [EmpresaController::class, 'state'])->name('state');
        Route::delete('/{empresa}', [EmpresaController::class, 'destroy'])->name('destroy');
    });

    Route::middleware('role:superadmin')->prefix('usuarios')->name('usuarios.')->group(function (): void {
        Route::get('/papelera', [UserController::class, 'trash'])->name('trash'); Route::patch('/{usuario}/restaurar', [UserController::class, 'restore'])->name('restore');
        Route::get('/', [UserController::class, 'index'])->name('index'); Route::get('/crear', [UserController::class, 'create'])->name('create'); Route::post('/', [UserController::class, 'store'])->name('store'); Route::get('/{usuario}/editar', [UserController::class, 'edit'])->name('edit'); Route::put('/{usuario}', [UserController::class, 'update'])->name('update'); Route::patch('/{usuario}/estado', [UserController::class, 'state'])->name('state'); Route::post('/{usuario}/password', [UserController::class, 'reset'])->name('reset'); Route::delete('/{usuario}', [UserController::class, 'destroy'])->name('destroy');
    });
    Route::middleware('role:superadmin')->prefix('modulos')->name('modulos.')->group(function (): void {
        Route::get('/', [ModuloController::class, 'index'])->name('index'); Route::get('/{modulo}', [ModuloController::class, 'show'])->name('show'); Route::put('/{modulo}', [ModuloController::class, 'update'])->name('update'); Route::patch('/{modulo}/estado', [ModuloController::class, 'state'])->name('state');
    });
    Route::middleware('role:superadmin')->prefix('bitacora')->name('bitacora.')->group(function (): void { Route::get('/', [BitacoraController::class, 'index'])->name('index'); Route::get('/{bitacora}', [BitacoraController::class, 'show'])->name('show'); });
    Route::get('/configuracion', [ProfileController::class, 'edit'])->name('configuracion.index'); Route::put('/configuracion/perfil', [ProfileController::class, 'update'])->name('configuracion.profile'); Route::put('/configuracion/password', [ProfileController::class, 'password'])->name('configuracion.password');

    Route::get('/empresa', [BusinessController::class, 'dashboard'])
        ->middleware('role:admin')
        ->name('dashboard.business');

    Route::get('/operaciones', [BusinessController::class, 'operations'])
        ->middleware('role:empleado')
        ->name('dashboard.operations');

    Route::middleware('role:admin')->prefix('empresa/configuracion')->name('empresa.')->group(function (): void {
        Route::get('/', [BusinessController::class, 'edit'])->name('configuracion');
        Route::put('/', [BusinessController::class, 'update'])->name('configuracion.update');
    });

    Route::middleware('role:admin')->prefix('empleados')->name('empleados.')->group(function (): void {
        Route::get('/papelera', [EmpleadoController::class, 'trash'])->name('trash');
        Route::get('/', [EmpleadoController::class, 'index'])->name('index'); Route::get('/crear', [EmpleadoController::class, 'create'])->name('create'); Route::post('/', [EmpleadoController::class, 'store'])->name('store');
        Route::get('/{empleado}', [EmpleadoController::class, 'show'])->name('show'); Route::get('/{empleado}/editar', [EmpleadoController::class, 'edit'])->name('edit'); Route::put('/{empleado}', [EmpleadoController::class, 'update'])->name('update'); Route::patch('/{empleado}/estado', [EmpleadoController::class, 'state'])->name('state'); Route::delete('/{empleado}', [EmpleadoController::class, 'destroy'])->name('destroy'); Route::patch('/{empleado}/restaurar', [EmpleadoController::class, 'restore'])->name('restore'); Route::post('/{empleado}/cuenta', [EmpleadoController::class, 'account'])->name('account'); Route::patch('/{empleado}/cuenta/estado', [EmpleadoController::class, 'accountState'])->name('account.state'); Route::post('/{empleado}/cuenta/password', [EmpleadoController::class, 'resetPassword'])->name('account.password'); Route::put('/{empleado}/permisos', [EmpleadoController::class, 'permissions'])->name('permissions');
    });
});
