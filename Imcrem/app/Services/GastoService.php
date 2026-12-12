<?php
namespace App\Services;
use App\Models\{Bitacora,Gasto,User};
use Illuminate\Support\Facades\DB;
use LogicException;
class GastoService
{
 public function crear(array $d,User $a):Gasto{return DB::transaction(function()use($d,$a){$g=new Gasto;$g->forceFill(['empresa_id'=>$a->empresa_id,'user_id'=>$a->id,'concepto'=>$d['concepto'],'monto'=>$d['monto'],'fecha'=>$d['fecha'],'metodo_pago'=>$d['metodo_pago'],'estado'=>'confirmado','created_by'=>$a->id])->save();$this->audit($a,$g,'crear','Gasto registrado.');return $g;});}
 public function anular(Gasto $g,string $reason,User $a):Gasto{$g=Gasto::where('empresa_id',$a->empresa_id)->findOrFail($g->id);if($g->estado==='anulado')throw new LogicException('El gasto ya está anulado.');$g->forceFill(['estado'=>'anulado','motivo_anulacion'=>$reason,'anulado_por'=>$a->id,'fecha_anulacion'=>now(),'updated_by'=>$a->id])->save();$this->audit($a,$g,'anular','Gasto anulado.');return $g;}
 private function audit(User $a,Gasto $g,string $action,string $text):void{(new Bitacora)->forceFill(['empresa_id'=>$a->empresa_id,'user_id'=>$a->id,'modulo'=>'gestion_financiera','accion'=>$action,'entidad'=>'Gasto','registro_id'=>$g->id,'descripcion'=>$text])->save();}
}
