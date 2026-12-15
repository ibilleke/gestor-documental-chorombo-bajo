# MANUAL TÉCNICO

Instalación en producción, actualización, respaldo y restauración del Gestor Documental Chorombo Bajo. Versión del 15-12-2026.

Está dirigido a quien administre el servidor. La instalación en un equipo de desarrollo se describe en el [README](../README.md).

**Estado.** El alojamiento todavía no está definido (PLAN, Fase 7). Lo que depende de él está marcado **[A definir]**. Los ejemplos suponen un servidor Linux con Nginx y acceso por terminal; la sección 9 detalla qué se ensayó y qué falta comprobar en el servidor real.

## 1. Componentes

| Componente | Ubicación | ¿Se respalda? |
|---|---|---|
| Código | Repositorio de GitHub; en los ejemplos, `/srv/gestor-documental` | No: se recupera del repositorio |
| Base de datos | MySQL, base `gestor_documental` | **Sí** |
| Archivos de los documentos | `storage/app/private/documentos` (privado, sin dirección web) | **Sí** |
| Configuración | `.env`, en la raíz del proyecto | **Sí, aparte** (sección 6) |
| Registro de errores | `storage/logs` | No |

La plataforma no usa colas, tareas programadas ni envío de correos. No se debe ejecutar `php artisan storage:link` para los documentos: se entregan solo a través de la plataforma, que verifica los permisos.

## 2. Requisitos del servidor

- PHP 8.5, la versión con que se desarrolla y prueba (Composer exige 8.3 o superior), con las extensiones que pide Laravel 13 (`ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `session`, `tokenizer` y `xml`), además de `pdo_mysql` y `zip`.
- En `php.ini`: `upload_max_filesize = 15M`, `post_max_size = 20M` y `expose_php = Off`. Con los valores por defecto se rechazan archivos válidos.
- MySQL 8.4 LTS, sin acceso desde Internet.
- Servidor web con HTTPS.
- Composer 2 y Git.
- Node.js LTS y pnpm, solo para compilar los estilos. Si el servidor no los admite, se compila en otro equipo y se copia la carpeta `public/build`.

## 3. Instalación

### 3.1 Base de datos

Se usan dos cuentas propias, nunca `root`: una para la plataforma y otra, de solo lectura, para los respaldos. Las contraseñas deben ser largas, distintas y generadas al azar.

```sql
CREATE DATABASE gestor_documental CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;

CREATE USER 'gestor_app'@'127.0.0.1' IDENTIFIED BY '[contraseña 1]';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP, INDEX, REFERENCES
  ON gestor_documental.* TO 'gestor_app'@'127.0.0.1';

CREATE USER 'gestor_respaldo'@'127.0.0.1' IDENTIFIED BY '[contraseña 2]';
GRANT SELECT, SHOW VIEW, TRIGGER
  ON gestor_documental.* TO 'gestor_respaldo'@'127.0.0.1';
```

### 3.2 Código y dependencias

```bash
git clone [dirección del repositorio] /srv/gestor-documental
cd /srv/gestor-documental
composer install --no-dev
pnpm install --frozen-lockfile
pnpm run build
cp .env.example .env
chmod 600 .env
php artisan key:generate
```

No se deben usar `composer run setup` ni `composer run dev`: son de la plantilla de Laravel y usan npm.

### 3.3 Configuración de producción

`.env.example` trae valores de desarrollo. En producción se cambian estos:

| Variable | Valor | Motivo |
|---|---|---|
| `APP_ENV` | `production` | Con `local` se cargarían los usuarios ficticios, cuya contraseña es pública |
| `APP_DEBUG` | `false` | Con `true`, un error muestra datos de la configuración |
| `APP_URL` | `https://` y el dominio **[A definir]** | Direcciones correctas |
| `DB_USERNAME`, `DB_PASSWORD` | Cuenta `gestor_app` | No usar `root` |
| `SESSION_SECURE_COOKIE` | `true` (agregar la línea) | La sesión viaja solo por HTTPS |
| `LOG_STACK` | `daily` | Un archivo de registro por día; se conservan 14 |
| `LOG_LEVEL` | `warning` | Sin mensajes de desarrollo |
| `DATOS_*` | Ver [PROTECCION_DATOS.md](PROTECCION_DATOS.md) | `DATOS_PUBLICADA` queda en `false` hasta la revisión jurídica |

Después de cada cambio en `.env` se debe ejecutar `php artisan optimize`; de lo contrario, la plataforma sigue usando los valores anteriores.

### 3.4 Permisos de carpetas

El servidor web necesita escribir en `storage` y `bootstrap/cache`, y leer `.env`. El usuario suele ser `www-data` **[A definir]**.

```bash
chown -R www-data:www-data /srv/gestor-documental/storage /srv/gestor-documental/bootstrap/cache
chown www-data:www-data /srv/gestor-documental/.env
```

Los comandos `php artisan` de este manual se ejecutan con ese mismo usuario (por ejemplo, `sudo -u www-data php artisan optimize`), para que no queden archivos que el servidor web no pueda modificar.

### 3.5 Tablas, roles y primera cuenta

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan optimize
php artisan usuarios:crear-direccion
```

- `db:seed` carga los permisos y los 7 roles base. Se ejecuta **una sola vez** (sección 4).
- `usuarios:crear-direccion` pide nombre, correo y una contraseña provisoria, que no se muestra. La persona debe cambiarla en su primer ingreso. El comando solo funciona si no hay ninguna cuenta de Dirección activa.
- Las demás cuentas las crea Dirección en la plataforma, en Usuarios.

### 3.6 Servidor web

La raíz del sitio debe ser la carpeta **`public`**, nunca la del proyecto: de lo contrario, quedarían expuestos `.env` y los documentos. Ejemplo para Nginx, adaptado de la documentación de Laravel:

```nginx
server {
    listen 443 ssl;
    server_name [dominio];
    root /srv/gestor-documental/public;

    ssl_certificate     [ruta del certificado];
    ssl_certificate_key [ruta de la clave];

    client_max_body_size 20M;
    add_header X-Content-Type-Options "nosniff" always;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    error_page 404 /index.php;

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ \.php$ { return 404; }
    location ~ /\.(?!well-known).* { deny all; }
}

server {
    listen 80;
    server_name [dominio];
    return 301 https://$host$request_uri;
}
```

- `client_max_body_size` debe permitir 20 MB; el valor por defecto de Nginx es 1 MB.
- La plataforma ya envía los encabezados que impiden mostrarla dentro de otro sitio.
- Si el alojamiento pone un proxy o balanceador delante, hay que declararlo en `bootstrap/app.php` con `trustProxies`. Sin eso, los enlaces pueden generarse con `http`.

### 3.7 Comprobación

- [ ] `php artisan about --only=environment` muestra `production` y Debug Mode `OFF`.
- [ ] `https://[dominio]/up` responde 200.
- [ ] `https://[dominio]/.env` **no** muestra contenido.
- [ ] `http://` redirige a `https://`.
- [ ] La cuenta de Dirección ingresa y la plataforma le pide cambiar la contraseña.
- [ ] Se registra un documento ficticio con un archivo cercano a 15 MB, se descarga y se elimina. Las tres acciones aparecen en la bitácora.
- [ ] Se hizo un respaldo y se restauró en una base de ensayo (secciones 5 y 7).

No se deben ingresar datos reales hasta completar esta lista y los puntos pendientes de [PROTECCION_DATOS.md](PROTECCION_DATOS.md).

## 4. Actualización

1. Crear un respaldo (sección 5).
2. Ejecutar:

   ```bash
   cd /srv/gestor-documental
   php artisan down --retry=60
   git pull --ff-only
   composer install --no-dev
   pnpm install --frozen-lockfile
   pnpm run build
   php artisan migrate --force
   php artisan optimize
   php artisan up
   ```

3. Repetir las comprobaciones de `/up`, ingreso y descarga de un documento.

> **No ejecutar `php artisan db:seed` en una actualización.** Devuelve los 7 roles base a sus permisos originales y borra los cambios hechos por Dirección. Si una versión agrega permisos al catálogo, se carga solo este con `php artisan db:seed --class=PermisoSeeder --force`, y Dirección los asigna en Roles.

> **No ejecutar nunca en producción** `migrate:fresh`, `migrate:refresh`, `migrate:reset` ni `db:wipe`: borran todos los datos. Tampoco `php artisan test`.

Si la actualización falla, se vuelve a la versión anterior con `git checkout [versión anterior]`, se repiten `composer install --no-dev`, la compilación y `php artisan optimize`, y se restaura el respaldo del paso 1 si las migraciones alcanzaron a modificar la base.

## 5. Respaldo

La base y los archivos se respaldan **juntos**: por separado no sirven, porque la base guarda qué archivo corresponde a cada documento.

### 5.1 Política propuesta **[A validar]**

| Aspecto | Propuesta |
|---|---|
| Frecuencia | Diaria, fuera del horario de la escuela, y antes de cada actualización |
| Conservación | 30 días |
| Copias | Una en el servidor y otra en un lugar distinto **[A definir]** |
| Cifrado | Siempre: contienen datos de estudiantes y apoderados |
| Prueba de restauración | Al instalar y luego cada semestre |

El plazo de conservación se relaciona con la eliminación de datos: lo que se borra de la plataforma sigue en los respaldos hasta que estos vencen.

### 5.2 Preparación

Como administrador del servidor, crear dos archivos que solo `root` pueda leer:

- `/root/gestor-respaldo.cnf`, con la cuenta de respaldo. Así la contraseña no aparece en la línea de comandos:

  ```ini
  [client]
  host=127.0.0.1
  user=gestor_respaldo
  password="[contraseña 2]"
  ```

- `/root/gestor-respaldo.clave`, con una frase de cifrado larga, en una sola línea.

```bash
chmod 600 /root/gestor-respaldo.cnf /root/gestor-respaldo.clave
mkdir -p /var/respaldos/gestor-documental
chmod 700 /var/respaldos/gestor-documental
```

**La frase de cifrado se guarda también fuera del servidor.** Si se pierde, los respaldos no se pueden abrir.

### 5.3 Programa de respaldo

Guardar como `/usr/local/sbin/respaldar-gestor` y darle permiso con `chmod 700`:

```bash
#!/usr/bin/env bash
set -euo pipefail
umask 077

APLICACION=${APLICACION:-/srv/gestor-documental}
DESTINO=${DESTINO:-/var/respaldos/gestor-documental}
CREDENCIALES=${CREDENCIALES:-/root/gestor-respaldo.cnf}
FRASE=${FRASE:-/root/gestor-respaldo.clave}
BASE=${BASE:-gestor_documental}
DIAS=${DIAS:-30}

nombre="respaldo_$(date +%Y-%m-%d_%H%M).tar.gz.gpg"
trabajo=$(mktemp -d)
trap 'rm -rf "$trabajo"' EXIT

# Primero la base y después los archivos: así, todo documento registrado tiene su archivo en el respaldo
mysqldump --defaults-extra-file="$CREDENCIALES" --single-transaction --no-tablespaces "$BASE" > "$trabajo/base.sql"
tar -C "$APLICACION/storage/app/private" -cf "$trabajo/documentos.tar" documentos

tar -C "$trabajo" -czf - base.sql documentos.tar |
    gpg --batch --pinentry-mode loopback --passphrase-file "$FRASE" --symmetric --cipher-algo AES256 -o "$DESTINO/$nombre"

cd "$DESTINO"
sha256sum "$nombre" > "$nombre.sha256"
find . -maxdepth 1 -name 'respaldo_*' -mtime "+$DIAS" -delete
echo "Respaldo creado: $DESTINO/$nombre"
```

- `--single-transaction` obtiene una copia coherente sin detener la plataforma. No se debe actualizar la plataforma mientras se respalda.
- Si la carpeta `documentos` aún no existe (ningún archivo cargado), el programa termina con error y no crea el respaldo.
- El programa usa espacio temporal equivalente al tamaño de los documentos.

### 5.4 Ejecución diaria

Con `crontab -e` de `root`:

```cron
30 2 * * * /usr/local/sbin/respaldar-gestor >> /var/log/respaldo-gestor.log 2>&1
```

Cada semana se debe revisar que exista el respaldo del día y que su tamaño sea razonable. La copia a un segundo lugar depende del alojamiento **[A definir]**.

## 6. Configuración y claves

Se guardan en un gestor de contraseñas o un medio cifrado, **separados de los respaldos** y nunca en el repositorio:

- el archivo `.env` de producción;
- la frase de cifrado de los respaldos;
- las contraseñas de MySQL.

`APP_KEY` protege las sesiones. Los documentos y la base no se cifran con ella: si se pierde, se genera otra con `php artisan key:generate` y solo se cierran las sesiones abiertas. Si se filtra, se reemplaza de la misma forma.

## 7. Restauración

> **Restaurar reemplaza todos los datos actuales.** Antes de empezar, respaldar el estado actual, aunque esté dañado.

### 7.1 Abrir el respaldo

```bash
cd /var/respaldos/gestor-documental
sha256sum -c [respaldo].sha256
mkdir -m 700 /root/restauracion
gpg --batch --pinentry-mode loopback --passphrase-file /root/gestor-respaldo.clave -d [respaldo] | tar -xzf - -C /root/restauracion
```

`sha256sum` debe responder `OK` (o `La suma coincide`). Si no, el archivo está dañado y se usa otro respaldo.

### 7.2 Ensayo, sin tocar producción

```bash
mysql -u root -p -e "CREATE DATABASE gestor_ensayo CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
mysql -u root -p gestor_ensayo < /root/restauracion/base.sql
mysql -u root -p gestor_ensayo -e "SELECT COUNT(*) FROM documentos; SELECT MAX(created_at) FROM bitacoras"
tar -tf /root/restauracion/documentos.tar | wc -l
mysql -u root -p -e "DROP DATABASE gestor_ensayo"
```

La cantidad de documentos y la fecha del último registro deben corresponder al día del respaldo.

### 7.3 Restauración en producción

Si el servidor es nuevo, primero se completa la sección 3 hasta el paso 3.4, recuperando `.env` en lugar de crear uno.

```bash
cd /srv/gestor-documental
php artisan down --retry=60

mysql -u root -p -e "DROP DATABASE IF EXISTS gestor_documental; CREATE DATABASE gestor_documental CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
mysql -u root -p gestor_documental < /root/restauracion/base.sql

[ ! -d storage/app/private/documentos ] || mv storage/app/private/documentos /root/documentos-anteriores
tar -C storage/app/private -xf /root/restauracion/documentos.tar
chown -R www-data:www-data storage

php artisan migrate --force
php artisan optimize
```

### 7.4 Comprobación y cierre

1. Verificar que ningún documento registrado quedó sin archivo. El resultado debe ser `0`:

   ```bash
   php artisan tinker --execute 'echo App\Models\Documento::withTrashed()->whereNotNull("archivo_ruta")->pluck("archivo_ruta")->reject(fn ($ruta) => Storage::disk("documentos")->exists($ruta))->count();'
   ```

2. Habilitar la plataforma con `php artisan up`, ingresar y descargar un documento.
3. Revisar los **folios**: los memos y oficios emitidos después del respaldo ya no figuran, y la plataforma volvería a entregar sus números. Secretaría debe registrarlos de nuevo, en el mismo orden, antes de emitir otros.
4. Volver a aplicar las correcciones o eliminaciones pedidas por titulares de datos después del respaldo, y desactivar las cuentas que se hayan desactivado desde entonces.
5. Borrar `/root/restauracion` y, cuando ya no se necesite, `/root/documentos-anteriores`: contienen datos personales sin cifrar.
6. Anotar fecha, motivo, respaldo usado y datos perdidos. Si hubo pérdida o acceso indebido a datos personales, aplicar el procedimiento de incidentes de [PROCEDIMIENTOS_DATOS.md](PROCEDIMIENTOS_DATOS.md).

## 8. Operación y problemas frecuentes

| Frecuencia | Tarea |
|---|---|
| Semanal | Revisar el respaldo, `storage/logs` y el espacio en disco |
| Mensual | Instalar las actualizaciones de seguridad del sistema, PHP y MySQL; ejecutar `composer audit` |
| Semestral | Ensayar la restauración (7.2) y revisar las cuentas activas con Dirección |

`/up` sirve para un monitor externo: responde 200 si la plataforma inicia sin errores. No comprueba la base de datos.

| Problema | Causa probable y solución |
|---|---|
| Error 500 en todas las páginas | Revisar el último archivo de `storage/logs`. Suele ser falta de permisos en `storage` (3.4), `APP_KEY` vacía o MySQL detenido. **No activar `APP_DEBUG`** |
| Un cambio en `.env` no tiene efecto | Ejecutar `php artisan optimize` |
| Página sin estilos o error "Vite manifest not found" | Falta `public/build`: ejecutar `pnpm run build` |
| Error 413, o se rechaza un archivo de menos de 15 MB | Revisar `client_max_body_size` y los límites de `php.ini` (sección 2), y reiniciar PHP |
| La sesión no se mantiene o aparece el error 419 | `SESSION_SECURE_COOKIE=true` sin HTTPS, o la página estuvo abierta más de 120 minutos |
| Enlaces con `http://` | Revisar `APP_URL` y el proxy (3.6) |
| La plataforma quedó en mantenimiento | Ejecutar `php artisan up` |
| Una persona olvidó su contraseña | Dirección le asigna una provisoria en Usuarios. Administración puede hacerlo solo con cuentas sin roles delicados |
| Nadie puede entrar con el rol Dirección | Con autorización escrita del establecimiento, ver el recuadro siguiente |

> **Recuperar el acceso de Dirección.** Si la única cuenta de Dirección sigue activa pero nadie conoce su contraseña, se desactiva desde el servidor y se crea otra con un correo distinto:
>
> ```bash
> php artisan tinker --execute 'App\Models\User::where("email", "[correo]")->update(["activo" => false]);'
> php artisan usuarios:crear-direccion
> ```
>
> La creación queda en la bitácora; la desactivación hecha desde el servidor **no**, por lo que se debe anotar aparte.

## 9. Qué se comprobó

Ensayo del 15-12-2026 en el equipo de desarrollo (Windows 11, PHP 8.5.12, MySQL 8.4.13), con datos ficticios:

| Comprobado | Resultado |
|---|---|
| Instalación limpia en modo producción (3.2, 3.3 y 3.5) | 7 roles, 38 permisos y ningún dato ficticio |
| Primera cuenta de Dirección y recuperación del acceso | Correcto; también con pruebas automáticas |
| Permisos de las dos cuentas de MySQL (3.1) | Suficientes para migrar y para respaldar |
| Respaldo cifrado y restauración en otra base | Mismas cantidades de registros y archivos idénticos |
| Modo de mantenimiento | Correcto |

**No se ha comprobado**, porque requiere el servidor definitivo: Nginx, HTTPS, los permisos de carpetas en Linux, la ejecución diaria con cron, la copia a un segundo lugar, la actualización completa de la sección 4 y el tiempo de restauración con el volumen real de documentos.

## 10. Fuentes

- Laravel 13: [despliegue](https://laravel.com/docs/13.x/deployment), [configuración y mantenimiento](https://laravel.com/docs/13.x/configuration), [proxies de confianza](https://laravel.com/docs/13.x/requests#configuring-trusted-proxies), [comandos de consola](https://laravel.com/docs/13.x/artisan) y [cifrado](https://laravel.com/docs/13.x/encryption).
- MySQL 8.4: [mysqldump](https://dev.mysql.com/doc/refman/8.4/en/mysqldump.html) y [uso de mysqldump para respaldos](https://dev.mysql.com/doc/refman/8.4/en/using-mysqldump.html).
- pnpm: [pnpm install](https://pnpm.io/cli/install).
