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
use App\Http\Controllers\Web\InventarioController;
use App\Http\Controllers\Web\ClienteController;
use App\Http\Controllers\Web\VentaController;
use App\Http\Controllers\Web\CajaController;
use App\Http\Controllers\Web\CotizacionController;
use App\Http\Controllers\Web\PublicCotizacionController;
use App\Http\Controllers\Web\CatalogoController;
use App\Http\Controllers\Web\BusinessIntelligenceController;
use App\Http\Controllers\Web\{NominaController,GastoController};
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

Route::get('/cotizacion/{token}/pdf', [PublicCotizacionController::class, 'pdf'])->middleware('throttle:public')->name('cotizaciones.public.pdf');
Route::get('/cotizacion/{token}', [PublicCotizacionController::class, 'show'])->middleware('throttle:public')->name('cotizaciones.public');
Route::post('/cotizacion/{token}/respuesta', [PublicCotizacionController::class, 'respond'])->middleware(['throttle:public'])->name('cotizaciones.public.respond');
Route::get('/catalogo/{empresa}/marca/{marca}', [CatalogoController::class, 'publicBrand'])->middleware('throttle:public')->name('catalogo.public.brand');
Route::get('/catalogo/{empresa}', [CatalogoController::class, 'publicIndex'])->middleware('throttle:public')->name('catalogo.public');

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
    Route::middleware('role:admin')->prefix('catalogo')->name('catalogo.')->group(function (): void {
        Route::get('/', [CatalogoController::class, 'index'])->name('index');
        Route::patch('/estado', [CatalogoController::class, 'toggle'])->name('toggle');
        Route::patch('/productos/visibilidad', [CatalogoController::class, 'bulkVisibility'])->name('visibility.bulk');
        Route::patch('/productos/{producto}/visibilidad', [CatalogoController::class, 'visibility'])->whereNumber('producto')->name('visibility');
    });
    Route::middleware('role:admin,empleado')->prefix('inteligencia')->name('inteligencia.')->group(function (): void {
        Route::get('/ganancias', [BusinessIntelligenceController::class, 'gains'])->name('gains');
        Route::get('/analisis', [BusinessIntelligenceController::class, 'analysis'])->name('analysis');
        Route::get('/simulador', [BusinessIntelligenceController::class, 'simulator'])->name('simulator');
        Route::get('/recomendaciones', [BusinessIntelligenceController::class, 'recommendations'])->name('recommendations');
        Route::get('/reportes', [BusinessIntelligenceController::class, 'reports'])->name('reports');
        Route::get('/reportes/pdf', [BusinessIntelligenceController::class, 'exportPdf'])->name('reports.pdf');
        Route::get('/reportes/excel', [BusinessIntelligenceController::class, 'exportExcel'])->name('reports.excel');
    });

    Route::middleware('role:admin')->prefix('empleados')->name('empleados.')->group(function (): void {
        Route::get('/papelera', [EmpleadoController::class, 'trash'])->name('trash');
        Route::get('/', [EmpleadoController::class, 'index'])->name('index'); Route::get('/crear', [EmpleadoController::class, 'create'])->name('create'); Route::post('/', [EmpleadoController::class, 'store'])->name('store');
        Route::get('/{empleado}', [EmpleadoController::class, 'show'])->name('show'); Route::get('/{empleado}/editar', [EmpleadoController::class, 'edit'])->name('edit'); Route::put('/{empleado}', [EmpleadoController::class, 'update'])->name('update'); Route::patch('/{empleado}/estado', [EmpleadoController::class, 'state'])->name('state'); Route::delete('/{empleado}', [EmpleadoController::class, 'destroy'])->name('destroy'); Route::patch('/{empleado}/restaurar', [EmpleadoController::class, 'restore'])->name('restore'); Route::post('/{empleado}/cuenta', [EmpleadoController::class, 'account'])->name('account'); Route::patch('/{empleado}/cuenta/estado', [EmpleadoController::class, 'accountState'])->name('account.state'); Route::post('/{empleado}/cuenta/password', [EmpleadoController::class, 'resetPassword'])->name('account.password'); Route::put('/{empleado}/permisos', [EmpleadoController::class, 'permissions'])->name('permissions');
    });

    Route::middleware('role:admin,empleado')->prefix('clientes')->name('clientes.')->group(function (): void {
        Route::get('/papelera', [ClienteController::class, 'trash'])->name('trash'); Route::patch('/{cliente}/restaurar', [ClienteController::class, 'restore'])->whereNumber('cliente')->name('restore');
        Route::get('/', [ClienteController::class, 'index'])->name('index'); Route::get('/crear', [ClienteController::class, 'create'])->name('create'); Route::post('/', [ClienteController::class, 'store'])->name('store'); Route::get('/{cliente}', [ClienteController::class, 'show'])->whereNumber('cliente')->name('show'); Route::get('/{cliente}/editar', [ClienteController::class, 'edit'])->whereNumber('cliente')->name('edit'); Route::put('/{cliente}', [ClienteController::class, 'update'])->whereNumber('cliente')->name('update'); Route::patch('/{cliente}/estado', [ClienteController::class, 'state'])->whereNumber('cliente')->name('state'); Route::delete('/{cliente}', [ClienteController::class, 'destroy'])->whereNumber('cliente')->name('destroy');
    });
    Route::middleware('role:admin,empleado')->prefix('ventas')->name('ventas.')->group(function (): void {
        Route::get('/', [VentaController::class, 'index'])->name('index');
        Route::get('/crear', [VentaController::class, 'create'])->name('create');
        Route::post('/', [VentaController::class, 'store'])->name('store');
        Route::get('/{venta}', [VentaController::class, 'show'])->whereNumber('venta')->name('show');
        Route::get('/{venta}/imprimir', [VentaController::class, 'print'])->whereNumber('venta')->name('print');
        Route::post('/{venta}/anular', [VentaController::class, 'cancel'])->whereNumber('venta')->name('cancel');
    });
    Route::middleware('role:admin,empleado')->prefix('cotizaciones')->name('cotizaciones.')->group(function (): void {
        Route::get('/', [CotizacionController::class, 'index'])->name('index');
        Route::get('/crear', [CotizacionController::class, 'create'])->name('create');
        Route::post('/', [CotizacionController::class, 'store'])->name('store');
        Route::get('/{cotizacion}/editar', [CotizacionController::class, 'edit'])->whereNumber('cotizacion')->name('edit');
        Route::get('/{cotizacion}/imprimir', [CotizacionController::class, 'print'])->whereNumber('cotizacion')->name('print');
        Route::put('/{cotizacion}', [CotizacionController::class, 'update'])->whereNumber('cotizacion')->name('update');
        Route::get('/{cotizacion}', [CotizacionController::class, 'show'])->whereNumber('cotizacion')->name('show');
        Route::post('/{cotizacion}/cancelar', [CotizacionController::class, 'cancel'])->whereNumber('cotizacion')->name('cancel');
        Route::post('/{cotizacion}/convertir', [CotizacionController::class, 'convert'])->whereNumber('cotizacion')->name('convert');
    });
    Route::middleware('role:admin,empleado')->prefix('caja')->name('caja.')->group(function (): void {
        Route::get('/', [CajaController::class, 'index'])->name('index');
        Route::get('/historial', [CajaController::class, 'history'])->name('history');
        Route::post('/abrir', [CajaController::class, 'open'])->name('open');
        Route::post('/movimientos', [CajaController::class, 'movement'])->name('movement');
        Route::post('/cerrar', [CajaController::class, 'close'])->name('close');
        Route::get('/{caja}', [CajaController::class, 'show'])->whereNumber('caja')->name('show');
        Route::get('/{caja}/imprimir', [CajaController::class, 'print'])->whereNumber('caja')->name('print');
    });

    Route::middleware('role:admin,empleado')->prefix('inventario')->name('inventario.')->group(function (): void {
        Route::get('/productos', [InventarioController::class, 'productos'])->name('productos');
        Route::get('/movimientos', [InventarioController::class, 'movimientos'])->name('movimientos');
        Route::get('/ajustes', [InventarioController::class, 'ajustes'])->name('ajustes');
        Route::get('/productos/crear', [InventarioController::class, 'productoCreate'])->name('productos.create');
        Route::get('/productos/papelera', [InventarioController::class, 'productoTrash'])->name('productos.trash');
        Route::post('/productos', [InventarioController::class, 'productoStore'])->name('productos.store');
        Route::get('/productos/{producto}/editar', [InventarioController::class, 'productoEdit'])->whereNumber('producto')->name('productos.edit');
        Route::put('/productos/{producto}', [InventarioController::class, 'productoUpdate'])->whereNumber('producto')->name('productos.update');
        Route::patch('/productos/{producto}/estado', [InventarioController::class, 'productoState'])->whereNumber('producto')->name('productos.state');
        Route::delete('/productos/{producto}', [InventarioController::class, 'productoDelete'])->whereNumber('producto')->name('productos.destroy');
        Route::patch('/productos/{producto}/restaurar', [InventarioController::class, 'productoRestore'])->whereNumber('producto')->name('productos.restore');
        Route::get('/categorias', [InventarioController::class, 'categoriaIndex'])->name('categorias');
        Route::get('/categorias/papelera', [InventarioController::class, 'categoriaTrash'])->name('categorias.trash');
        Route::get('/categorias/{categoria}/editar', [InventarioController::class, 'categoriaEdit'])->whereNumber('categoria')->name('categorias.edit');
        Route::post('/categorias', [InventarioController::class, 'categoriaStore'])->name('categorias.store');
        Route::put('/categorias/{categoria}', [InventarioController::class, 'categoriaUpdate'])->whereNumber('categoria')->name('categorias.update');
        Route::patch('/categorias/{categoria}/restaurar', [InventarioController::class, 'categoriaRestore'])->whereNumber('categoria')->name('categorias.restore');
        Route::patch('/categorias/{categoria}/estado', [InventarioController::class, 'categoriaState'])->whereNumber('categoria')->name('categorias.state');
        Route::delete('/categorias/{categoria}', [InventarioController::class, 'categoriaDelete'])->whereNumber('categoria')->name('categorias.destroy');
        Route::get('/proveedores', [InventarioController::class, 'proveedorIndex'])->name('proveedores');
        Route::get('/proveedores/papelera', [InventarioController::class, 'proveedorTrash'])->name('proveedores.trash');
        Route::get('/proveedores/{proveedor}/editar', [InventarioController::class, 'proveedorEdit'])->whereNumber('proveedor')->name('proveedores.edit');
        Route::get('/proveedores/{proveedor}', [InventarioController::class, 'proveedorShow'])->whereNumber('proveedor')->name('proveedores.show');
        Route::post('/proveedores', [InventarioController::class, 'proveedorStore'])->name('proveedores.store');
        Route::put('/proveedores/{proveedor}', [InventarioController::class, 'proveedorUpdate'])->whereNumber('proveedor')->name('proveedores.update');
        Route::patch('/proveedores/{proveedor}/estado', [InventarioController::class, 'proveedorState'])->whereNumber('proveedor')->name('proveedores.state');
        Route::delete('/proveedores/{proveedor}', [InventarioController::class, 'proveedorDelete'])->whereNumber('proveedor')->name('proveedores.destroy');
        Route::patch('/proveedores/{proveedor}/restaurar', [InventarioController::class, 'proveedorRestore'])->whereNumber('proveedor')->name('proveedores.restore');
        Route::get('/compras', [InventarioController::class, 'compraIndex'])->name('compras');
        Route::get('/compras/crear', [InventarioController::class, 'compraCreate'])->name('compras.create');
        Route::get('/compras/{compra}', [InventarioController::class, 'compraShow'])->whereNumber('compra')->name('compras.show');
        Route::post('/compras', [InventarioController::class, 'compraStore'])->name('compras.store');
        Route::post('/compras/{compra}/anular', [InventarioController::class, 'compraCancel'])->whereNumber('compra')->name('compras.cancel');
        Route::post('/productos/{producto}/ajuste', [InventarioController::class, 'ajuste'])->whereNumber('producto')->name('productos.ajuste');
        Route::get('/productos/{producto}/presentaciones/papelera', [InventarioController::class, 'presentacionTrash'])->whereNumber('producto')->name('productos.presentaciones.trash');
        Route::get('/productos/{producto}/presentaciones', [InventarioController::class, 'presentaciones'])->whereNumber('producto')->name('productos.presentaciones');
        Route::post('/productos/{producto}/presentaciones', [InventarioController::class, 'presentacionStore'])->whereNumber('producto')->name('productos.presentaciones.store');
        Route::patch('/productos/{producto}/presentaciones/{presentacion}/estado', [InventarioController::class, 'presentacionState'])->whereNumber('producto')->whereNumber('presentacion')->name('productos.presentaciones.state');
        Route::delete('/productos/{producto}/presentaciones/{presentacion}', [InventarioController::class, 'presentacionDelete'])->whereNumber('producto')->whereNumber('presentacion')->name('productos.presentaciones.destroy');
        Route::patch('/productos/{producto}/presentaciones/{presentacion}/restaurar', [InventarioController::class, 'presentacionRestore'])->whereNumber('producto')->whereNumber('presentacion')->name('productos.presentaciones.restore');
    });
    Route::middleware('role:admin,empleado')->prefix('nominas')->name('nominas.')->group(function (): void {
        Route::get('/',[NominaController::class,'index'])->name('index');Route::get('/crear',[NominaController::class,'create'])->name('create');Route::post('/',[NominaController::class,'store'])->name('store');Route::get('/{nomina}/imprimir',[NominaController::class,'print'])->whereNumber('nomina')->name('print');Route::get('/{nomina}/pdf',[NominaController::class,'pdf'])->whereNumber('nomina')->name('pdf');Route::get('/{nomina}',[NominaController::class,'show'])->whereNumber('nomina')->name('show');Route::put('/{nomina}',[NominaController::class,'update'])->whereNumber('nomina')->name('update');Route::post('/{nomina}/pagar',[NominaController::class,'pay'])->whereNumber('nomina')->name('pay');Route::post('/{nomina}/anular',[NominaController::class,'cancel'])->whereNumber('nomina')->name('cancel');
    });
    Route::middleware('role:admin,empleado')->prefix('gastos')->name('gastos.')->group(function (): void {
        Route::get('/',[GastoController::class,'index'])->name('index');Route::get('/crear',[GastoController::class,'create'])->name('create');Route::post('/',[GastoController::class,'store'])->name('store');Route::post('/{gasto}/anular',[GastoController::class,'cancel'])->whereNumber('gasto')->name('cancel');
    });
});
