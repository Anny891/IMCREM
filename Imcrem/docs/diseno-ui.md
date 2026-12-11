# Sistema visual IMCREM

IMCREM utiliza una interfaz SaaS clara, sobria y orientada a tareas. El fondo general es `#F8FAFC`, el azul de marca `#1E3A8A`, el azul de acción `#2563EB`, el azul suave `#EFF6FF`, el texto `#0F172A` y el texto secundario `#64748B`.

## Convenciones

- Usar Inter o una alternativa de sistema moderna, con pesos 400, 500 y 600.
- Reservar 600 para títulos y acciones; evitar negritas decorativas.
- Mantener controles entre 44 y 48 px, radios de 8 a 10 px y tarjetas de 16 px.
- Usar sombras suaves para jerarquía, no para decorar.
- Verde, amarillo y rojo representan estados funcionales.
- Los formularios deben usar una cuadrícula de dos columnas en escritorio y una columna en móvil.
- Los selectores con catálogo deben reutilizar `x-form.search-select`; su búsqueda vive dentro del panel desplegable.
- Los botones deben comunicar una acción concreta y tener estados hover, focus, disabled y loading.

## Componentes

Los componentes Blade reutilizables están en `resources/views/components`: layout, breadcrumbs, tarjetas de indicadores, badges, estados vacíos, campos de formulario, teléfonos y selectores con búsqueda. Los estilos compartidos se centralizan en `public/css/imcrem.css`; el comportamiento específico del formulario de empresas está en `public/js/empresa-form.js`.

## Refinamiento de Módulos y Bitácora

- Módulos usa tarjetas para el resumen y pestañas para separar información general, permisos y empresas asignadas.
- Los permisos se presentan en modo consulta con búsqueda, filtro de acceso predeterminado y estados semánticos; los códigos internos no aparecen en la vista principal.
- Bitácora usa un historial cronológico agrupado por fecha: verde para altas/restauraciones, azul para actualizaciones, amarillo para seguridad y rojo para desactivaciones/eliminaciones.
- Los filtros de catálogos reutilizan `x-form.search-select` y las consultas conservan la paginación del servidor.

## Panel empresarial

- El layout autenticado conserva la marca IMCREM y agrega identidad de la empresa mediante logotipo o iniciales.
- La navegación empresarial se calcula desde módulos asignados y `PermisoService`; las capacidades no implementadas se muestran como próximas únicamente si el usuario está autorizado.
- Los dashboards no presentan cifras ficticias: solo muestran conteos de entidades disponibles y autorizadas.
- La configuración empresarial reutiliza los selectores de departamentos, municipios y rubros, y el selector de período permanece deshabilitado hasta conectarse a indicadores reales.

## Responsive

La interfaz debe probarse en 1920, 1440, 1366, 1024, 768 y 390 px. En 1366 × 768 se prioriza reducir el espacio vertical del encabezado y del stepper sin ocultar información.
