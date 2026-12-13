<?php

use App\Http\Controllers\Api\TokenController;
use App\Http\Controllers\Api\EmpresaController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ModuloController;
use App\Http\Controllers\Api\BitacoraController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\EmpleadoController;
use App\Http\Controllers\Api\InventarioController;
use App\Http\Controllers\Api\ClienteController;
use App\Http\Controllers\Api\VentaController;
use App\Http\Controllers\Api\CajaController;
use App\Http\Controllers\Api\CotizacionController;
use App\Http\Controllers\Api\{NominaController,GastoController};
use App\Http\Controllers\Api\CatalogoController;
use App\Http\Controllers\Api\BusinessIntelligenceController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [TokenController::class, 'store'])
    ->middleware('throttle:auth.login')
    ->name('api.login');

Route::get('/catalogo/{empresa}', [CatalogoController::class, 'publicIndex'])->middleware('throttle:public')->name('api.catalogo.public');
Route::post('/catalogo/{empresa}/validar', [CatalogoController::class, 'validateSelection'])->middleware('throttle:public')->name('api.catalogo.validate');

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
Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:admin', 'throttle:api'])->prefix('catalogo')->name('api.catalogo.')->group(function (): void {
    Route::get('/', [CatalogoController::class, 'settings'])->name('settings');
    Route::patch('/estado', [CatalogoController::class, 'toggle'])->name('toggle');
    Route::patch('/productos/visibilidad', [CatalogoController::class, 'bulkVisibility'])->name('visibility.bulk');
    Route::patch('/productos/{producto}/visibilidad', [CatalogoController::class, 'visibility'])->whereNumber('producto')->name('visibility');
});
Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:admin,empleado', 'throttle:api'])->prefix('inteligencia')->name('api.inteligencia.')->group(function (): void {
    Route::get('/ganancias', [BusinessIntelligenceController::class, 'gains'])->name('gains');
    Route::get('/analisis', [BusinessIntelligenceController::class, 'analysis'])->name('analysis');
    Route::post('/simular', [BusinessIntelligenceController::class, 'simulate'])->name('simulate');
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

Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:admin,empleado', 'throttle:api'])->prefix('clientes')->name('api.clientes.')->group(function (): void {
    Route::get('/papelera', [ClienteController::class, 'trash'])->name('trash'); Route::patch('/{cliente}/restaurar', [ClienteController::class, 'restore'])->whereNumber('cliente')->name('restore'); Route::get('/', [ClienteController::class, 'index'])->name('index'); Route::post('/', [ClienteController::class, 'store'])->name('store'); Route::get('/{cliente}', [ClienteController::class, 'show'])->whereNumber('cliente')->name('show'); Route::put('/{cliente}', [ClienteController::class, 'update'])->whereNumber('cliente')->name('update'); Route::patch('/{cliente}/estado', [ClienteController::class, 'state'])->whereNumber('cliente')->name('state'); Route::delete('/{cliente}', [ClienteController::class, 'destroy'])->whereNumber('cliente')->name('destroy');
});
Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:admin,empleado', 'throttle:api'])->prefix('ventas')->name('api.ventas.')->group(function (): void {
    Route::get('/productos', [VentaController::class, 'products'])->name('products');
    Route::get('/', [VentaController::class, 'index'])->name('index');
    Route::post('/', [VentaController::class, 'store'])->name('store');
    Route::get('/{venta}', [VentaController::class, 'show'])->whereNumber('venta')->name('show');
    Route::post('/{venta}/anular', [VentaController::class, 'cancel'])->whereNumber('venta')->name('cancel');
});
Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:admin,empleado', 'throttle:api'])->prefix('cotizaciones')->name('api.cotizaciones.')->group(function (): void {
 Route::get('/',[CotizacionController::class,'index'])->name('index');Route::post('/',[CotizacionController::class,'store'])->name('store');Route::get('/{cotizacion}',[CotizacionController::class,'show'])->whereNumber('cotizacion')->name('show');Route::put('/{cotizacion}',[CotizacionController::class,'update'])->whereNumber('cotizacion')->name('update');Route::post('/{cotizacion}/cancelar',[CotizacionController::class,'cancel'])->whereNumber('cotizacion')->name('cancel');Route::post('/{cotizacion}/convertir',[CotizacionController::class,'convert'])->whereNumber('cotizacion')->name('convert');
});
Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:admin,empleado', 'throttle:api'])->prefix('caja')->name('api.caja.')->group(function (): void {
 Route::get('/',[CajaController::class,'show'])->name('show');Route::get('/historial',[CajaController::class,'history'])->name('history');Route::post('/abrir',[CajaController::class,'open'])->name('open');Route::post('/movimientos',[CajaController::class,'movement'])->name('movement');Route::post('/cerrar',[CajaController::class,'close'])->name('close');Route::get('/{caja}',[CajaController::class,'detail'])->whereNumber('caja')->name('detail');
});

Route::middleware(['auth:sanctum', 'account.active', 'company.active', 'role:admin,empleado', 'throttle:api'])->prefix('inventario')->name('api.inventario.')->group(function (): void {
    Route::get('/productos', [InventarioController::class, 'productos'])->name('productos');
    Route::get('/productos/{producto}', [InventarioController::class, 'productoShow'])->whereNumber('producto')->name('productos.show');
    Route::get('/productos/papelera', [InventarioController::class, 'productoTrash'])->name('productos.trash');
    Route::get('/movimientos', [InventarioController::class, 'movimientos'])->name('movimientos');
    Route::post('/productos', [InventarioController::class, 'producto'])->name('productos.store');
    Route::put('/productos/{producto}', [InventarioController::class, 'productoUpdate'])->whereNumber('producto')->name('productos.update');
    Route::patch('/productos/{producto}/estado', [InventarioController::class, 'productoState'])->whereNumber('producto')->name('productos.state');
    Route::delete('/productos/{producto}', [InventarioController::class, 'productoDelete'])->whereNumber('producto')->name('productos.destroy');
    Route::patch('/productos/{producto}/restaurar', [InventarioController::class, 'productoRestore'])->whereNumber('producto')->name('productos.restore');
    Route::get('/categorias', [InventarioController::class, 'categorias'])->name('categorias');
    Route::get('/categorias/papelera', [InventarioController::class, 'categoriaTrash'])->name('categorias.trash');
    Route::post('/categorias', [InventarioController::class, 'categoria'])->name('categorias.store');
    Route::get('/categorias/{categoria}', [InventarioController::class, 'categoriaShow'])->whereNumber('categoria')->name('categorias.show');
    Route::put('/categorias/{categoria}', [InventarioController::class, 'categoriaUpdate'])->whereNumber('categoria')->name('categorias.update');
    Route::patch('/categorias/{categoria}/estado', [InventarioController::class, 'categoriaState'])->whereNumber('categoria')->name('categorias.state');
    Route::delete('/categorias/{categoria}', [InventarioController::class, 'categoriaDelete'])->whereNumber('categoria')->name('categorias.destroy');
    Route::patch('/categorias/{categoria}/restaurar', [InventarioController::class, 'categoriaRestore'])->whereNumber('categoria')->name('categorias.restore');
    Route::get('/proveedores', [InventarioController::class, 'proveedores'])->name('proveedores');
    Route::get('/proveedores/papelera', [InventarioController::class, 'proveedoresTrash'])->name('proveedores.trash');
    Route::post('/proveedores', [InventarioController::class, 'proveedor'])->name('proveedores.store');
    Route::get('/proveedores/{proveedor}', [InventarioController::class, 'proveedorShow'])->whereNumber('proveedor')->name('proveedores.show');
    Route::put('/proveedores/{proveedor}', [InventarioController::class, 'proveedorUpdate'])->whereNumber('proveedor')->name('proveedores.update');
    Route::patch('/proveedores/{proveedor}/estado', [InventarioController::class, 'proveedorState'])->whereNumber('proveedor')->name('proveedores.state');
    Route::delete('/proveedores/{proveedor}', [InventarioController::class, 'proveedorDelete'])->whereNumber('proveedor')->name('proveedores.destroy');
    Route::patch('/proveedores/{proveedor}/restaurar', [InventarioController::class, 'proveedorRestore'])->whereNumber('proveedor')->name('proveedores.restore');
    Route::get('/compras', [InventarioController::class, 'compras'])->name('compras');
    Route::post('/compras', [InventarioController::class, 'compra'])->name('compras.store');
    Route::get('/compras/{compra}', [InventarioController::class, 'compraShow'])->whereNumber('compra')->name('compras.show');
    Route::post('/compras/{compra}/anular', [InventarioController::class, 'anular'])->whereNumber('compra')->name('compras.cancel');
    Route::post('/productos/{producto}/ajuste', [InventarioController::class, 'ajuste'])->whereNumber('producto')->name('productos.ajuste');
    Route::get('/productos/{producto}/presentaciones/papelera', [InventarioController::class, 'presentacionTrash'])->whereNumber('producto')->name('productos.presentaciones.trash');
    Route::get('/productos/{producto}/presentaciones', [InventarioController::class, 'presentaciones'])->whereNumber('producto')->name('productos.presentaciones');
    Route::post('/productos/{producto}/presentaciones', [InventarioController::class, 'presentacionStore'])->whereNumber('producto')->name('productos.presentaciones.store');
    Route::patch('/productos/{producto}/presentaciones/{presentation}/estado', [InventarioController::class, 'presentacionState'])->whereNumber('producto')->whereNumber('presentation')->name('productos.presentaciones.state');
    Route::delete('/productos/{producto}/presentaciones/{presentation}', [InventarioController::class, 'presentacionDelete'])->whereNumber('producto')->whereNumber('presentation')->name('productos.presentaciones.destroy');
    Route::patch('/productos/{producto}/presentaciones/{presentation}/restaurar', [InventarioController::class, 'presentacionRestore'])->whereNumber('producto')->whereNumber('presentation')->name('productos.presentaciones.restore');
});

Route::middleware(['auth:sanctum','account.active','company.active','role:admin,empleado','throttle:api'])->group(function (): void {
    Route::get('/nominas',[NominaController::class,'index'])->name('api.nominas.index');Route::post('/nominas',[NominaController::class,'store'])->name('api.nominas.store');Route::get('/nominas/{nomina}',[NominaController::class,'show'])->whereNumber('nomina')->name('api.nominas.show');Route::put('/nominas/{nomina}',[NominaController::class,'update'])->whereNumber('nomina')->name('api.nominas.update');Route::post('/nominas/{nomina}/pagar',[NominaController::class,'pay'])->whereNumber('nomina')->name('api.nominas.pay');Route::post('/nominas/{nomina}/anular',[NominaController::class,'cancel'])->whereNumber('nomina')->name('api.nominas.cancel');
    Route::get('/gastos',[GastoController::class,'index'])->name('api.gastos.index');Route::post('/gastos',[GastoController::class,'store'])->name('api.gastos.store');Route::get('/gastos/{gasto}',[GastoController::class,'show'])->whereNumber('gasto')->name('api.gastos.show');Route::post('/gastos/{gasto}/anular',[GastoController::class,'cancel'])->whereNumber('gasto')->name('api.gastos.cancel');
});
Route::post('/logout', [TokenController::class, 'destroy'])
    ->middleware(['auth:sanctum', 'throttle:api'])
    ->name('api.logout');
