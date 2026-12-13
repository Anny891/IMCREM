<?php
namespace App\Http\Controllers\Web;
use App\Http\Controllers\Controller;
use App\Models\Cotizacion;
use App\Services\CotizacionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\{RedirectResponse,Request};
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use LogicException;
class PublicCotizacionController extends Controller
{
 public function show(string $token): View {$q=$this->quote($token);return view('cotizaciones.public',compact('q'));}
 public function pdf(string $token){$q=$this->quote($token);return Pdf::loadView('cotizaciones.public-pdf',compact('q'))->setPaper('letter','portrait')->download($q->numero_cotizacion.'.pdf');}
 public function respond(Request $r,CotizacionService $s,string $token): RedirectResponse {$r->validate(['respuesta'=>'required|in:aceptada,rechazada']);try{$s->respond($token,$r->respuesta);return back()->with('status',$r->respuesta==='aceptada'?'Cotización aceptada.':'Cotización rechazada.');}catch(LogicException $e){return back()->withErrors(['form'=>$e->getMessage()]);}}
 private function quote(string $token): Cotizacion {$q=Cotizacion::where('token_publico',$token)->with(['detalles','empresa'])->firstOrFail();abort_if($q->estado==='pendiente'&&Carbon::now('America/Tegucigalpa')->toDateString()>$q->fecha_vencimiento->toDateString(),410,'La cotización ha vencido.');$q->setAttribute('public_whatsapp',$q->empresa->whatsapp);return $q;}
}
