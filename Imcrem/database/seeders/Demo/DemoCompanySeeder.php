<?php

namespace Database\Seeders\Demo;

use App\Models\{Categoria,Cliente,Empleado,Empresa,EmpresaModulo,Modulo,PresentacionProducto,Producto,Proveedor,User};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use LogicException;

final class DemoCompanySeeder
{
    public static function existing(array $d): ?Empresa
    { return Empresa::withTrashed()->where('slug',$d['slug'])->first(); }

    public static function complete(Empresa $e, array $d): bool
    {
        if ($e->trashed() || !$e->estado) return false;
        $counts = [
            'empleados'=>5,'usuarios'=>5,'categorias'=>6,'productos'=>30,'presentaciones'=>15,
            'proveedores'=>5,'clientes'=>15,'compras'=>20,'ventas'=>$d['sales'],'cotizaciones'=>10,
            'nominas'=>6,'gastos'=>15,'cajas'=>$d['cash']?4:0,
        ];
        foreach ($counts as $relation=>$expected) {
            $actual = match ($relation) {
                'usuarios'=>User::where('empresa_id',$e->id)->whereNull('deleted_at')->count(),
                'presentaciones'=>PresentacionProducto::whereHas('producto',fn($q)=>$q->where('empresa_id',$e->id))->whereNull('deleted_at')->count(),
                default=>$e->{$relation}()->whereNull($relation==='cajas'?'deleted_at':'deleted_at')->count(),
            };
            if ($actual !== $expected) return false;
        }
        if (Producto::where('empresa_id',$e->id)->where('imagen','like','img/demo/productos/%')->count() !== 30) return false;
        return true;
    }

    public static function create(array $d, int $actor): Empresa
    {
        $e = new Empresa;
        $e->forceFill(['nombre'=>$d['name'],'razon_social'=>$d['name'].' S. de R.L.','rtn'=>$d['cash']?'08011999123456':'08011999234567','rubro'=>$d['key']==='dulceria'?'Confitería':'Papelería y útiles','departamento'=>'Cortés','municipio'=>'San Pedro Sula','direccion'=>'Boulevard de demostración, local 10','telefono'=>$d['cash']?'99990001':'99990002','whatsapp'=>$d['cash']?'99990001':'99990002','email'=>'demo-'.$d['key'].'@example.com','slug'=>$d['slug'],'catalogo_activo'=>true,'control_caja'=>$d['cash'],'estado'=>true,'created_by'=>$actor]);
        $e->saveQuietly();
        $codes=['gestion_comercial','compras_inventario','ventas_caja_cotizaciones','administracion_nominas','gestion_financiera','inteligencia_empresarial'];
        foreach ($codes as $code) { $m=Modulo::where('codigo',$code)->first(); if (!$m) throw new LogicException("Falta el módulo {$code}; ejecuta los seeders base en una base aislada."); $pivot=new EmpresaModulo; $pivot->forceFill(['empresa_id'=>$e->id,'modulo_id'=>$m->id,'habilitado'=>true,'created_by'=>$actor]); $pivot->saveQuietly(); }
        return $e;
    }

    public static function people(Empresa $e, array $d, string $password, int $actor): void
    {
        $base=$d['key']; $users=[]; $names=['Ana López','Bruno Martínez','Carla Reyes','Diego Flores','Elena Cruz'];
        $cargos=['Vendedor/Cajero','Encargado de inventario','Encargado de compras','Contador','Otro'];
        $adminUsername='admin_'.$base; $adminEmail=$adminUsername.'@example.com';
        if (User::withTrashed()->where(fn($q)=>$q->where('username',$adminUsername)->orWhere('email',$adminEmail))->exists()) throw new LogicException("El usuario demo {$adminUsername} ya existe fuera de una carga completa.");
        $admin=new User; $admin->forceFill(['empresa_id'=>$e->id,'name'=>$d['name'].' Admin','username'=>$adminUsername,'email'=>$adminEmail,'password'=>Hash::make($password),'rol'=>'admin','estado'=>true,'created_by'=>$actor]); $admin->saveQuietly(); $users[]=$admin;
        foreach (array_slice($names,0,4) as $i=>$name) {
            $suffix=$base.'-'.($i+1); $username='demo_'.$suffix; $email=$username.'@example.com';
            if (User::withTrashed()->where(fn($q)=>$q->where('username',$username)->orWhere('email',$email))->exists()) throw new LogicException("El usuario demo {$username} ya existe fuera de una carga completa.");
            $u=new User; $u->forceFill(['empresa_id'=>$e->id,'name'=>$name,'username'=>$username,'email'=>$email,'password'=>Hash::make($password),'rol'=>'empleado','estado'=>true,'created_by'=>$actor]); $u->saveQuietly(); $users[]=$u;
        }
        foreach ($names as $i=>$name) { $emp=new Empleado; $emp->forceFill(['empresa_id'=>$e->id,'user_id'=>$users[$i]->id??null,'dni'=>'08011999'.str_pad((string)($i+1).($d['cash']?'1':'2'),5,'0',STR_PAD_LEFT),'nombre'=>$name,'telefono'=>'9888'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT),'email'=>$users[$i]->email??null,'direccion'=>'Zona demo','cargo'=>$cargos[$i],'fecha_contratacion'=>'2026-01-05','salario_base'=>[8500,9000,9500,12000,7000][$i],'frecuencia_pago'=>['semanal','quincenal','mensual','mensual','mensual'][$i],'estado'=>true,'created_by'=>$actor]); $emp->saveQuietly(); }
        for($i=1;$i<=15;$i++){ $c=new Cliente; $c->forceFill(['empresa_id'=>$e->id,'nombre'=>($base==='dulceria'?'Cliente Dulce ':'Cliente Papel ').$i,'dni'=>'08011998'.str_pad((string)$i,5,'0',STR_PAD_LEFT),'telefono'=>'9777'.str_pad((string)$i,4,'0',STR_PAD_LEFT),'email'=>'cliente'.$i.'-'.$base.'@example.com','direccion'=>'Colonia demo','clasificacion'=>['regular','frecuente','exclusivo'][$i%3],'estado'=>true,'created_by'=>$actor]); $c->saveQuietly(); }
        for($i=1;$i<=5;$i++){ $p=new Proveedor; $p->forceFill(['empresa_id'=>$e->id,'nombre_comercial'=>($base==='dulceria'?'Distribuidora Dulce ':'Suministros Creativos ').$i,'rtn'=>'08011997'.str_pad((string)$i,6,'0',STR_PAD_LEFT),'contacto'=>'Contacto demo '.$i,'telefono'=>'9666'.str_pad((string)$i,4,'0',STR_PAD_LEFT),'email'=>'proveedor'.$i.'-'.$base.'@example.com','direccion'=>'Parque industrial demo','estado'=>true,'created_by'=>$actor]); $p->saveQuietly(); }
    }

    public static function catalog(Empresa $e, array $d, int $actor): void
    {
        $cats=[]; $names=$d['key']==='dulceria'?['Dulces','Chocolates','Galletas','Bebidas','Snacks','Regalos']:['Cuadernos','Escritura','Arte','Oficina','Escolar','Tecnología'];
        foreach($names as $name){$c=new Categoria;$c->forceFill(['empresa_id'=>$e->id,'nombre'=>$name,'descripcion'=>'Categoría demo de '.$d['name'],'estado'=>true,'created_by'=>$actor]);$c->saveQuietly();$cats[]=$c;}
        $products=[]; for($i=1;$i<=30;$i++){ $cat=$cats[($i-1)%6]; $name=$d['key']==='dulceria'?['Fruta melina','Chocolate verito','Paletas payaso','Redondo choco','Gomitas frutales'][$i%5].' '.$i:['Cuaderno creativo','Bolígrafo azul','Pintura escolar','Carpeta oficio','Memoria USB'][$i%5].' '.$i; $image=$d['key']==='dulceria'?['dulceria-dulces.svg','dulceria-chocolates.svg','dulceria-bebidas.svg'][($i-1)%3]:['papeleria-cuadernos.svg','papeleria-escritura.svg','papeleria-arte.svg'][($i-1)%3]; $p=new Producto; $p->forceFill(['empresa_id'=>$e->id,'categoria_id'=>$cat->id,'codigo'=>$d['prefix'].'-'.str_pad((string)$i,3,'0',STR_PAD_LEFT),'codigo_barras'=>$d['prefix'].'7'.str_pad((string)$i,11,'0',STR_PAD_LEFT),'nombre'=>$name,'descripcion'=>'Producto de demostración para pruebas.','marca'=>$d['key']==='dulceria'?'Marca Dulce':'Marca Creativa','marca_slug'=>$d['key']==='dulceria'?'marca-dulce':'marca-creativa','unidad_medida'=>'Unidad','costo_promedio'=>0,'precio_venta'=>round(15+$i*1.75,2),'stock_actual'=>0,'stock_minimo'=>10,'imagen'=>'img/demo/productos/'.$image,'visible_catalogo'=>$i%4!==0,'estado'=>true,'created_by'=>$actor]);$p->saveQuietly();$products[]=$p;if($i%2===0){$pr=new PresentacionProducto;$pr->forceFill(['producto_id'=>$p->id,'nombre'=>$i%4===0?'Caja de 12 unidades':'Paquete de 6 unidades','unidades_equivalentes'=>$i%4===0?12:6,'precio_venta'=>round($p->precio_venta*($i%4===0?10.8:5.5),2),'estado'=>true,'created_by'=>$actor]);$pr->saveQuietly();}}
    }
}
