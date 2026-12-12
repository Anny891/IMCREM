<?php
namespace App\Services;
use App\Models\User;
class BusinessNavigationService
{
 public function for(User $user): array
 {
  if($user->rol==='superadmin')return ['platform'=>[['label'=>'Empresas','route'=>'empresas.index','icon'=>'building'],['label'=>'Usuarios','route'=>'usuarios.index','icon'=>'users'],['label'=>'Módulos','route'=>'modulos.index','icon'=>'grid'],['label'=>'Bitácora','route'=>'bitacora.index','icon'=>'history'],['label'=>'Configuración','route'=>'configuracion.index','icon'=>'settings']]];
  $items=['Operaciones'=>[
   ['label'=>'Ventas','icon'=>'sales','children'=>[['label'=>'Punto de venta','route'=>'ventas.create','icon'=>'sales','permission'=>'ventas_caja_cotizaciones.registrar_ventas'],['label'=>'Historial de ventas','route'=>'ventas.index','icon'=>'history','permission'=>'ventas_caja_cotizaciones.consultar_ventas']]],
   ['label'=>'Inventario','icon'=>'inventory','children'=>[['label'=>'Productos','route'=>'inventario.productos','icon'=>'products','permission'=>'compras_inventario.consultar_productos_existencias'],['label'=>'Categorías','route'=>'inventario.categorias','icon'=>'categories','permission'=>'compras_inventario.gestionar_categorias'],['label'=>'Movimientos','route'=>'inventario.movimientos','icon'=>'movements','permission'=>'compras_inventario.consultar_movimientos_inventario'],['label'=>'Ajustes de inventario','route'=>'inventario.ajustes','icon'=>'adjustments','permission'=>'compras_inventario.realizar_ajustes_inventario']]],
   ['label'=>'Compras','route'=>'inventario.compras','icon'=>'purchases','permission'=>'compras_inventario.consultar_compras'],['label'=>'Proveedores','route'=>'inventario.proveedores','icon'=>'suppliers','permission'=>'compras_inventario.gestionar_proveedores'],
   ['label'=>'Caja','icon'=>'cash','children'=>[['label'=>'Control de caja','route'=>'caja.index','icon'=>'cash','permission'=>'ventas_caja_cotizaciones.consultar_caja'],['label'=>'Historial de cajas','route'=>'caja.history','icon'=>'history','permission'=>'ventas_caja_cotizaciones.consultar_caja']]],
   ['label'=>'Cotizaciones','route'=>'cotizaciones.index','icon'=>'quotes','permission'=>'ventas_caja_cotizaciones.consultar_cotizaciones']],
  'Administración'=>[['label'=>'Clientes','route'=>'clientes.index','icon'=>'customers','permission'=>'gestion_comercial.consultar_clientes'],['label'=>'Empleados','icon'=>'employees','permission'=>'administracion_nominas.consultar','business_route'=>$user->rol==='admin'?'empleados.index':null],['label'=>'Nóminas','icon'=>'payroll','permission'=>'administracion_nominas.consultar_nominas'],['label'=>'Gastos','icon'=>'expenses','permission'=>'gestion_financiera.consultar_gastos']],
  'Crecimiento'=>[['label'=>'Catálogo público','icon'=>'catalog','permission'=>'gestion_comercial.configurar_catalogo_publico'],['label'=>'Ganancias','icon'=>'profits','permission'=>'gestion_financiera.consultar_ganancias'],['label'=>'Reportes','icon'=>'reports','permission'=>'gestion_financiera.consultar_reportes_financieros'],['label'=>'Análisis empresarial','icon'=>'analysis','permission'=>'inteligencia_empresarial.consultar_indicadores_empresariales']]];
  $ps=app(PermisoService::class);foreach($items as $group=>$links)$items[$group]=array_values(array_filter(array_map(function(array $link)use($ps,$user):?array{if(isset($link['children'])){$link['children']=array_values(array_filter($link['children'],fn(array $child):bool=>$ps->tienePermiso($user,$child['permission'])));if(!$link['children'])return null;$link['route']=null;}elseif(!$ps->tienePermiso($user,$link['permission']))return null;$link['allowed']=true;$link['route']=$link['business_route']??($link['route']??null);return $link;},$links)));
  return ['business'=>$items,'preferences'=>[['label'=>'Configuración empresarial','route'=>'empresa.configuracion','icon'=>'building','allowed'=>$user->rol==='admin'],['label'=>'Mi perfil','route'=>'configuracion.index','icon'=>'settings','allowed'=>true]]];
 }
}
