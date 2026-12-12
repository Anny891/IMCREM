@php($catalog=[])
@foreach($products as $product)
    @php($presentations=[])
    @foreach($product->presentaciones as $presentation)
        @php($presentations[]=['id'=>$presentation->id,'nombre'=>$presentation->nombre,'precio'=>(float)$presentation->precio_venta,'equivalencia'=>(float)$presentation->unidades_equivalentes])
    @endforeach
    @php($catalog[]=['id'=>$product->id,'nombre'=>$product->nombre,'codigo'=>$product->codigo,'marca'=>$product->marca,'categoria_id'=>$product->categoria_id,'precio'=>(float)$product->precio_venta,'stock'=>(float)$product->stock_actual,'unidad'=>$product->unidad_medida,'decimales'=>\App\Support\InventarioCantidad::permiteDecimales($product->unidad_medida),'presentaciones'=>$presentations])
@endforeach
@php($existing=[])
@if(isset($quote))
    @foreach($quote->detalles as $detail)
        @php($existing[]=['producto_id'=>$detail->producto_id,'presentacion_id'=>$detail->presentacion_id,'cantidad'=>(float)$detail->cantidad,'descuento'=>(float)$detail->descuento])
    @endforeach
@endif
<script type="application/json" data-quote-catalog>@json($catalog)</script><script type="application/json" data-quote-existing>@json($existing)</script><script src="{{ asset('js/cotizaciones-form.js') }}" defer></script>
