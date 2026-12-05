# Cotejo del DDL con las migraciones

**Fecha:** 24 de noviembre de 2026  
**DDL revisado:** `documentacion/revision_bd_2026-11-19/Delicias_Dulces_solo_estructura.sql`  
**Migraciones revisadas:** `database/migrations/`  
**Alcance:** revisión estática de la estructura final declarada. No se ejecutaron migraciones ni se modificó la base de datos.

## Resultado

El DDL contiene 22 tablas: 13 del sistema y 9 de soporte. Las migraciones describen las tablas de negocio y sus cambios posteriores que aparecen en el DDL: clientes, categorías, productos, insumos, pedidos, detalles, pagos, receta (`insumo_producto`), movimientos, lotes, relación lote-movimiento y reservas. También se identifican los cambios de perfil/usuario, imagen de producto, fechas de producción, reservas y bloqueo de sesiones.

Las estructuras finales de las tablas revisadas son coherentes en sus columnas y relaciones principales con las migraciones: por ejemplo, `productos.imagen`, `pedidos.insumos_reservados_at`, `pedidos.produccion_iniciada_at`, `pedidos.fecha_preparacion`, `movimientos_insumo.movimiento_origen_id`, las tablas de lotes y reservas, y `users.username` aparecen tanto en el DDL como en las migraciones que las incorporan. Las reglas `RESTRICT` explícitas en Laravel pueden aparecer sin cláusula `ON DELETE` en `SHOW CREATE TABLE`, porque `RESTRICT` es el comportamiento predeterminado de MySQL.

## Revisión de definiciones repetidas

La migración `2026_08_25_024950_create_detalle_pedidos_table.php` crea `insumo_producto` y `detalles_pedidos`. Posteriormente, `2026_08_27_000038_create_producto_insumo_table.php` vuelve a declarar únicamente `insumo_producto`, dentro de una condición `if (! Schema::hasTable('insumo_producto'))`.

En una instalación donde la primera migración ya creó esa tabla, la condición evita recrearla. La segunda migración no vuelve a crear `detalles_pedidos`. Por ello, esta definición repetida, tal como está protegida en el código revisado, no demuestra un bloqueo de la secuencia limpia y no debe describirse como una duplicación fatal. Aun así, este cotejo es estático: no se ejecutó la secuencia completa para verificarla.
## Límites del cotejo

El DDL es solo estructura; no permite comprobar las transformaciones de datos de migraciones como la normalización de cargos, la asignación de nombres de usuario, la renumeración de pedidos, la creación de lotes iniciales a partir del stock ni los registros iniciales de `admin_session_lock`. Tampoco acredita qué migraciones aparecen aplicadas en la tabla `migrations` de la base exportada.

## Conclusión para la observación 4

**Estado recomendado: cotejado documentalmente.** El diseño físico está contrastado con el DDL exportado y las definiciones de las 28 migraciones revisadas; el cotejo no encontró una discrepancia estructural que impida reflejar el modelo en el documento. Se observó una declaración repetida y protegida de `insumo_producto`, descrita arriba. No se ejecutaron las migraciones ni se verificó el historial de la tabla `migrations` en MySQL, por lo que no se certifica la reproducción de la instalación ni el estado operativo de la base.