# Llevar los cambios de base de datos a producción

Todo se aplica con `php artisan migrate`: estructura, permisos, roles y menús. No hay que ejecutar seeders ni SQL aparte.

## Pasos

1. **Ensayar en una copia** de la base de producción, con estos mismos pasos.
2. Avisar a los usuarios y poner la app en mantenimiento: `php artisan down`
3. **Hacer un respaldo completo de la base** y comprobar que se puede restaurar.
4. Actualizar el código del back y ejecutar:

```
composer dump-autoload
php artisan config:clear
php artisan base:revisar
```

5. Leer el resultado de `base:revisar`. Solo consulta, no cambia nada. Si dice "IMPIDE MIGRAR", hay que detenerse.
6. Aplicar y volver a abrir:

```
php artisan migrate --force
php artisan base:revisar
php artisan up
```

7. Actualizar el front.
8. Dar el rol "Aprobador de tarifas" y aprobar las tarifas. **Hasta entonces no se puede liquidar.**

## Protecciones

- La primera migración compara la base con `database/esquema_original.json`. Si falta algo necesario, se detiene antes de cambiar nada.
- Si se corta a la mitad, se ejecuta `php artisan migrate --force` otra vez y continúa donde iba.
- Antes de cambiar los permisos, los guarda en la tabla `permission_backups`.
- Al devolverse, se detiene si se perderían datos ya registrados en las columnas o tablas nuevas.

## Devolverse

- **Sin uso todavía:** `php artisan migrate:rollback --step=8 --force` deja la base como estaba. Luego se devuelve el código.
- **Con datos nuevos:** restaurar el respaldo completo. Se pierde lo registrado después de ese respaldo.

## Nunca en producción

`migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe` y `db:seed` sin `--class`. Los cuatro primeros borran la base y el último intenta crear otra vez los usuarios y permisos iniciales.
