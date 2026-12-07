# Passport Signing Keys Runbook

## Fuente estable en producción
Laravel Passport lee las llaves en este orden:
1. Variables de entorno `PASSPORT_PRIVATE_KEY` y `PASSPORT_PUBLIC_KEY` (siempre ambas).
2. Archivos persistentes `storage/oauth-private.key` y `storage/oauth-public.key` (volumen `storage` compartido entre `app` y `worker`).

En `APP_ENV=production`, `entrypoint.sh` **no** genera llaves nuevas si faltan; ejecuta `php artisan passport:keys:validate` y aborta el arranque con un mensaje claro para evitar invalidar sesiones activas en silencio.

## Diagnóstico sin exponer llaves
Ejecutar el comando de validación (imprime el SHA-256 de la llave pública):

```sh
docker compose exec app php artisan passport:keys:validate
docker compose exec worker php artisan passport:keys:validate
```

También se puede verificar directamente con `openssl` dentro de `app` y `worker` que ambos comparten el mismo par:

```sh
openssl pkey -in storage/oauth-private.key -pubout -outform DER | sha256sum
openssl pkey -pubin -in storage/oauth-public.key -outform DER | sha256sum
```

Ambos hashes deben coincidir entre sí y entre `app` y `worker`.

## Rotación de llaves
- Rotar el par de llaves invalida todos los access y refresh tokens emitidos anteriormente; los clientes deberán autenticarse de nuevo.
- Actualizar el par completo (`PASSPORT_PRIVATE_KEY` + `PASSPORT_PUBLIC_KEY`, o los archivos en el volumen `storage`) y reiniciar tanto `app` como `worker`.
