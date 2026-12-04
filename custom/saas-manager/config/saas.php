<?php

return [
    'central_domains' => array_filter(array_map('trim', explode(',', env('SAAS_CENTRAL_DOMAINS', '127.0.0.1,localhost,erp.versa.pp.ua')))),
    'base_domain' => env('SAAS_BASE_DOMAIN', 'versa.pp.ua'),
    'central_connection' => 'central',
    'db_prefix' => env('SAAS_DB_PREFIX', 'aureus_tenant_'),
    'templates' => [
        'blank' => [
            'label' => 'Empresa en Blanco (Estándar)',
            'description' => 'Instalación limpia de Aureus ERP con migraciones base y usuario administrador.',
            'db_template' => null,
        ],
        'jewelry_watches' => [
            'label' => 'Joyería & Relojería',
            'description' => 'Configurado con atributos de quilates, metales, números de serie, garantías y POS.',
            'db_template' => env('SAAS_TPL_JEWELRY', 'aureus_tpl_jewelry'),
        ],
        'appliances' => [
            'label' => 'Electrodomésticos & Hogar',
            'description' => 'Configurado con tracking de seriales (SN), voltajes, garantías y órdenes de servicio.',
            'db_template' => env('SAAS_TPL_APPLIANCES', 'aureus_tpl_appliances'),
        ],
        'toys_retail' => [
            'label' => 'Juguetería, Regalos & Bazar',
            'description' => 'Configurado con variantes de modelos/colores, edades recomendadas, etiquetas y POS rápido.',
            'db_template' => env('SAAS_TPL_TOYS', 'aureus_tpl_toys'),
        ],
    ],
];
