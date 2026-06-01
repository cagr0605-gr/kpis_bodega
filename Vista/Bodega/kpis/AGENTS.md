# Módulo KPIs - Bodega

## Propósito
Gestión de **cronogramas de inventario** para bodega. Permite crear cronogramas por año, asignarles ubicaciones físicas con fechas específicas, controlar su estado (activo/cerrado), y gestionar inventarios cíclicos por ubicación (consultar SAP, subir Excel con conteo físico, validar y guardar en BD).

---

## Estructura de archivos

### Vistas (Interfaz de usuario)
| Ruta | Archivo | Propósito |
|------|---------|-----------|
| `Vista/Bodega/kpis/cronogramas/` | `kpi_cronograma.php` | Pantalla principal: CRUD de cronogramas + asignación de ubicaciones |
| `Vista/Bodega/kpis/ubicaciones/` | `kpi_ubicaciones.php` | Catálogo de ubicaciones (crear, listar, editar estado) |
| `Vista/Bodega/kpis/inventario/` | `kpi_inventario.php` | Gestión de inventario cíclico por ubicación (consultar SAP, subir Excel, ver detalle) |

### Controladores (Backend AJAX)
| Ruta | Archivo | Propósito | Método | Respuesta |
|------|---------|-----------|--------|-----------|
| `Controlador/Bodega/kpis/cronogramas/` | `kpi_listarCronogramas.php` | Lista cronogramas (filtro por año) | POST | HTML |
| `Controlador/Bodega/kpis/cronogramas/` | `kpi_crearCronograma.php` | Crea nuevo cronograma | POST | JSON |
| `Controlador/Bodega/kpis/cronogramas/` | `kpi_editarCronograma.php` | Actualiza cronograma existente | POST | JSON |
| `Controlador/Bodega/kpis/cronogramas/` | `kpi_obtenerCronograma.php` | Obtiene datos de un cronograma por ID | POST | JSON |
| `Controlador/Bodega/kpis/cronogramas/` | `kpi_cambiarEstadoCronograma.php` | Activa o cierra un cronograma | POST | JSON |
| `Controlador/Bodega/kpis/cronogramas/ubicaciones/` | `kpi_listarAsignaciones.php` | Lista ubicaciones asignadas a un cronograma | POST | JSON |
| `Controlador/Bodega/kpis/cronogramas/ubicaciones/` | `kpi_guardarAsignacion.php` | Asigna/re-asigna ubicación a cronograma | POST | JSON |
| `Controlador/Bodega/kpis/cronogramas/ubicaciones/` | `kpi_eliminarAsignacion.php` | Elimina asignación ubicación-cronograma | POST | JSON |
| `Controlador/Bodega/kpis/ubicaciones/` | `kpi_listarUbicaciones.php` | Lista todas las ubicaciones del catálogo | POST | HTML |
| `Controlador/Bodega/kpis/ubicaciones/` | `kpi_crearUbicacion.php` | Crea nueva ubicación (con validación de duplicado) | POST | JSON |
| `Controlador/Bodega/kpis/ubicaciones/` | `kpi_editarUbicacion.php` | Actualiza nombre/estado de una ubicación | POST | JSON |
| `Controlador/Bodega/kpis/inventario/` | `kpi_subirInventario.php` | Procesa Excel: action=preview (vista previa) o action=save (guarda en BD) | POST | JSON |
| `Controlador/Bodega/kpis/inventario/` | `kpi_listarInventarios.php` | Lista inventarios subidos por ubicación | POST | HTML |
| `Controlador/Bodega/kpis/inventario/` | `kpi_verDetalle.php` | Obtiene el detalle (items) de un inventario | POST | JSON |

---

## Base de Datos

### Tabla: `bodega_kpis_cronogramas`
Almacena los cronogramas de inventario.

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INT (PK, auto_increment) | ID único del cronograma |
| `anio` | INT | Año del cronograma |
| `nombre` | VARCHAR | Nombre descriptivo |
| `fecha_inicio` | DATE | Fecha de inicio del cronograma |
| `fecha_fin` | DATE | Fecha de fin del cronograma |
| `estado` | CHAR(1) | 'A' = Activo, 'C' = Cerrado |
| `fecha_cierre` | DATETIME (nullable) | Cuándo se cerró |
| `usuario_crea` | VARCHAR | Quién lo creó (de cookie `loginv2`) |
| `usuario_cierra` | VARCHAR (nullable) | Quién lo cerró |
| `fecha_creacion` | DATETIME | Fecha de creación (NOW()) |

### Tabla: `bodega_kpis_ubicaciones`
Catálogo de ubicaciones físicas de bodega.

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INT (PK, auto_increment) | ID único |
| `nombre` | VARCHAR | Nombre de la ubicación (extraído de SAP B1, parte alfabética de `U_TRA_Ubicacion`) |
| `status` | VARCHAR/INT | '1' = Activo, '0' = Inactivo |

### Tabla: `bodega_kpis_cronogramas_ubicaciones`
Relación muchos-a-muchos entre cronogramas y ubicaciones.

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INT (PK, auto_increment) | ID único de la asignación |
| `id_cronograma` | INT (FK → `bodega_kpis_cronogramas.id`) | Cronograma asociado |
| `id_ubicacion` | INT (FK → `bodega_kpis_ubicaciones.id`) | Ubicación asociada |
| `fecha_inicio` | DATE | Fecha de inicio en esta ubicación |
| `fecha_fin` | DATE | Fecha de fin en esta ubicación |
| `estado` | CHAR(1) | 'A' = Activo (default), otro = Inactivo |

**Unique key:** (`id_cronograma`, `id_ubicacion`) — usado en el `ON DUPLICATE KEY UPDATE` de `kpi_guardarAsignacion.php`.

### Tabla: `bodega_kpis_inventario_cabecera`
Cabecera de cada subida de inventario cíclico por ubicación.

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INT (PK, auto_increment) | ID único del inventario |
| `id_cronograma` | INT (FK → `bodega_kpis_cronogramas.id`) | Cronograma asociado |
| `id_ubicacion` | INT (FK → `bodega_kpis_ubicaciones.id`) | Ubicación asociada |
| `nombre_ubicacion` | VARCHAR | Nombre de la ubicación (denormalizado para consultas rápidas) |
| `fecha_subida` | DATETIME | Fecha de subida (CURRENT_TIMESTAMP) |
| `usuario_subio` | VARCHAR | Quién subió el archivo (de cookie `loginv2`) |
| `total_items_excel` | INT | Cantidad de items del Excel subido |
| `estado` | VARCHAR | 'COMPLETADO' cuando pasa validación y se guarda |

### Tabla: `bodega_kpis_inventario_detalle`
Detalle (items) de cada inventario subido.

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `id` | INT (PK, auto_increment) | ID único |
| `id_inventario` | INT (FK → `bodega_kpis_inventario_cabecera.id`) | Cabecera asociada (ON DELETE CASCADE) |
| `item_code` | VARCHAR | Código del artículo |
| `item_name` | VARCHAR | Descripción del artículo |
| `grupo` | VARCHAR | Grupo del artículo |
| `ubicacion_sap` | VARCHAR | Ubicación en SAP |
| `whs_code` | VARCHAR | Código de almacén |
| `cantidad_sap` | DECIMAL(18,2) | Cantidad según SAP |
| `costo_promedio` | DECIMAL(18,4) | Costo promedio |
| `total` | DECIMAL(18,2) | Cantidad SAP × Costo Promedio |
| `fisico` | DECIMAL(18,2) nullable | Conteo físico (lo llena bodega en Excel) |
| `diferencia` | DECIMAL(18,2) nullable | FISICO - Cantidad SAP |
| `dif_dinero` | DECIMAL(18,2) nullable | Diferencia × Costo Promedio |

---

## Flujo de la aplicación

```
1. CATÁLOGO DE UBICACIONES (kpi_ubicaciones.php)
   ├── Crear: selecciona ubicación desde SAP → se guarda en bodega_kpis_ubicaciones
   └── Listar/Editar: cambia estado (Activo/Inactivo)

2. CRONOGRAMAS (kpi_cronograma.php)
   ├── Crear: nombre, año, fecha_inicio, fecha_fin → bodega_kpis_cronogramas
   ├── Editar: modifica datos del cronograma
   ├── Cambiar estado: Activo ↔ Cerrado (al cerrar guarda fecha y usuario)
   └── Gestionar Ubicaciones (modal):
       ├── Asignar ubicación al cronograma con fechas propias
       ├── Editar fechas inline
       ├── Eliminar asignación
       └── 📦 Botón "Inventario" → redirige a kpi_inventario.php

3. INVENTARIO CÍCLICO (kpi_inventario.php)
   ├── Cargar Excel: Sube archivo .xlsx → muestra vista previa con tabla y resumen
   │   ├── Total items, cantidad SAP, físico, diferencias y $ diferencias
   │   └── DataTable con todos los items
   ├── Guardar en BD: Botón que persiste los datos de la vista previa
   ├── Ver inventarios anteriores: listado de subidas guardadas
   └── Ver detalle: modal con tabla de items del inventario
```

### Origen de datos de ubicaciones (SAP B1)
El `<select>` en `kpi_ubicaciones.php` consulta `OITM` (íems) con `OITW` (inventario por almacén) en SAP HANA, filtrando:
- `WhsCode = 'A09'`
- `OnHand > 0`
- Extrae la parte alfabética del campo `U_TRA_Ubicacion` usando `LOCATE_REGEXPR` y `SUBSTRING`

---

## Conexiones a BD

- `$PDOconnection` — PDO, usado en la mayoría de controladores (incluye `parametros.php`)
- `$ObjConn->QueryAll()` — usado en `kpi_listarUbicaciones.php` (otro método de conexión vía ServiceLayer)
- `$ObjConn2->QueryAll()` — usado en la vista `kpi_ubicaciones.php`

---

## Issues conocidos (pendientes de arreglar)

1. **XSS** en `kpi_ubicaciones.php:142` — `echo $ubicacion->Ubicacion` sin `htmlspecialchars()`
2. **`swal.fire()` vs `Swal.fire()`** — error de casing en `kpi_ubicaciones.php:251` (SweetAlert2 usa `Swal` mayúscula)
3. **Variable global implícita** — `parametros` sin `let`/`const` en `kpi_ubicaciones.php:239`
4. **Código huérfano** — `eliminarArea()` apunta a `Controlador/ControlInterno/PlanesTrabajo/Parametros/EliminarArea.php` (fuera del módulo, probablemente heredado de otro módulo "Áreas")
5. **Form action muerto** — El `<form>` en `kpi_ubicaciones.php:109` tiene `action="...CrearArea.php"` que nunca se usa (el JS拦截a el submit)
6. **Inconsistencia de conexiones** — Tres formas distintas de conexión a BD (`$PDOconnection`, `$ObjConn`, `$ObjConn2`)
7. **JS todo inline** — No hay archivos JS externos; todo el JavaScript está embebido en los PHP
8. **Archivo Excel huérfano** — `ubicaciones/UBICACION A.xlsx` dentro de la carpeta de vistas
