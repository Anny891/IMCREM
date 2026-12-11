<?php

use App\Http\Controllers\Api\TokenController;
use App\Http\Controllers\Api\EmpresaController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ModuloController;
use App\Http\Controllers\Api\BitacoraController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\EmpleadoController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [TokenController::class, 'store'])
    ->middleware('throttle:auth.login')
    ->name('api.login');

Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'throttle:api'])->group(function (): void {
    Route::get('/me', [TokenController::class, 'me'])->name('api.me');
});
Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:admin,empleado', 'throttle:api'])->group(function (): void {
    Route::get('/empresa/dashboard', [BusinessController::class, 'dashboard'])->name('api.business.dashboard');
});
Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:admin', 'throttle:api'])->prefix('empresa/configuracion')->name('api.business.configuration.')->group(function (): void {
    Route::get('/', [BusinessController::class, 'show'])->name('show');
    Route::post('/', [BusinessController::class, 'update'])->name('update');
});
Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:admin', 'throttle:api'])->prefix('empleados')->name('api.empleados.')->group(function (): void {
    Route::get('/', [EmpleadoController::class, 'index'])->name('index'); Route::post('/', [EmpleadoController::class, 'store'])->name('store'); Route::get('/{empleado}', [EmpleadoController::class, 'show'])->name('show'); Route::get('/{empleado}/permisos', [EmpleadoController::class, 'permissions'])->name('permissions.show'); Route::put('/{empleado}', [EmpleadoController::class, 'update'])->name('update'); Route::patch('/{empleado}/estado', [EmpleadoController::class, 'state'])->name('state'); Route::delete('/{empleado}', [EmpleadoController::class, 'destroy'])->name('destroy'); Route::patch('/{empleado}/restaurar', [EmpleadoController::class, 'restore'])->name('restore'); Route::post('/{empleado}/cuenta', [EmpleadoController::class, 'account'])->name('account'); Route::patch('/{empleado}/cuenta/estado', [EmpleadoController::class, 'accountState'])->name('account.state'); Route::post('/{empleado}/cuenta/password', [EmpleadoController::class, 'resetPassword'])->name('account.password'); Route::put('/{empleado}/permisos', [EmpleadoController::class, 'updatePermissions'])->name('permissions');
});
Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'throttle:api'])->prefix('configuracion')->name('api.configuracion.')->group(function (): void { Route::get('/perfil', [ProfileController::class, 'show'])->name('profile.show'); Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update'); Route::put('/password', [ProfileController::class, 'password'])->name('password'); });
Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:superadmin', 'throttle:api'])->prefix('bitacora')->name('api.bitacora.')->group(function (): void { Route::get('/', [BitacoraController::class, 'index'])->name('index'); Route::get('/{bitacora}', [BitacoraController::class, 'show'])->name('show'); });
Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:superadmin', 'throttle:api'])->prefix('modulos')->name('api.modulos.')->group(function (): void { Route::get('/', [ModuloController::class, 'index'])->name('index'); Route::get('/{modulo}', [ModuloController::class, 'show'])->name('show'); Route::put('/{modulo}', [ModuloController::class, 'update'])->name('update'); Route::patch('/{modulo}/estado', [ModuloController::class, 'state'])->name('state'); });

Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:superadmin', 'throttle:api'])->prefix('usuarios')->name('api.usuarios.')->group(function (): void {
    Route::get('/papelera', [UserController::class, 'trash'])->name('trash'); Route::patch('/{usuario}/restaurar', [UserController::class, 'restore'])->name('restore'); Route::get('/', [UserController::class, 'index'])->name('index'); Route::post('/', [UserController::class, 'store'])->name('store'); Route::get('/{usuario}', [UserController::class, 'show'])->name('show'); Route::put('/{usuario}', [UserController::class, 'update'])->name('update'); Route::patch('/{usuario}/estado', [UserController::class, 'state'])->name('state'); Route::post('/{usuario}/password', [UserController::class, 'reset'])->name('reset'); Route::delete('/{usuario}', [UserController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:superadmin', 'throttle:api'])->prefix('empresas')->name('api.empresas.')->group(function (): void {
    Route::get('/papelera', [EmpresaController::class, 'trash'])->name('trash');
    Route::patch('/{empresa}/restaurar', [EmpresaController::class, 'restore'])->name('restore');
    Route::get('/', [EmpresaController::class, 'index'])->name('index');
    Route::post('/', [EmpresaController::class, 'store'])->name('store');
    Route::get('/{empresa}', [EmpresaController::class, 'show'])->name('show');
    Route::put('/{empresa}', [EmpresaController::class, 'update'])->name('update');
    Route::put('/{empresa}/modulos', [EmpresaController::class, 'modules'])->name('modules');
    Route::patch('/{empresa}/estado', [EmpresaController::class, 'state'])->name('state');
    Route::delete('/{empresa}', [EmpresaController::class, 'destroy'])->name('destroy');
});

Route::post('/logout', [TokenController::class, 'destroy'])
    ->middleware(['auth:sanctum', 'throttle:api'])
    ->name('api.logout');
