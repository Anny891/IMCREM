<?php
namespace App\Queries;
use App\Models\{Cliente,User};
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
class ClienteQuery
{
    public function index(User $user,array $filters=[]): LengthAwarePaginator { return Cliente::where('empresa_id',$user->empresa_id)->when($filters['q']??null,fn($q,$v)=>$q->where(fn($w)=>$w->where('nombre','like',"%$v%")->orWhere('dni','like',"%$v%")->orWhere('rtn','like',"%$v%")->orWhere('telefono','like',"%$v%")))->when(isset($filters['clasificacion'])&&$filters['clasificacion']!=='',fn($q)=>$q->where('clasificacion',$filters['clasificacion']))->when(isset($filters['estado'])&&$filters['estado']!=='',fn($q)=>$q->where('estado',(bool)$filters['estado']))->latest('id')->paginate(10)->withQueryString(); }
    public function trash(User $user): LengthAwarePaginator { return Cliente::onlyTrashed()->where('empresa_id',$user->empresa_id)->latest('deleted_at')->paginate(10)->withQueryString(); }
    public function indicators(User $user): array { $base=Cliente::where('empresa_id',$user->empresa_id); return ['total'=>(clone $base)->count(),'activos'=>(clone $base)->where('estado',true)->count(),'frecuentes'=>(clone $base)->where('clasificacion','frecuente')->count(),'exclusivos'=>(clone $base)->where('clasificacion','exclusivo')->count()]; }
}
