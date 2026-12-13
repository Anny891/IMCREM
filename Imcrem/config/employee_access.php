<?php

return [
    'profiles' => [
        'vendedor_cajero' => [
            'cargo' => 'Vendedor/Cajero', 'label' => 'Vendedor/Cajero', 'icon' => 'cash',
            'description' => 'Ventas, clientes, cotizaciones y cobros.',
            'permissions' => ['compras_inventario.consultar_productos_existencias', 'ventas_caja_cotizaciones.consultar_ventas', 'ventas_caja_cotizaciones.registrar_ventas', 'ventas_caja_cotizaciones.imprimir_comprobantes', 'gestion_comercial.consultar_clientes', 'gestion_comercial.registrar_clientes', 'ventas_caja_cotizaciones.consultar_cotizaciones', 'ventas_caja_cotizaciones.crear_cotizaciones', 'ventas_caja_cotizaciones.editar_cotizaciones', 'ventas_caja_cotizaciones.convertir_cotizaciones_ventas', 'ventas_caja_cotizaciones.consultar_caja', 'ventas_caja_cotizaciones.abrir_caja', 'ventas_caja_cotizaciones.cerrar_caja', 'ventas_caja_cotizaciones.registrar_movimientos_caja'],
        ],
        'encargado_inventario' => [
            'cargo' => 'Encargado de inventario', 'label' => 'Encargado de inventario', 'icon' => 'inventory',
            'description' => 'Productos, existencias, categorías y movimientos.',
            'permissions' => ['compras_inventario.consultar_productos_existencias', 'compras_inventario.registrar_productos', 'compras_inventario.editar_productos', 'compras_inventario.gestionar_categorias', 'compras_inventario.gestionar_presentaciones', 'compras_inventario.consultar_movimientos_inventario'],
        ],
        'encargado_compras' => [
            'cargo' => 'Encargado de compras', 'label' => 'Encargado de compras', 'icon' => 'shopping',
            'description' => 'Compras, proveedores y consulta de existencias.',
            'permissions' => ['compras_inventario.consultar_productos_existencias', 'compras_inventario.gestionar_proveedores', 'compras_inventario.consultar_compras', 'compras_inventario.registrar_compras'],
        ],
        'contador' => [
            'cargo' => 'Contador', 'label' => 'Contador', 'icon' => 'analysis',
            'description' => 'Consulta financiera y seguimiento administrativo.',
            'permissions' => ['ventas_caja_cotizaciones.consultar_ventas', 'ventas_caja_cotizaciones.consultar_cotizaciones', 'gestion_comercial.consultar_clientes', 'compras_inventario.consultar_compras', 'gestion_financiera.consultar_gastos', 'gestion_financiera.consultar_ganancias', 'gestion_financiera.consultar_reportes_financieros', 'inteligencia_empresarial.consultar_indicadores_empresariales', 'administracion_nominas.consultar', 'administracion_nominas.consultar_nominas'],
        ],
        'otro' => [
            'cargo' => 'Otro', 'label' => 'Otro', 'icon' => 'settings',
            'description' => 'Configura los permisos manualmente.', 'permissions' => [],
        ],
        'personalizado' => [
            'label' => 'Configuración manual', 'icon' => 'settings',
            'description' => 'Permisos definidos individualmente.', 'permissions' => [],
        ],
    ],
];
