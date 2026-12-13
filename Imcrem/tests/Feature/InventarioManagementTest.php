<?php

namespace Tests\Feature;

use App\Models\{Categoria,Empresa,EmpresaModulo,Modulo,Permiso,PresentacionProducto,Producto,Proveedor,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventarioManagementTest extends TestCase
{
    use RefreshDatabase;
    private User $admin;
    private Empresa $empresa;
    protected function setUp(): void
    {
        parent::setUp();
        $super=User::factory()->create(['rol'=>'superadmin','estado'=>true]); Auth::setUser($super);
        $this->empresa=Empresa::forceCreate(['nombre'=>'Empresa inventario','rubro'=>'Comercio','departamento'=>'Cortés','municipio'=>'Choloma','telefono'=>'99999999','slug'=>'empresa-inventario','estado'=>true]);
        $module=Modulo::forceCreate(['codigo'=>'compras_inventario','nombre'=>'Compras e inventario','descripcion'=>'Inventario','estado'=>true]); EmpresaModulo::forceCreate(['empresa_id'=>$this->empresa->id,'modulo_id'=>$module->id,'habilitado'=>true]);
        foreach(['consultar_productos_existencias','registrar_productos','editar_productos','gestionar_categorias','gestionar_proveedores','consultar_compras','registrar_compras','anular_compras','realizar_ajustes_inventario'] as $code) Permiso::forceCreate(['modulo_id'=>$module->id,'codigo'=>'compras_inventario.'.$code,'nombre'=>$code,'descripcion'=>$code,'estado'=>true,'predeterminado_empleado'=>false]);
        Auth::forgetGuards(); $this->admin=User::factory()->create(['rol'=>'admin','empresa_id'=>$this->empresa->id,'estado'=>true,'password'=>Hash::make('AdminSeguro123!')]); Auth::setUser($this->admin);
    }
    public function test_producto_se_crea_con_aislamiento_y_no_acepta_stock_directo(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Abarrotes','estado'=>true]);
        $response=$this->actingAs($this->admin)->postJson('/api/inventario/productos',['categoria_id'=>$category->id,'codigo'=>'P-1','nombre'=>'Producto Uno','unidad_medida'=>'unidad','precio_venta'=>20,'stock_minimo'=>2,'stock_inicial'=>12,'stock_actual'=>99]);
        $response->assertCreated(); $this->assertDatabaseHas('productos',['codigo'=>'P-1','stock_actual'=>12]); $this->assertDatabaseHas('movimientos_inventario',['tipo_movimiento'=>'stock_inicial','stock_resultante'=>12]);
    }
    public function test_compra_actualiza_stock_costo_promedio_y_movimiento(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Abarrotes','estado'=>true]); $product=Producto::forceCreate(['empresa_id'=>$this->empresa->id,'categoria_id'=>$category->id,'codigo'=>'P-2','nombre'=>'Producto Dos','unidad_medida'=>'unidad','costo_promedio'=>10,'precio_venta'=>20,'stock_actual'=>100,'estado'=>true]); $supplier=Proveedor::forceCreate(['empresa_id'=>$this->empresa->id,'nombre_comercial'=>'Proveedor Uno','telefono'=>'99999999','estado'=>true]);
        $this->actingAs($this->admin)->postJson('/api/inventario/compras',['proveedor_id'=>$supplier->id,'fecha'=>'2026-12-11 10:00:00','metodo_pago'=>'efectivo','detalles'=>[['producto_id'=>$product->id,'cantidad'=>50,'costo'=>16]]])->assertCreated();
        $this->assertDatabaseHas('productos',['id'=>$product->id,'stock_actual'=>150,'costo_promedio'=>'12.0000']); $this->assertDatabaseHas('movimientos_inventario',['producto_id'=>$product->id,'cantidad'=>50,'tipo_movimiento'=>'compra']);
    }
    public function test_compra_rechaza_producto_de_otra_empresa(): void
    {
        $other=Empresa::forceCreate(['nombre'=>'Otra','rubro'=>'Comercio','departamento'=>'Cortés','municipio'=>'Choloma','telefono'=>'88888888','slug'=>'otra-inventario','estado'=>true]); $category=Categoria::forceCreate(['empresa_id'=>$other->id,'nombre'=>'Abarrotes','estado'=>true]); $product=Producto::forceCreate(['empresa_id'=>$other->id,'categoria_id'=>$category->id,'codigo'=>'OT-1','nombre'=>'Ajeno','unidad_medida'=>'unidad','precio_venta'=>10,'estado'=>true]); $supplier=Proveedor::forceCreate(['empresa_id'=>$this->empresa->id,'nombre_comercial'=>'Proveedor','telefono'=>'99999999','estado'=>true]);
        $this->actingAs($this->admin)->postJson('/api/inventario/compras',['proveedor_id'=>$supplier->id,'fecha'=>'2026-12-11','metodo_pago'=>'efectivo','detalles'=>[['producto_id'=>$product->id,'cantidad'=>1,'costo'=>5]]])->assertStatus(422);
    }
    public function test_compra_calcula_unidad_caja_paquete_y_personalizada(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Presentaciones compra','estado'=>true]); $product=Producto::forceCreate(['empresa_id'=>$this->empresa->id,'categoria_id'=>$category->id,'codigo'=>'P-PRES','nombre'=>'Producto presentaciones','unidad_medida'=>'unidad','costo_promedio'=>0,'precio_venta'=>20,'stock_actual'=>0,'estado'=>true]); $supplier=Proveedor::forceCreate(['empresa_id'=>$this->empresa->id,'nombre_comercial'=>'Proveedor presentaciones','telefono'=>'99999999','estado'=>true]);
        $box=PresentacionProducto::forceCreate(['producto_id'=>$product->id,'nombre'=>'Caja','unidades_equivalentes'=>12,'precio_venta'=>200,'estado'=>true]); $pack=PresentacionProducto::forceCreate(['producto_id'=>$product->id,'nombre'=>'Paquete','unidades_equivalentes'=>6,'precio_venta'=>90,'estado'=>true]); $custom=PresentacionProducto::forceCreate(['producto_id'=>$product->id,'nombre'=>'Bolsa familiar','unidades_equivalentes'=>3,'precio_venta'=>40,'estado'=>true]);
        $this->actingAs($this->admin)->postJson('/api/inventario/compras',['proveedor_id'=>$supplier->id,'fecha'=>'2026-12-11 10:00:00','metodo_pago'=>'efectivo','detalles'=>[['producto_id'=>$product->id,'cantidad'=>5,'costo'=>4],['producto_id'=>$product->id,'presentacion_id'=>$box->id,'cantidad'=>2,'costo'=>120],['producto_id'=>$product->id,'presentacion_id'=>$pack->id,'cantidad'=>3,'costo'=>50],['producto_id'=>$product->id,'presentacion_id'=>$custom->id,'cantidad'=>4,'costo'=>10]]])->assertCreated();
        $this->assertDatabaseHas('productos',['id'=>$product->id,'stock_actual'=>59,'costo_promedio'=>'7.6271']); $this->assertDatabaseHas('detalle_compras',['producto_id'=>$product->id,'presentacion_id'=>$box->id,'cantidad_base'=>24,'costo_unitario'=>'10.0000']); $this->assertDatabaseHas('detalle_compras',['producto_id'=>$product->id,'presentacion_id'=>$pack->id,'cantidad_base'=>18,'costo_unitario'=>'8.3333']); $this->assertDatabaseHas('detalle_compras',['producto_id'=>$product->id,'presentacion_id'=>$custom->id,'cantidad_base'=>12,'costo_unitario'=>'3.3333']);
    }
    public function test_ajuste_no_permite_stock_negativo(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Abarrotes','estado'=>true]); $product=Producto::forceCreate(['empresa_id'=>$this->empresa->id,'categoria_id'=>$category->id,'codigo'=>'P-3','nombre'=>'Producto Tres','unidad_medida'=>'unidad','precio_venta'=>10,'stock_actual'=>2,'estado'=>true]);
        $this->actingAs($this->admin)->postJson('/api/inventario/productos/'.$product->id.'/ajuste',['tipo_movimiento'=>'ajuste_salida','cantidad'=>3,'motivo'=>'Conteo'])->assertStatus(422); $this->assertDatabaseHas('productos',['id'=>$product->id,'stock_actual'=>2]);
    }
    public function test_unidad_personalizada_se_guarda_sin_usar_otro(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Medidas','estado'=>true]);
        $this->actingAs($this->admin)->postJson('/api/inventario/productos',['categoria_id'=>$category->id,'codigo'=>'P-4','nombre'=>'Cable','unidad_medida'=>'Otro','unidad_otro'=>'Centímetro','precio_venta'=>2])->assertCreated();
        $this->assertDatabaseHas('productos',['codigo'=>'P-4','unidad_medida'=>'Centímetro']);
    }
    public function test_categorias_tienen_crud_api_y_aislamiento(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Original','estado'=>true]);
        $this->actingAs($this->admin)->getJson('/api/inventario/categorias/'.$category->id)->assertOk();
        $this->actingAs($this->admin)->putJson('/api/inventario/categorias/'.$category->id,['nombre'=>'Actualizada'])->assertOk();
        $this->actingAs($this->admin)->patchJson('/api/inventario/categorias/'.$category->id.'/estado',['estado'=>false])->assertOk();
        $this->assertDatabaseHas('categorias',['id'=>$category->id,'nombre'=>'Actualizada','estado'=>0]);
    }
    public function test_producto_tiene_consulta_individual_api_aislada(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Consulta','estado'=>true]); $product=Producto::forceCreate(['empresa_id'=>$this->empresa->id,'categoria_id'=>$category->id,'codigo'=>'SHOW-1','nombre'=>'Producto consultable','unidad_medida'=>'Unidad','precio_venta'=>10,'stock_actual'=>0,'estado'=>true]);
        $this->actingAs($this->admin,'sanctum')->getJson('/api/inventario/productos/'.$product->id)->assertOk()->assertJsonPath('nombre','Producto consultable');
    }
    public function test_modal_web_puede_crear_categoria_sin_descripcion(): void
    {
        $response=$this->actingAs($this->admin)->postJson(route('inventario.categorias.store'),['nombre'=>'Sin descripción']);
        $response->assertCreated()->assertJsonPath('nombre','Sin descripción');
    }
    public function test_formulario_web_guarda_producto(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Web','estado'=>true]);
        $response=$this->actingAs($this->admin)->post(route('inventario.productos.store'),['categoria_id'=>$category->id,'codigo'=>'WEB-1','nombre'=>'Producto web','unidad_medida'=>'Unidad','precio_venta'=>'15.00','stock_minimo'=>'0']);
        $response->assertRedirect(route('inventario.productos')); $this->assertDatabaseHas('productos',['codigo'=>'WEB-1','nombre'=>'Producto web']);
    }
    public function test_producto_guarda_presentaciones_opcionales_en_la_misma_operacion(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Presentaciones','estado'=>true]);
        $response=$this->actingAs($this->admin)->postJson('/api/inventario/productos',['categoria_id'=>$category->id,'codigo'=>'P-5','nombre'=>'Gomitas','unidad_medida'=>'Unidad','precio_venta'=>10,'presentaciones_habilitadas'=>1,'presentaciones'=>[['tipo'=>'Caja','unidades_equivalentes'=>24,'precio_venta'=>200],['tipo'=>'Otro','nombre_otro'=>'Bolsa familiar','unidades_equivalentes'=>6,'precio_venta'=>55]]]);
        $response->assertCreated(); $this->assertDatabaseHas('presentaciones_productos',['nombre'=>'Caja','unidades_equivalentes'=>24]); $this->assertDatabaseHas('presentaciones_productos',['nombre'=>'Bolsa familiar','unidades_equivalentes'=>6]);
    }
    public function test_rutas_estaticas_de_creacion_no_se_confunden_con_ids(): void
    {
        $this->actingAs($this->admin)->get(route('inventario.compras.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('inventario.productos.create'))->assertOk();
        $this->actingAs($this->admin)->get(route('inventario.categorias.trash'))->assertOk();
    }
    public function test_compra_y_ajuste_admiten_libras_con_tres_decimales(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Pesables','estado'=>true]); $product=Producto::forceCreate(['empresa_id'=>$this->empresa->id,'categoria_id'=>$category->id,'codigo'=>'LIB-1','nombre'=>'Gomitas por libra','unidad_medida'=>'Libra','costo_promedio'=>0,'precio_venta'=>20,'stock_actual'=>0,'estado'=>true]); $supplier=Proveedor::forceCreate(['empresa_id'=>$this->empresa->id,'nombre_comercial'=>'Proveedor pesables','telefono'=>'99999999','estado'=>true]);
        $this->actingAs($this->admin)->postJson('/api/inventario/compras',['proveedor_id'=>$supplier->id,'fecha'=>'2026-12-11','metodo_pago'=>'efectivo','detalles'=>[['producto_id'=>$product->id,'cantidad'=>'100.500','costo'=>20]]])->assertCreated(); $this->actingAs($this->admin)->postJson('/api/inventario/productos/'.$product->id.'/ajuste',['tipo_movimiento'=>'ajuste_salida','cantidad'=>'2.250','motivo'=>'Venta fraccionaria'])->assertCreated();
        $this->assertDatabaseHas('productos',['id'=>$product->id,'stock_actual'=>'98.250']);
    }
    public function test_equivalencia_decimal_convierte_presentaciones_a_unidad_base(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Medias libras','estado'=>true]); $product=Producto::forceCreate(['empresa_id'=>$this->empresa->id,'categoria_id'=>$category->id,'codigo'=>'LIB-2','nombre'=>'Harina','unidad_medida'=>'Libra','costo_promedio'=>0,'precio_venta'=>20,'stock_actual'=>0,'estado'=>true]); $presentation=PresentacionProducto::forceCreate(['producto_id'=>$product->id,'nombre'=>'Media libra','unidades_equivalentes'=>'0.500','precio_venta'=>10,'estado'=>true]); $supplier=Proveedor::forceCreate(['empresa_id'=>$this->empresa->id,'nombre_comercial'=>'Proveedor harina','telefono'=>'99999999','estado'=>true]);
        $this->actingAs($this->admin)->postJson('/api/inventario/compras',['proveedor_id'=>$supplier->id,'fecha'=>'2026-12-11','metodo_pago'=>'efectivo','detalles'=>[['producto_id'=>$product->id,'presentacion_id'=>$presentation->id,'cantidad'=>10,'costo'=>5]]])->assertCreated(); $this->assertDatabaseHas('productos',['id'=>$product->id,'stock_actual'=>'5.000']);
    }
    public function test_rechaza_decimales_en_unidad_y_presentaciones_cerradas(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Enteros','estado'=>true]); $product=Producto::forceCreate(['empresa_id'=>$this->empresa->id,'categoria_id'=>$category->id,'codigo'=>'ENT-1','nombre'=>'Chocolates','unidad_medida'=>'Unidad','costo_promedio'=>0,'precio_venta'=>2,'stock_actual'=>0,'estado'=>true]); $box=PresentacionProducto::forceCreate(['producto_id'=>$product->id,'nombre'=>'Caja','unidades_equivalentes'=>24,'precio_venta'=>40,'estado'=>true]); $supplier=Proveedor::forceCreate(['empresa_id'=>$this->empresa->id,'nombre_comercial'=>'Proveedor enteros','telefono'=>'99999999','estado'=>true]);
        $payload=['proveedor_id'=>$supplier->id,'fecha'=>'2026-12-11','metodo_pago'=>'efectivo']; $this->actingAs($this->admin)->postJson('/api/inventario/compras',$payload+['detalles'=>[['producto_id'=>$product->id,'cantidad'=>'2.5','costo'=>1]]])->assertStatus(422); $this->actingAs($this->admin)->postJson('/api/inventario/compras',$payload+['detalles'=>[['producto_id'=>$product->id,'presentacion_id'=>$box->id,'cantidad'=>'2.5','costo'=>20]]])->assertStatus(422);
    }
    public function test_costo_promedio_ponderado_con_cantidades_fraccionarias(): void
    {
        $category=Categoria::forceCreate(['empresa_id'=>$this->empresa->id,'nombre'=>'Costo fraccionario','estado'=>true]); $product=Producto::forceCreate(['empresa_id'=>$this->empresa->id,'categoria_id'=>$category->id,'codigo'=>'LIB-3','nombre'=>'Azúcar','unidad_medida'=>'Libra','costo_promedio'=>0,'precio_venta'=>30,'stock_actual'=>0,'estado'=>true]); $supplier=Proveedor::forceCreate(['empresa_id'=>$this->empresa->id,'nombre_comercial'=>'Proveedor azúcar','telefono'=>'99999999','estado'=>true]); $payload=['proveedor_id'=>$supplier->id,'fecha'=>'2026-12-11','metodo_pago'=>'efectivo'];
        $this->actingAs($this->admin)->postJson('/api/inventario/compras',$payload+['detalles'=>[['producto_id'=>$product->id,'cantidad'=>'10.500','costo'=>20]]])->assertCreated(); $this->actingAs($this->admin)->postJson('/api/inventario/compras',$payload+['detalles'=>[['producto_id'=>$product->id,'cantidad'=>'5.250','costo'=>32]]])->assertCreated(); $this->assertDatabaseHas('productos',['id'=>$product->id,'stock_actual'=>'15.750','costo_promedio'=>'24.0000']);
    }
}
