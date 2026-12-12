<link rel="stylesheet" href="{{ asset('css/product-form.css') }}?v=1">
@csrf
@php($unitOptions=['Unidad','Pieza','Par','Libra','Kilogramo','Gramo','Litro','Mililitro','Metro','Centímetro','Otro'])
@php($storedUnit=old('unidad_medida',$producto->unidad_medida ?? 'Unidad'))
@php($storedUnit=$storedUnit==='Centimetro'?'Centímetro':$storedUnit)
@php($customUnit=!in_array($storedUnit,$unitOptions,true))
<div class="product-form" data-inventory-form>
    <section class="product-form__section">
        <div class="product-form__section-head"><span class="product-form__step">01</span><div><span class="eyebrow">Información principal</span><h3>Identifica tu producto</h3><p>Define los datos que usarás para encontrarlo y venderlo.</p></div></div>
        <div class="form-grid product-form__fields">
            <div class="form-field form-field--with-action"><x-form.search-select name="categoria_id" label="Categoría" :options="$categorias->map(fn($c)=>['value'=>$c->id,'label'=>$c->nombre])->all()" :value="old('categoria_id',$producto->categoria_id ?? '')" required /><button type="button" class="button button--link button--small" data-category-modal-open><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14" /></svg>Nueva categoría</button></div>
            <x-form.field name="nombre" label="Nombre del producto" :value="old('nombre',$producto->nombre ?? '')" required />
            <x-form.field name="codigo" label="Código interno" :value="old('codigo',$producto->codigo ?? '')" required />
            <x-form.field name="codigo_barras" label="Código de barras" :value="old('codigo_barras',$producto->codigo_barras ?? '')" />
            <x-form.field name="marca" label="Marca" :value="old('marca',$producto->marca ?? '')" />
            <div class="product-form__unit-field"><x-form.search-select name="unidad_medida" label="Unidad base" :options="collect($unitOptions)->map(fn($u)=>['value'=>$u,'label'=>$u])->all()" :value="$customUnit ? 'Otro' : $storedUnit" required /><small class="field-hint">La unidad en la que se controlan las existencias.</small></div>
            <label class="form-field" data-unit-custom @if(!$customUnit && old('unidad_medida') !== 'Otro') hidden @endif><span>Unidad personalizada <b class="required-mark">*</b></span><input name="unidad_otro" value="{{ old('unidad_otro',$customUnit ? $storedUnit : '') }}" maxlength="30" @if(!$customUnit && old('unidad_medida') !== 'Otro') disabled @endif></label>
        </div>
    </section>
    <section class="product-form__section">
        <div class="product-form__section-head"><span class="product-form__step">02</span><div><span class="eyebrow">Información comercial</span><h3>Precio y detalles</h3><p>Completa la información que verá tu equipo al operar.</p></div></div>
        <div class="form-grid product-form__fields">
            <x-form.field name="precio_venta" label="Precio de venta" type="number" step="0.01" :value="old('precio_venta',$producto->precio_venta ?? '')" required />
            <x-form.field name="stock_minimo" label="Stock mínimo" type="number" min="0" step="0.001" :value="old('stock_minimo',$producto->stock_minimo ?? 0)" hint="Recibe una alerta cuando las existencias lleguen a este límite." data-quantity-field="stock" />
            @if($producto?->exists)
                <label class="form-field stock-readonly"><span>Existencias actuales <small>(consulta)</small></span><input type="text" value="{{ $producto->stock_actual ?? 0 }} {{ $producto->unidad_medida ?? 'Unidad' }}" readonly aria-readonly="true"><small class="field-hint">Actualiza el stock desde Compras o Ajustes de inventario.</small></label>
            @else
                <div class="product-form__stock-note"><span class="product-form__note-icon">↗</span><div><strong>Las existencias se agregan después</strong><small>Registra el stock real desde Compras o Ajustes de inventario.</small></div></div>
            @endif
            <div class="form-field form-field--full"><label for="descripcion">Descripción <small>(opcional)</small></label><textarea id="descripcion" name="descripcion" placeholder="Describe brevemente el producto, su contenido o presentación…">{{ old('descripcion',$producto->descripcion ?? '') }}</textarea></div>
            <div class="form-field product-form__image-field"><label for="imagen">Imagen <small>(opcional)</small></label><input id="imagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp"><small class="field-hint">JPG, PNG o WebP · máximo 2 MB.</small></div>
        </div>
    </section>
</div>
<div class="modal" hidden data-category-modal><div class="modal__backdrop" data-category-modal-close></div><section class="modal__dialog" role="dialog" aria-modal="true" aria-labelledby="category-modal-title"><button type="button" class="modal__close" data-category-modal-close aria-label="Cerrar">×</button><h3 id="category-modal-title">Nueva categoría</h3><p>La categoría se agregará al selector sin perder los datos del producto.</p><div data-category-form><label class="form-field"><span>Nombre <b class="required-mark">*</b></span><input name="category_nombre" maxlength="100"></label><label class="form-field"><span>Descripción</span><textarea name="category_descripcion" maxlength="500"></textarea></label><div class="wizard-actions"><button type="button" class="button button--ghost" data-category-modal-close>Cancelar</button><button type="button" class="button button--primary" data-category-save>Guardar categoría</button></div><p class="field-error" hidden data-category-error></p></div></section></div>
