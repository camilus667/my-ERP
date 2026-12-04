# Directorio de Personalizaciones y Módulos Propios (plugins/custom)

Este directorio está diseñado para albergar todas las **adiciones, personalizaciones y nuevos módulos** de tu empresa sin alterar ni una sola línea del núcleo de Aureus ERP.

---

## 🛡️ Principio de Aislamiento del Núcleo

1. **El Core de Aureus ERP permanece virgen e inalterado**:
   - Todo el código base de Aureus ERP (`app/`, `config/`, `plugins/webkul/`, etc.) se mantiene exactamente como viene del repositorio oficial.
   - La carpeta `plugins/custom/` está excluida del control de versiones del core (vía `.git/info/exclude`), por lo que nunca causará conflictos con Git.

2. **Actualizaciones seguras (`git pull`)**:
   - Puedes actualizar el ERP en cualquier momento ejecutando:
     ```bash
     git pull origin master
     composer install
     php artisan migrate
     ```
   - Tus módulos en `plugins/custom/` seguirán funcionando intactos y sin interferencias.

---

## 🧩 Cómo crear un nuevo módulo / plugin personalizado

Aureus ERP utiliza `wikimedia/composer-merge-plugin` con el patrón `plugins/*/*/composer.json`. Cualquier carpeta con su propio `composer.json` dentro de `plugins/custom/<nombre-modulo>` es detectada y enlazada automáticamente.

### Estructura de ejemplo:

```
plugins/
└── custom/
    └── mi-modulo/
        ├── composer.json
        └── src/
            ├── MiModuloServiceProvider.php
            ├── Filament/
            │   ├── Resources/
            │   └── Pages/
            ├── Models/
            └── ...
```

### Ejemplo de `composer.json` para tu módulo:

```json
{
    "name": "custom/mi-modulo",
    "description": "Módulo personalizado para Aureus ERP",
    "autoload": {
        "psr-4": {
            "Custom\\MiModulo\\": "src/"
        }
    },
    "extra": {
        "laravel": {
            "providers": [
                "Custom\\MiModulo\\MiModuloServiceProvider"
            ]
        }
    }
}
```

Una vez creado el módulo, simplemente ejecuta:
```bash
composer dump-autoload
```
Y Laravel registrará automáticamente tus ServiceProviders, Rutas, Modelos, Paneles de Filament y Migraciones sin tocar el core.
