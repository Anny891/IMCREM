<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Queries\BitacoraQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BitacoraController extends Controller
{
    public function index(Request $request, BitacoraQuery $query): View { return view('bitacora.index', ['bitacoras' => $query->listar($request->only(['q', 'user_id', 'modulo', 'accion', 'empresa_id', 'desde', 'hasta'])), 'usuarios' => $query->usuarios(), 'empresas' => $query->empresas(), 'filters' => $request->only(['q', 'user_id', 'modulo', 'accion', 'empresa_id', 'desde', 'hasta'])]); }
    public function show(int $bitacora): View { return view('bitacora.show', ['bitacora' => Bitacora::with(['usuario', 'empresa'])->whereIn('modulo', ['empresas', 'usuarios', 'modulos', 'configuracion'])->findOrFail($bitacora)]); }
}
